<?php

declare(strict_types=1);

namespace App\Domain\Chat\Jobs;

use App\Domain\Chat\Models\MessageAttachment;
use App\Support\FileStorage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Process;

/** Reads video duration and makes a thumbnail when ffmpeg/ffprobe are installed; otherwise does nothing. */
final class ProcessVideoAttachment implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $tries = 2;

    public function __construct(public readonly string $attachmentId) {}

    public function handle(): void
    {
        $attachment = MessageAttachment::query()->find($this->attachmentId);
        if (! $attachment) {
            return;
        }

        $thumbRelative = preg_replace('/\.[^.]+$/', '', $attachment->file_path).'-thumb.jpg';

        // Works on a temporary local copy when the file is on R2; the thumbnail is uploaded back.
        [$probe, $thumbOk] = FileStorage::withLocalCopy($attachment->file_path, function (string $path) use ($thumbRelative): array {
            $probe = Process::run(['ffprobe', '-v', 'error', '-show_entries', 'format=duration', '-of', 'csv=p=0', $path]);
            if (! $probe->successful()) {
                return [$probe, false];
            }

            $thumbLocal = tempnam(sys_get_temp_dir(), 'thumb').'.jpg';
            $thumb = Process::run(['ffmpeg', '-y', '-ss', '1', '-i', $path, '-frames:v', '1', '-vf', 'scale=480:-1', $thumbLocal]);
            $ok = $thumb->successful() && is_file($thumbLocal) && filesize($thumbLocal) > 0;
            if ($ok) {
                FileStorage::putLocalFile($thumbLocal, $thumbRelative);
            }
            @unlink($thumbLocal);

            return [$probe, $ok];
        });

        if (! $probe->successful()) {
            return;
        }

        $attachment->update([
            'duration_seconds' => (int) round((float) trim($probe->output())),
            'thumbnail_path' => $thumbOk ? $thumbRelative : null,
        ]);
    }
}
