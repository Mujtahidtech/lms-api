<?php

declare(strict_types=1);

namespace App\Domain\Chat\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiveSessionAttendee extends Model
{
    use HasUlids;

    public $timestamps = false;

    /** @var list<string> */
    protected $fillable = ['live_session_id', 'user_id', 'joined_at', 'left_at', 'join_count'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['joined_at' => 'datetime', 'left_at' => 'datetime', 'join_count' => 'integer'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
