<?php

declare(strict_types=1);

namespace App\Domain\Engagement\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class PushToken extends Model
{
    use HasUlids;

    protected $table = 'device_push_tokens';

    /** @var list<string> */
    protected $fillable = ['user_id', 'token', 'platform'];
}
