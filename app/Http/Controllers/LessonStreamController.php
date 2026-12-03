<?php

namespace App\Http\Controllers;

use App\Services\LessonStreamService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class LessonStreamController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly LessonStreamService $streams,
    ) {
        $this->middleware('auth');
        $this->middleware('admin')->only(['upload', 'transcode', 'presignUpload']);
    }

    /**
     * Display the protected adaptive HLS or direct MP4 lesson video player.
     */
    public function show(string $slug): View
    {
        $hasHls = $this->streams->hasStream($slug);
        $rawPath = $hasHls ? null : $this->streams->findRawVideoPath($slug);

        $mode = match (true) {
            $hasHls => 'hls',
            $rawPath !== null => 'raw',
            default => 'missing',
        };

        $streamUrl = match ($mode) {
            'hls' => $this->streams->signedPlaylistUrl($slug),
            'raw' => $this->streams->signedRawVideoUrl($slug),
            default => null,
        };

        return view('lessons.watch', [
            'slug' => $slug,
            'mode' => $mode,
            'streamUrl' => $streamUrl,
            'readyStreams' => $this->streams->listPlayableLessons(),
        ]);
    }

    /**
     * Serve a protected raw video file directly with HTTP range support, or redirect to a presigned S3/MinIO URL.
     */
    public function raw(Request $request, string $slug): BinaryFileResponse|StreamedResponse|RedirectResponse|Response
    {
        return $this->streams->streamRawResponse($request, $slug);
    }

    /**
     * Issue a presigned PUT URL so admins can upload lesson videos directly to the MinIO bucket.
     */
    public function presignUpload(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'filename' => ['required', 'string', 'max:255'],
            'size' => ['nullable', 'integer', 'min:1', 'max:2147483648'],
            'context_slug' => ['nullable', 'string', 'max:120'],
            'custom_slug' => ['nullable', 'string', 'max:80'],
        ]);

        $extension = strtolower(pathinfo($validated['filename'], PATHINFO_EXTENSION));
        if (! in_array($extension, ['mp4', 'mov', 'mkv', 'webm'], true)) {
            throw ValidationException::withMessages([
                'filename' => ['The video must be a file of type: mp4, mov, mkv, webm.'],
            ]);
        }

        if (! $this->streams->supportsDirectUpload()) {
            return response()->json([
                'direct_upload' => false,
            ]);
        }

        return response()->json(
            $this->streams->createDirectUploadPayload(
                $validated['filename'],
                $validated['context_slug'] ?? null,
                $validated['custom_slug'] ?? null,
            ),
        );
    }

    /**
     * Upload a source video to storage/app/private/videos or MinIO and optionally transcode it to HLS.
     */
    public function upload(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'video' => ['required_without:uploaded_video_path', 'nullable', 'file', 'mimes:mp4,mov,mkv,webm', 'max:204800'],
            'uploaded_video_path' => ['nullable', 'string', 'max:500'],
            'slug' => ['nullable', 'string', 'max:80'],
            'transcode_now' => ['nullable', 'boolean'],
        ]);

        $streamDisk = $this->streams->streamDisk();
        $file = $request->file('video');

        if ($file !== null) {
            $baseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $slug = Str::slug(($validated['slug'] ?? '') ?: $baseName);
            $filename = $slug.'-'.time().'.'.$file->getClientOriginalExtension();
            $storedPath = $file->storeAs('videos', $filename, $streamDisk);

            if (! is_string($storedPath) || $storedPath === '') {
                return redirect()
                    ->route('workspace.videos')
                    ->with('stream_error', "Failed to upload [{$filename}] to [{$streamDisk}] storage. Check your storage connection and PHP temp permissions.");
            }
        } else {
            $storedPath = $this->streams->normalizeUploadedVideoPath($validated['uploaded_video_path'] ?? null);
            if ($storedPath === null || ! $this->streams->uploadedObjectExists($storedPath)) {
                return redirect()
                    ->route('workspace.videos')
                    ->with('stream_error', "Uploaded video was not found in [{$streamDisk}] storage. Please check your MinIO connection and retry.");
            }

            $filename = basename($storedPath);
            $slug = Str::slug(($validated['slug'] ?? '') ?: pathinfo($filename, PATHINFO_FILENAME));
        }

        if ($request->boolean('transcode_now')) {
            set_time_limit(300);
            try {
                $this->streams->encodeToHls($storedPath, $slug, $streamDisk);

                return redirect()
                    ->route('workspace.videos')
                    ->with('status', "Uploaded [{$filename}] and transcoded HLS stream [{$slug}]!");
            } catch (Throwable $exception) {
                return redirect()
                    ->route('workspace.videos')
                    ->with('stream_error', "Uploaded [{$filename}], but HLS transcoding failed: {$exception->getMessage()}");
            }
        }

        return redirect()
            ->route('workspace.videos')
            ->with('status', "Uploaded [{$filename}] to [{$streamDisk}] disk. Ready for direct playback or HLS transcoding.");
    }

    /**
     * Transcode an existing video in videos/ on the stream disk into adaptive HLS.
     */
    public function transcode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'path' => ['required', 'string'],
            'slug' => ['required', 'string', 'max:80'],
        ]);

        $streamDisk = $this->streams->streamDisk();
        $path = ltrim(str_replace('\\', '/', $validated['path']), '/');
        if (! str_starts_with($path, 'videos/') || str_contains($path, '..') || ! Storage::disk($streamDisk)->exists($path)) {
            return redirect()->route('workspace.videos')->with('stream_error', 'Selected video file was not found.');
        }

        $slug = Str::slug($validated['slug']);
        set_time_limit(300);

        try {
            $this->streams->encodeToHls($path, $slug, $streamDisk);

            return redirect()
                ->route('workspace.videos')
                ->with('status', "HLS stream [{$slug}] is ready to play!");
        } catch (Throwable $exception) {
            return redirect()
                ->route('workspace.videos')
                ->with('stream_error', "Transcoding failed: {$exception->getMessage()}");
        }
    }
}
