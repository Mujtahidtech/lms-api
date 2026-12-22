<?php

declare(strict_types=1);

namespace App\Domain\Learning\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LessonComment extends Model
{
    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['lesson_id', 'user_id', 'parent_id', 'body', 'is_pinned', 'is_hidden'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['is_pinned' => 'boolean', 'is_hidden' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Lesson, $this> */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    /** @return HasMany<LessonComment, $this> */
    public function replies(): HasMany
    {
        return $this->hasMany(LessonComment::class, 'parent_id');
    }
}
