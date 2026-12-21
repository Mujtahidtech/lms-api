<?php

declare(strict_types=1);

namespace App\Domain\Chat\Jobs;

use App\Domain\Chat\Models\MessageAttachment;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;

/** Reads video duration and makes a thumbnail when ffmpeg/ffprobe are installed; otherwise does nothing. */
final class ProcessVideoAttachment implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 2;

    public function __construct(public readonly string $attachmentId) {}

    public function handle(): void
    {
        $attachment = MessageAttachment::query()->find($this->attachmentId);
        $disk = Storage::disk(config('lms.uploads.disk'));
        if (! $attachment) {
            return;
        }

        $path = $disk->path($attachment->file_path);
        $probe = Process::run(['ffprobe', '-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', $path]);
        if (! $probe->successful()) {
            return;
        }

        $thumbRelative = preg_replace('/\.[^.]+$/', '', $attachment->file_path).'-thumb.jpg';
        $thumb = Process::run(['ffmpeg', '-y', '-ss', '1', '-i', $path, '-frames:v', '1', '-vf', 'scale=480:-1', $disk->path($thumbRelative)]);

        $attachment->update([
            'duration_seconds' => (int) round((float) trim($probe->output())),
            'thumbnail_path' => $thumb->successful() ? $thumbRelative : null,
        ]);
    }
}
