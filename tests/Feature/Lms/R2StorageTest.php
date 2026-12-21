<?php

declare(strict_types=1);

use App\Domain\Learning\Models\LessonAsset;
use App\Support\FileStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

beforeEach(function (): void {
    config(['lms.uploads.disk' => 'r2']);
    Storage::fake('r2');
    Storage::disk('r2')->buildTemporaryUrlsUsing(
        fn (string $path, DateTimeInterface $expires, array $options): string => 'https://bucket.r2.test/'.$path
            .'?X-Amz-Expires='.$expires->getTimestamp()
            .'&response-content-disposition='.rawurlencode((string) ($options['ResponseContentDisposition'] ?? ''))
            .'&X-Amz-Signature=test',
    );
});

test('uploads go to R2 and files are served by a presigned R2 redirect after the access check', function (): void {
    expect(FileStorage::isRemote())->toBeTrue();

    $w = lmsWorld();
    $c = lmsCourse($w['teacherToken']);

    $assetId = asToken($w['teacherToken'])->post('/api/v1/lessons/'.$c['l1'].'/assets', [
        'type' => 'video', 'file' => UploadedFile::fake()->create('intro.mp4', 500, 'video/mp4'),
    ], ['Accept' => 'application/json'])->assertCreated()
        ->assertJsonPath('data.playback.provider', 'r2')
        ->assertJsonMissingPath('data.asset.file_path')
        ->json('data.asset.id');

    $asset = LessonAsset::query()->findOrFail($assetId);
    expect($asset->file_path)->toStartWith('lessons/'.$c['l1'].'/')
        ->and($asset->video_provider)->toBe('r2');
    Storage::disk('r2')->assertExists($asset->file_path);
    expect(Storage::disk('local')->exists($asset->file_path))->toBeFalse();

    asToken($w['teacherToken'])->postJson('/api/v1/enrollments', ['course_id' => $c['course'], 'student_id' => $w['s1']['id']])->assertCreated();
    $playback = asToken(lmsStudentToken($w['s1'], 'device-1'))
        ->getJson('/api/v1/lessons/'.$c['l1'].'/assets/'.$assetId.'/signed-url')
        ->assertOk()->assertJsonPath('data.playback.provider', 'r2')->json('data.playback');

    // The playback link is the presigned R2 link itself: the video plays straight from Cloudflare.
    expect($playback['url'])
        ->toStartWith('https://bucket.r2.test/'.$asset->file_path.'?')
        ->toContain('response-content-disposition='.rawurlencode('inline; filename="intro.mp4"'))
        ->not->toContain('/api/v1/');

    // The lesson's file list carries the same kind of link.
    asToken(lmsStudentToken($w['s1'], 'device-1'))->getJson('/api/v1/lessons/'.$c['l1'].'/assets')
        ->assertOk()->assertJsonCount(1, 'data.assets')
        ->assertJsonPath('data.assets.0.playback.provider', 'r2')
        ->assertJsonMissingPath('data.assets.0.file_path');

    // The older API route (signed) still works and redirects to R2.
    $apiLink = URL::temporarySignedRoute('media.asset', now()->addMinutes(5), ['asset' => $assetId, 'viewer' => $w['s1']['user_id']]);
    expect($this->get($apiLink)->assertRedirect()->headers->get('Location'))->toStartWith('https://bucket.r2.test/');
    $this->get(preg_replace('/signature=[^&]+/', 'signature=bad', $apiLink))->assertForbidden();

    // Deleting the asset deletes the R2 object.
    asToken($w['teacherToken'])->deleteJson('/api/v1/lessons/'.$c['l1'].'/assets/'.$assetId)->assertOk();
    Storage::disk('r2')->assertMissing($asset->file_path);
});

test('chat attachments are stored on R2 and downloaded through a presigned link', function (): void {
    $w = lmsWorld();
    $conversation = asToken(lmsStudentToken($w['s1']))
        ->postJson('/api/v1/chat/conversations/direct', ['user_id' => $w['teacherUserId']])
        ->assertSuccessful()->json('data.conversation.id');

    $message = asToken($w['teacherToken'])->post('/api/v1/chat/conversations/'.$conversation.'/messages', [
        'type' => 'file', 'body' => 'ملف', 'attachments' => [UploadedFile::fake()->create('notes.pdf', 50, 'application/pdf')],
    ], ['Accept' => 'application/json'])->assertCreated()->json('data.message');

    expect($message['attachments'][0]['url'])->toStartWith('https://bucket.r2.test/chat/'.$conversation.'/');
    expect(Storage::disk('r2')->allFiles('chat/'.$conversation))->toHaveCount(1);
});

test('the local copy helper reads an R2 object for tools such as ffmpeg and uploads results back', function (): void {
    Storage::disk('r2')->put('chat/x/clip.mp4', 'video-bytes');

    $seen = FileStorage::withLocalCopy('chat/x/clip.mp4', function (string $local): string {
        expect(is_file($local))->toBeTrue();
        $thumb = tempnam(sys_get_temp_dir(), 't');
        file_put_contents($thumb, 'jpg-bytes');
        FileStorage::putLocalFile($thumb, 'chat/x/clip-thumb.jpg');
        @unlink($thumb);

        return (string) file_get_contents($local);
    });

    expect($seen)->toBe('video-bytes');
    expect(Storage::disk('r2')->get('chat/x/clip-thumb.jpg'))->toBe('jpg-bytes');
});
