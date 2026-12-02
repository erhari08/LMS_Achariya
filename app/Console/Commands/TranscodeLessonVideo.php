<?php

namespace App\Console\Commands;

use App\Services\LessonStreamService;
use Illuminate\Console\Command;

class TranscodeLessonVideo extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'lms:transcode-video
                            {source : Disk-relative path to the source video file}
                            {slug : Lesson slug identifier for the output stream}
                            {--disk= : Filesystem disk containing the source video (defaults to stream_disk)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Transcode a lesson video into adaptive HLS (480p/720p) using pbmedia/laravel-ffmpeg';

    /**
     * Execute the console command.
     */
    public function handle(LessonStreamService $streams): int
    {
        $source = (string) $this->argument('source');
        $slug = (string) $this->argument('slug');
        $disk = (string) ($this->option('disk') ?: $streams->streamDisk());

        $this->info("Transcoding [{$source}] from disk [{$disk}] into HLS stream [{$slug}]...");

        $streams->encodeToHls($source, $slug, $disk);

        $this->info("Done! Protected stream ready at route [lessons.watch] for slug [{$slug}].");

        return self::SUCCESS;
    }
}
