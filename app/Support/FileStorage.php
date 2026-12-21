<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeInterface;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * One place for every LMS file: lesson assets, chat attachments, assignments,
 * submissions, question and answer images.
 *
 * Files live on Cloudflare R2 (S3-compatible, private bucket). The API never streams
 * R2 bytes itself: after its own access check it redirects to a short-lived presigned
 * R2 link. With LMS_UPLOAD_DISK=local (offline development) it streams from disk.
 */
final class FileStorage
{
    public static function diskName(): string
    {
        return (string) config('lms.uploads.disk', 'r2');
    }

    public static function disk(): FilesystemAdapter
    {
        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk(self::diskName());

        return $disk;
    }

    /** True when files are on R2 / S3 (served through presigned links). */
    public static function isRemote(): bool
    {
        return config('filesystems.disks.'.self::diskName().'.driver') === 's3';
    }

    public static function put(UploadedFile $file, string $directory): string
    {
        $path = $file->store($directory, ['disk' => self::diskName(), 'visibility' => 'private']);
        if (! is_string($path)) {
            throw new \RuntimeException('The file could not be uploaded.');
        }

        return $path;
    }

    /** @param  string|list<string>  $paths */
    public static function delete(string|array $paths): void
    {
        $paths = array_values(array_filter((array) $paths));
        if ($paths !== []) {
            self::disk()->delete($paths);
        }
    }

    /**
     * Send a file to the client after the caller has checked access.
     * R2: 302 to a presigned link. Local: streamed response.
     */
    /**
     * A short-lived link to a private file. On R2 this is the presigned R2 link itself, so the
     * client downloads straight from Cloudflare. On the local disk it is the API's signed route.
     *
     * @param  array<string, mixed>  $routeParams
     */
    public static function link(
        string $path,
        string $route,
        array $routeParams,
        DateTimeInterface $expiresAt,
        ?string $name = null,
        ?string $mime = null,
        bool $download = false,
    ): string {
        if (self::isRemote()) {
            return self::disk()->temporaryUrl($path, $expiresAt, self::responseHeaders($path, $name, $mime, $download));
        }

        return URL::temporarySignedRoute($route, $expiresAt, $routeParams);
    }

    public static function serve(string $path, ?string $name = null, ?string $mime = null, bool $download = false): Response
    {
        $disk = self::disk();
        $name ??= basename($path);

        if (self::isRemote()) {
            $url = $disk->temporaryUrl($path, now()->addMinutes((int) config('lms.uploads.temporary_url_minutes', 120)), self::responseHeaders($path, $name, $mime, $download));

            return redirect()->away($url, 302, ['Cache-Control' => 'private, no-store']);
        }

        abort_unless($disk->exists($path), 404);

        return $disk->response($path, $name, array_filter([
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store',
        ]), $download ? 'attachment' : 'inline');
    }

    /** @return array<string, string> */
    private static function responseHeaders(string $path, ?string $name, ?string $mime, bool $download): array
    {
        $name ??= basename($path);

        return array_filter([
            'ResponseContentType' => $mime,
            'ResponseContentDisposition' => ($download ? 'attachment' : 'inline').'; filename="'.addcslashes($name, '"\\').'"; filename*=UTF-8\'\''.rawurlencode($name),
            'ResponseCacheControl' => 'private, no-store',
        ]);
    }

    /**
     * Run a callback on a local copy of the file (for ffmpeg and similar tools).
     *
     * @template T
     *
     * @param  callable(string): T  $callback
     * @return T
     */
    public static function withLocalCopy(string $path, callable $callback): mixed
    {
        $disk = self::disk();
        if (! self::isRemote()) {
            return $callback($disk->path($path));
        }

        $local = tempnam(sys_get_temp_dir(), 'lms').'.'.pathinfo($path, PATHINFO_EXTENSION);
        $stream = $disk->readStream($path);
        $out = fopen($local, 'wb');
        if ($stream === null || $out === false) {
            throw new \RuntimeException('The file could not be read.');
        }
        stream_copy_to_stream($stream, $out);
        fclose($out);
        fclose($stream);

        try {
            return $callback($local);
        } finally {
            @unlink($local);
        }
    }

    public static function putLocalFile(string $localPath, string $path): void
    {
        $in = fopen($localPath, 'rb');
        if ($in === false) {
            throw new \RuntimeException('The file could not be read.');
        }
        try {
            self::disk()->writeStream($path, $in, ['visibility' => 'private']);
        } finally {
            if (is_resource($in)) {
                fclose($in);
            }
        }
    }
}
