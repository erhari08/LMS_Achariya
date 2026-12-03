<?php

namespace App\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use ProtoneMedia\LaravelFFMpeg\HlsVariant;
use ProtoneMedia\LaravelFFMpeg\Http\HlsPresentation;
use ProtoneMedia\LaravelFFMpeg\Support\FFMpeg;
use ProtoneMedia\LaravelFFMpeg\Support\Hls;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class LessonStreamService
{
    /**
     * Supported raw video extensions for direct playback and transcoding.
     *
     * @var array<int, string>
     */
    private const array VIDEO_EXTENSIONS = ['mp4', 'mov', 'mkv', 'webm'];

    /**
     * Canonical MIME types mapped to supported video file extensions.
     *
     * @var array<string, string>
     */
    private const array VIDEO_MIME_TYPES = [
        'mp4' => 'video/mp4',
        'mov' => 'video/quicktime',
        'mkv' => 'video/x-matroska',
        'webm' => 'video/webm',
    ];

    /**
     * Resolve the configured filesystem disk used for lesson videos and HLS streams.
     */
    public function streamDisk(): string
    {
        $disk = config('filesystems.stream_disk', 'local');

        return is_string($disk) && $disk !== '' ? $disk : 'local';
    }

    /**
     * Get the filesystem instance for the configured lesson stream disk.
     */
    public function disk(): Filesystem
    {
        return Storage::disk($this->streamDisk());
    }

    /**
     * Determine whether the configured stream disk uses the local filesystem driver.
     */
    public function isLocalStreamDisk(): bool
    {
        return config("filesystems.disks.{$this->streamDisk()}.driver") === 'local';
    }

    /**
     * Determine whether the active stream disk supports direct browser-to-bucket presigned uploads.
     */
    public function supportsDirectUpload(): bool
    {
        $disk = $this->disk();

        return ! $this->isLocalStreamDisk()
            && method_exists($disk, 'providesTemporaryUploadUrls')
            && $disk->providesTemporaryUploadUrls();
    }

    /**
     * Determine whether a direct-uploaded video object path is safe and uses a supported extension.
     */
    public function normalizeUploadedVideoPath(?string $path): ?string
    {
        if ($path === null) {
            return null;
        }

        $normalized = ltrim(str_replace('\\', '/', trim($path)), '/');
        if ($normalized === '' || str_contains($normalized, '..') || ! str_starts_with($normalized, 'videos/')) {
            return null;
        }

        $extension = strtolower(pathinfo($normalized, PATHINFO_EXTENSION));
        if (! in_array($extension, self::VIDEO_EXTENSIONS, true)) {
            return null;
        }

        return $normalized;
    }

    /**
     * Check whether an object exists on the configured stream disk without throwing when offline.
     */
    public function uploadedObjectExists(string $path): bool
    {
        return $this->objectExists($path);
    }

    /**
     * Build a unique MinIO/stream object key inside videos/ for a direct browser upload.
     */
    public function buildDirectUploadPath(
        string $originalFilename,
        ?string $contextSlug = null,
        ?string $customSlug = null,
    ): string {
        $extension = strtolower(pathinfo($originalFilename, PATHINFO_EXTENSION));
        if (! in_array($extension, self::VIDEO_EXTENSIONS, true)) {
            throw new \InvalidArgumentException('Unsupported video format. Allowed: mp4, mov, mkv, webm.');
        }

        $baseName = pathinfo($originalFilename, PATHINFO_FILENAME);
        $prefix = Str::slug((string) ($customSlug ?? '')) ?: Str::slug((string) ($contextSlug ?? ''));
        $slugSeed = Str::slug(($prefix !== '' ? $prefix.'-' : '').$baseName) ?: 'lesson-video';
        $slugSeed = rtrim(Str::limit($slugSeed, 80, ''), '-');
        $uniqueSuffix = time().'-'.strtolower(Str::random(6));

        return "videos/{$slugSeed}-{$uniqueSuffix}.{$extension}";
    }

    /**
     * Create a presigned PUT upload payload for direct browser-to-MinIO video uploads.
     *
     * @return array{
     *     direct_upload: bool,
     *     disk: string,
     *     object_path: string,
     *     video_slug: string,
     *     upload_url: string,
     *     headers: array<string, mixed>,
     *     content_type: string,
     * }
     */
    public function createDirectUploadPayload(
        string $originalFilename,
        ?string $contextSlug = null,
        ?string $customSlug = null,
        int $minutes = 30,
    ): array {
        $objectPath = $this->buildDirectUploadPath($originalFilename, $contextSlug, $customSlug);
        $extension = strtolower(pathinfo($objectPath, PATHINFO_EXTENSION));
        $contentType = self::VIDEO_MIME_TYPES[$extension] ?? 'video/mp4';

        $signed = $this->disk()->temporaryUploadUrl(
            $objectPath,
            now()->addMinutes($minutes),
            ['ContentType' => $contentType],
        );

        return [
            'direct_upload' => true,
            'disk' => $this->streamDisk(),
            'object_path' => $objectPath,
            'video_slug' => Str::slug(pathinfo($objectPath, PATHINFO_FILENAME)),
            'upload_url' => (string) $signed['url'],
            'headers' => is_array($signed['headers'] ?? null) ? $signed['headers'] : [],
            'content_type' => $contentType,
        ];
    }

    /**
     * Transcode a source video into multi-bitrate HLS (480p and 720p) and persist its playback inventory.
     */
    public function encodeToHls(string $sourcePath, string $slug, ?string $sourceDisk = null): HlsPresentation
    {
        $sourceDisk ??= $this->streamDisk();
        $targetDisk = $this->streamDisk();
        $directory = $this->streamDirectory($slug);

        $result = FFMpeg::disk($sourceDisk)
            ->open($sourcePath)
            ->hls()
            ->toDisk($targetDisk)
            ->variant('480p', function (HlsVariant $variant): void {
                $variant->resize(854, 480)
                    ->video('libx264', '1000k', preset: 'veryfast')
                    ->audio('aac', '128k');
            })
            ->variant('720p', function (HlsVariant $variant): void {
                $variant->resize(1280, 720)
                    ->video('libx264', '2500k', preset: 'veryfast')
                    ->audio('aac', '192k');
            })
            ->save("{$directory}/master.m3u8");

        $presentation = $result->playback();

        Storage::disk($targetDisk)->put(
            $this->inventoryPath($slug),
            json_encode($presentation->toArray(), JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT),
        );

        return $presentation;
    }

    /**
     * Determine whether a transcoded HLS inventory exists for the given lesson slug.
     */
    public function hasStream(string $slug): bool
    {
        return $this->objectExists($this->inventoryPath($slug));
    }

    /**
     * Find a raw source video path in videos/ or bucket root on the stream disk matching the given slug.
     */
    public function findRawVideoPath(string $slug): ?string
    {
        foreach ($this->sourceVideoFiles() as $file) {
            $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (! in_array($extension, self::VIDEO_EXTENSIONS, true)) {
                continue;
            }

            $fileSlug = Str::slug(pathinfo(basename($file), PATHINFO_FILENAME));
            if ($fileSlug === $slug) {
                return $file;
            }
        }

        return null;
    }

    /**
     * Get the absolute filesystem path for a raw video on a local stream disk.
     */
    public function rawVideoAbsolutePath(string $relativePath): string
    {
        return $this->disk()->path($relativePath);
    }

    /**
     * Generate a temporary presigned URL for a raw video stored on an S3/MinIO stream disk.
     */
    public function temporaryRawVideoUrl(string $relativePath, int $minutes = 60): string
    {
        return $this->disk()->temporaryUrl(
            $relativePath,
            now()->addMinutes($minutes),
            [
                'ResponseContentDisposition' => 'inline; filename="'.basename($relativePath).'"',
            ],
        );
    }

    /**
     * Load the persisted HLS playback inventory for the given lesson slug.
     */
    public function loadPresentation(string $slug): HlsPresentation
    {
        $path = $this->inventoryPath($slug);
        $disk = $this->disk();

        abort_unless($disk->exists($path), 404, 'Lesson stream not found.');

        $raw = $disk->get($path);
        $inventory = json_decode((string) $raw, true, 512, JSON_THROW_ON_ERROR);

        return HlsPresentation::fromArray($inventory);
    }

    /**
     * Generate a temporary signed URL for the protected HLS master playlist.
     */
    public function signedPlaylistUrl(string $slug, int $minutes = 30, string $routeName = 'lessons.stream.hls'): string
    {
        return Hls::url($routeName, ['slug' => $slug], now()->addMinutes($minutes));
    }

    /**
     * Generate a temporary signed URL for direct MP4 playback without transcoding.
     */
    public function signedRawVideoUrl(string $slug, int $minutes = 60, string $routeName = 'lessons.stream.raw'): string
    {
        return URL::temporarySignedRoute($routeName, now()->addMinutes($minutes), ['slug' => $slug]);
    }

    /**
     * Generate a temporary signed URL targeting an explicit object key on the stream disk.
     */
    public function signedObjectStreamUrl(string $objectPath, int $minutes = 60, string $routeName = 'lessons.stream.raw'): string
    {
        $slug = Str::slug(pathinfo($objectPath, PATHINFO_FILENAME)) ?: 'minio-video';

        return URL::temporarySignedRoute($routeName, now()->addMinutes($minutes), [
            'slug' => $slug,
            'path' => $objectPath,
        ]);
    }

    /**
     * Resolve playback mode ('hls', 'raw', or 'missing') and stream URL from a video slug or MinIO/external URL.
     *
     * @return array{mode: string, streamUrl: ?string}
     */
    public function resolvePlayback(
        ?string $videoSlug,
        ?string $videoUrl = null,
        string $hlsRoute = 'lessons.stream.hls',
        string $rawRoute = 'lessons.stream.raw',
        bool $directExternalStreamUrl = false,
    ): array {
        $trimmedUrl = is_string($videoUrl) ? trim($videoUrl) : '';
        if ($trimmedUrl !== '') {
            $objectKey = $this->extractStreamObjectKey($trimmedUrl);
            if ($objectKey !== null && $this->objectExists($objectKey)) {
                $isHls = str_ends_with(strtolower($objectKey), '.m3u8');

                return [
                    'mode' => $isHls ? 'hls' : 'raw',
                    'streamUrl' => ($isHls || $directExternalStreamUrl) && ! $this->isLocalStreamDisk()
                        ? $this->temporaryRawVideoUrl($objectKey)
                        : $this->signedObjectStreamUrl($objectKey, routeName: $rawRoute),
                ];
            }

            if (preg_match('#^https?://#i', $trimmedUrl) === 1) {
                $urlPath = strtolower((string) parse_url($trimmedUrl, PHP_URL_PATH));

                return [
                    'mode' => str_ends_with($urlPath, '.m3u8') ? 'hls' : 'raw',
                    'streamUrl' => $trimmedUrl,
                ];
            }
        }

        $trimmedSlug = is_string($videoSlug) ? trim($videoSlug) : '';
        if ($trimmedSlug !== '') {
            if ($this->hasStream($trimmedSlug)) {
                return [
                    'mode' => 'hls',
                    'streamUrl' => $this->signedPlaylistUrl($trimmedSlug, routeName: $hlsRoute),
                ];
            }

            $rawPath = $this->findRawVideoPath($trimmedSlug);
            if ($rawPath !== null) {
                return [
                    'mode' => 'raw',
                    'streamUrl' => $directExternalStreamUrl && ! $this->isLocalStreamDisk()
                        ? $this->temporaryRawVideoUrl($rawPath)
                        : $this->signedRawVideoUrl($trimmedSlug, routeName: $rawRoute),
                ];
            }
        }

        return [
            'mode' => 'missing',
            'streamUrl' => null,
        ];
    }

    /**
     * Serve a signed raw lesson video file with HTTP byte-range support, or redirect to a presigned S3/MinIO URL.
     */
    public function streamRawResponse(Request $request, string $slug): BinaryFileResponse|StreamedResponse|RedirectResponse|Response
    {
        abort_unless($request->hasValidSignature(), 403);

        $explicitPath = $request->query('path');
        if (is_string($explicitPath) && trim($explicitPath) !== '') {
            $relativePath = ltrim(str_replace('\\', '/', trim($explicitPath)), '/');
            abort_if(
                str_contains($relativePath, '..') || ! $this->disk()->exists($relativePath),
                404,
                'Lesson video not found.',
            );
        } else {
            $relativePath = $this->findRawVideoPath($slug);
            abort_unless($relativePath !== null, 404, 'Lesson video not found.');
        }

        if (! $this->isLocalStreamDisk()) {
            return redirect()->away($this->temporaryRawVideoUrl($relativePath));
        }

        $absolutePath = $this->rawVideoAbsolutePath($relativePath);
        $headers = [
            'Content-Disposition' => 'inline; filename="'.basename($relativePath).'"',
            'Cache-Control' => 'private, max-age=3600',
        ];

        if (is_readable($absolutePath)) {
            return response()->file($absolutePath, $headers);
        }

        return $this->streamRangeResponse($request, $absolutePath, $relativePath, $headers);
    }

    /**
     * Stream a video file with HTTP byte-range support when Windows ACLs make is_readable() return false.
     *
     * @param  array<string, string>  $baseHeaders
     */
    private function streamRangeResponse(
        Request $request,
        string $absolutePath,
        string $relativePath,
        array $baseHeaders,
    ): StreamedResponse|Response {
        $size = @filesize($absolutePath);
        abort_if($size === false, 404, 'Lesson video could not be read.');

        $extension = strtolower(pathinfo($relativePath, PATHINFO_EXTENSION));
        $mimeType = self::VIDEO_MIME_TYPES[$extension] ?? 'application/octet-stream';

        $start = 0;
        $end = max(0, $size - 1);
        $status = 200;
        $rangeHeader = $request->header('Range');

        $headers = array_merge($baseHeaders, [
            'Content-Type' => $mimeType,
            'Accept-Ranges' => 'bytes',
        ]);

        if (is_string($rangeHeader) && preg_match('/bytes=(\d*)-(\d*)/i', $rangeHeader, $matches)) {
            if ($matches[1] === '' && $matches[2] !== '') {
                $suffixLength = (int) $matches[2];
                $start = max(0, $size - $suffixLength);
            } else {
                $start = (int) $matches[1];
                if ($matches[2] !== '') {
                    $end = min($end, (int) $matches[2]);
                }
            }

            if ($start > $end || $start >= $size) {
                return response('', 416, ['Content-Range' => "bytes */{$size}"]);
            }

            $status = 206;
            $headers['Content-Range'] = "bytes {$start}-{$end}/{$size}";
        }

        $length = $size === 0 ? 0 : ($end - $start + 1);
        $headers['Content-Length'] = (string) $length;

        return response()->stream(function () use ($absolutePath, $start, $length): void {
            $handle = @fopen($absolutePath, 'rb');
            if ($handle === false) {
                return;
            }

            try {
                if ($start > 0) {
                    fseek($handle, $start);
                }

                $remaining = $length;
                while ($remaining > 0 && ! feof($handle)) {
                    $chunk = fread($handle, min(65536, $remaining));
                    if ($chunk === false || $chunk === '') {
                        break;
                    }
                    echo $chunk;
                    $remaining -= strlen($chunk);
                    flush();
                }
            } finally {
                fclose($handle);
            }
        }, $status, $headers);
    }

    /**
     * Extract a bucket-relative object key from a MinIO/S3 URL or relative path when applicable.
     */
    public function extractStreamObjectKey(string $videoUrl): ?string
    {
        $trimmed = trim($videoUrl);
        if ($trimmed === '') {
            return null;
        }

        $candidate = null;
        $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));

        if ($scheme === '' && preg_match('#^https?://#i', $trimmed) !== 1) {
            $candidate = ltrim(str_replace('\\', '/', $trimmed), '/');
        } elseif (in_array($scheme, ['minio', 's3'], true)) {
            $bucket = (string) config("filesystems.disks.{$this->streamDisk()}.bucket", '');
            $host = (string) parse_url($trimmed, PHP_URL_HOST);
            $path = rawurldecode(ltrim((string) parse_url($trimmed, PHP_URL_PATH), '/'));

            if ($bucket === '' || strcasecmp($host, $bucket) === 0) {
                $candidate = $path;
            }
        } elseif (in_array($scheme, ['http', 'https'], true)) {
            $bucket = (string) config("filesystems.disks.{$this->streamDisk()}.bucket", '');
            $host = strtolower((string) parse_url($trimmed, PHP_URL_HOST));
            $path = rawurldecode(ltrim((string) parse_url($trimmed, PHP_URL_PATH), '/'));

            if (preg_match('#^api/v\d+/download-shared-object/([A-Za-z0-9\-_=]+)$#', $path, $matches) === 1) {
                $token = strtr($matches[1], '-_', '+/');
                $padded = str_pad($token, (int) (ceil(strlen($token) / 4) * 4), '=', STR_PAD_RIGHT);
                $decodedUrl = base64_decode($padded, true);
                if (is_string($decodedUrl) && preg_match('#^https?://#i', $decodedUrl) === 1) {
                    return $this->extractStreamObjectKey($decodedUrl);
                }
            }

            if ($bucket !== '' && str_starts_with($path, $bucket.'/')) {
                $candidate = substr($path, strlen($bucket) + 1);
            } elseif ($bucket !== '' && str_starts_with($host, strtolower($bucket).'.')) {
                $candidate = $path;
            }
        }

        if ($candidate === null || $candidate === '' || str_contains($candidate, '..')) {
            return null;
        }

        return $candidate;
    }

    /**
     * List all transcoded HLS lesson streams available on the stream disk.
     *
     * @return array<int, array{slug: string, title: string, mode: string, signedUrl: string, watchUrl: string, variants: array<int, string>, updatedAt: string}>
     */
    public function listStreams(): array
    {
        $disk = $this->disk();

        try {
            $directories = $disk->directories('streams/lessons');
        } catch (Throwable) {
            return [];
        }

        $streams = [];

        foreach ($directories as $directory) {
            $slug = basename($directory);
            $inventoryPath = $this->inventoryPath($slug);

            try {
                if (! $disk->exists($inventoryPath)) {
                    continue;
                }

                $inventory = json_decode((string) $disk->get($inventoryPath), true);
                $variants = array_keys(is_array($inventory) ? ($inventory['variants'] ?? []) : []);

                $streams[] = [
                    'slug' => $slug,
                    'title' => Str::title(str_replace('-', ' ', $slug)),
                    'mode' => 'hls',
                    'signedUrl' => $this->signedPlaylistUrl($slug),
                    'watchUrl' => route('lessons.watch', ['slug' => $slug]),
                    'variants' => $variants,
                    'updatedAt' => Carbon::createFromTimestamp($disk->lastModified($inventoryPath))->diffForHumans(),
                ];
            } catch (Throwable) {
                continue;
            }
        }

        return $streams;
    }

    /**
     * List raw source video files placed in videos/ or bucket root on the stream disk.
     *
     * @return array<int, array{filename: string, path: string, sizeMb: string, slug: string, isTranscoded: bool, watchUrl: string, rawUrl: string}>
     */
    public function listSourceVideos(): array
    {
        $disk = $this->disk();
        $files = $this->sourceVideoFiles();
        $videos = [];

        foreach ($files as $file) {
            $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (! in_array($extension, self::VIDEO_EXTENSIONS, true)) {
                continue;
            }

            $filename = basename($file);
            $slug = Str::slug(pathinfo($filename, PATHINFO_FILENAME));

            try {
                $sizeBytes = $disk->size($file);
            } catch (Throwable) {
                continue;
            }

            $videos[] = [
                'filename' => $filename,
                'path' => $file,
                'sizeMb' => number_format($sizeBytes / 1048576, 2),
                'slug' => $slug,
                'isTranscoded' => $this->hasStream($slug),
                'watchUrl' => route('lessons.watch', ['slug' => $slug]),
                'rawUrl' => $this->signedRawVideoUrl($slug),
            ];
        }

        return $videos;
    }

    /**
     * Safely check whether a path exists on the stream disk without crashing if MinIO is offline.
     */
    private function objectExists(string $path): bool
    {
        try {
            return $this->disk()->exists($path);
        } catch (Throwable) {
            return false;
        }
    }

    /**
     * Collect candidate source video object paths from videos/ and bucket root.
     *
     * @return array<int, string>
     */
    private function sourceVideoFiles(): array
    {
        $disk = $this->disk();
        $files = [];

        try {
            if (! $this->isLocalStreamDisk() || $disk->exists('videos')) {
                $files = array_merge($files, $disk->files('videos'));
            }

            if (! $this->isLocalStreamDisk()) {
                $files = array_merge($files, $disk->files(''));
            }
        } catch (Throwable) {
            return [];
        }

        return array_values(array_unique($files));
    }

    /**
     * List all playable lessons combining transcoded HLS streams and direct raw MP4 videos.
     *
     * @return array<int, array{slug: string, title: string, mode: string, signedUrl: string, watchUrl: string, label: string}>
     */
    public function listPlayableLessons(): array
    {
        $items = [];
        $seen = [];

        foreach ($this->listStreams() as $stream) {
            $seen[$stream['slug']] = true;
            $variants = implode(' / ', $stream['variants'] ?: ['HLS']);
            $items[] = [
                'slug' => $stream['slug'],
                'title' => $stream['title'],
                'mode' => 'hls',
                'signedUrl' => $stream['signedUrl'],
                'watchUrl' => $stream['watchUrl'],
                'label' => "{$stream['title']} (HLS: {$variants})",
            ];
        }

        foreach ($this->listSourceVideos() as $video) {
            if (isset($seen[$video['slug']])) {
                continue;
            }

            $items[] = [
                'slug' => $video['slug'],
                'title' => $video['filename'],
                'mode' => 'raw',
                'signedUrl' => $video['rawUrl'],
                'watchUrl' => $video['watchUrl'],
                'label' => "{$video['filename']} (Direct MP4 • {$video['sizeMb']} MB)",
            ];
        }

        return $items;
    }

    /**
     * Get the disk-relative directory for a lesson's HLS artifacts.
     */
    private function streamDirectory(string $slug): string
    {
        return 'streams/lessons/'.trim($slug, '/');
    }

    /**
     * Get the disk-relative path to the persisted playback inventory JSON.
     */
    private function inventoryPath(string $slug): string
    {
        return $this->streamDirectory($slug).'/presentation.json';
    }
}
