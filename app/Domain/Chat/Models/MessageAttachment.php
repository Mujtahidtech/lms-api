<?php

declare(strict_types=1);

namespace App\Domain\Chat\Models;

use App\Support\FileStorage;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MessageAttachment extends Model
{
    use HasUlids;

    /** @var list<string> */
    protected $hidden = ['file_path', 'thumbnail_path'];

    /** @var list<string> */
    protected $appends = ['url'];

    /** @var list<string> */
    protected $fillable = ['message_id', 'type', 'file_path', 'original_name', 'mime', 'size_bytes', 'duration_seconds', 'thumbnail_path'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['size_bytes' => 'integer', 'duration_seconds' => 'integer'];
    }

    /** @return BelongsTo<Message, $this> */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    public function getUrlAttribute(): string
    {
        $expiresAt = now()->addMinutes((int) config('lms.video.signed_url_minutes', 120));

        return FileStorage::link($this->file_path, 'media.chat', ['attachment' => $this->id], $expiresAt, $this->original_name, $this->mime);
    }
}
