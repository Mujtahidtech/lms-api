<?php

declare(strict_types=1);

namespace App\Domain\Chat\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConversationParticipant extends Model
{
    use HasUlids;

    /** @var list<string> */
    protected $fillable = ['conversation_id', 'user_id', 'role', 'last_read_at', 'last_read_message_id', 'is_muted', 'muted_until'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['last_read_at' => 'datetime', 'is_muted' => 'boolean', 'muted_until' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Conversation, $this> */
    public function conversation(): BelongsTo
    {
        return $this->belongsTo(Conversation::class);
    }

    public function isMutedNow(): bool
    {
        return $this->is_muted && ($this->muted_until === null || $this->muted_until->isFuture());
    }
}
