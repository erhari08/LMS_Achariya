<?php

namespace App\Http\Controllers;

use App\Services\LessonStreamService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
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
        $this->middleware('admin')->only(['upload', 'transcode']);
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
     * Serve a protected raw video file directly with HTTP range support.
     */
    public function raw(Request $request, string $slug): BinaryFileResponse
    {
        abort_unless($request->hasValidSignature(), 403);

        $relativePath = $this->streams->findRawVideoPath($slug);
        abort_unless($relativePath !== null, 404, 'Lesson video not found.');

        $absolutePath = $this->streams->rawVideoAbsolutePath($relativePath);

        return response()->file($absolutePath, [
            'Content-Disposition' => 'inline; filename="'.basename($relativePath).'"',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /**
     * Upload a source video to storage/app/private/videos and optionally transcode it to HLS.
     */
    public function upload(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'video' => ['required', 'file', 'mimes:mp4,mov,mkv,webm', 'max:204800'],
            'slug' => ['nullable', 'string', 'max:80'],
            'transcode_now' => ['nullable', 'boolean'],
        ]);

        $file = $validated['video'];
        $baseName = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $slug = Str::slug($validated['slug'] ?: $baseName);
        $filename = $slug.'-'.time().'.'.$file->getClientOriginalExtension();

        $storedPath = $file->storeAs('videos', $filename, 'local');

        if ($request->boolean('transcode_now')) {
            set_time_limit(300);
            try {
                $this->streams->encodeToHls($storedPath, $slug, 'local');

                return redirect()
                    ->route('home')
                    ->with('status', "Uploaded [{$filename}] and transcoded HLS stream [{$slug}]!");
            } catch (Throwable $exception) {
                return redirect()
                    ->route('home')
                    ->with('stream_error', "Uploaded [{$filename}], but HLS transcoding failed: {$exception->getMessage()}");
            }
        }

        return redirect()
            ->route('home')
            ->with('status', "Uploaded [{$filename}] to storage/app/private/videos. Ready for direct playback or HLS transcoding.");
    }

    /**
     * Transcode an existing video in storage/app/private/videos into adaptive HLS.
     */
    public function transcode(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'path' => ['required', 'string'],
            'slug' => ['required', 'string', 'max:80'],
        ]);

        $path = ltrim(str_replace('\\', '/', $validated['path']), '/');
        if (! str_starts_with($path, 'videos/') || str_contains($path, '..') || ! Storage::disk('local')->exists($path)) {
            return redirect()->route('home')->with('stream_error', 'Selected video file was not found.');
        }

        $slug = Str::slug($validated['slug']);
        set_time_limit(300);

        try {
            $this->streams->encodeToHls($path, $slug, 'local');

            return redirect()
                ->route('home')
                ->with('status', "HLS stream [{$slug}] is ready to play!");
        } catch (Throwable $exception) {
            return redirect()
                ->route('home')
                ->with('stream_error', "Transcoding failed: {$exception->getMessage()}");
        }
    }
}
