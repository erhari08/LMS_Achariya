<?php

namespace App\Services;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use ProtoneMedia\LaravelFFMpeg\HlsVariant;
use ProtoneMedia\LaravelFFMpeg\Http\HlsPresentation;
use ProtoneMedia\LaravelFFMpeg\Support\FFMpeg;
use ProtoneMedia\LaravelFFMpeg\Support\Hls;

class LessonStreamService
{
    /**
     * Supported raw video extensions for direct playback and transcoding.
     *
     * @var array<int, string>
     */
    private const array VIDEO_EXTENSIONS = ['mp4', 'mov', 'mkv', 'webm'];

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
        return $this->disk()->exists($this->inventoryPath($slug));
    }

    /**
     * Find a raw source video path in videos/ on the stream disk matching the given slug.
     */
    public function findRawVideoPath(string $slug): ?string
    {
        $disk = $this->disk();

        if (! $disk->exists('videos')) {
            return null;
        }

        foreach ($disk->files('videos') as $file) {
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
    public function signedPlaylistUrl(string $slug, int $minutes = 30): string
    {
        return Hls::url('lessons.stream.hls', ['slug' => $slug], now()->addMinutes($minutes));
    }

    /**
     * Generate a temporary signed URL for direct MP4 playback without transcoding.
     */
    public function signedRawVideoUrl(string $slug, int $minutes = 60): string
    {
        return URL::temporarySignedRoute('lessons.stream.raw', now()->addMinutes($minutes), ['slug' => $slug]);
    }

    /**
     * List all transcoded HLS lesson streams available on the stream disk.
     *
     * @return array<int, array{slug: string, title: string, mode: string, signedUrl: string, watchUrl: string, variants: array<int, string>, updatedAt: string}>
     */
    public function listStreams(): array
    {
        $disk = $this->disk();
        $directories = $disk->directories('streams/lessons');
        $streams = [];

        foreach ($directories as $directory) {
            $slug = basename($directory);
            $inventoryPath = $this->inventoryPath($slug);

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
        }

        return $streams;
    }

    /**
     * List raw source video files placed in storage/app/private/videos.
     *
     * @return array<int, array{filename: string, path: string, sizeMb: string, slug: string, isTranscoded: bool, watchUrl: string, rawUrl: string}>
     */
    public function listSourceVideos(): array
    {
        $disk = $this->disk();

        if (! $disk->exists('videos')) {
            return [];
        }

        $files = $disk->files('videos');
        $videos = [];

        foreach ($files as $file) {
            $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (! in_array($extension, self::VIDEO_EXTENSIONS, true)) {
                continue;
            }

            $filename = basename($file);
            $slug = Str::slug(pathinfo($filename, PATHINFO_FILENAME));

            $videos[] = [
                'filename' => $filename,
                'path' => $file,
                'sizeMb' => number_format($disk->size($file) / 1048576, 2),
                'slug' => $slug,
                'isTranscoded' => $this->hasStream($slug),
                'watchUrl' => route('lessons.watch', ['slug' => $slug]),
                'rawUrl' => $this->signedRawVideoUrl($slug),
            ];
        }

        return $videos;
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
