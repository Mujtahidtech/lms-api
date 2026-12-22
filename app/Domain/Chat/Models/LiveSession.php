<?php

declare(strict_types=1);

namespace App\Domain\Chat\Models;

use App\Domain\Team\Models\Group;
use App\Support\Concerns\HasBilingual;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LiveSession extends Model
{
    use HasBilingual, HasUlids;

    /** @var list<string> */
    protected array $bilingual = ['title'];

    /** @var list<string> */
    protected $fillable = ['center_id', 'teacher_id', 'conversation_id', 'group_id', 'course_id', 'student_id', 'title_ar', 'title_en', 'provider', 'room_id', 'status', 'scheduled_at', 'started_at', 'ended_at', 'recording_url', 'created_by'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'started_at' => 'datetime', 'ended_at' => 'datetime'];
    }

    /** @return HasMany<LiveSessionAttendee, $this> */
    public function attendees(): HasMany
    {
        return $this->hasMany(LiveSessionAttendee::class);
    }

    /** @return BelongsTo<Group, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    /** @return BelongsTo<Conversation, $this> */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }
}
