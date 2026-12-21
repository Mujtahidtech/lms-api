<?php

declare(strict_types=1);

namespace App\Domain\Commerce\Models;

use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class WalletTransaction extends Model
{
    use HasUlids;

    public const UPDATED_AT = null;

    /** @var list<string> */
    protected $fillable = ['student_id', 'type', 'amount_cents', 'balance_after_cents', 'source', 'reference_id', 'note', 'created_by', 'created_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['amount_cents' => 'integer', 'balance_after_cents' => 'integer', 'created_at' => 'datetime'];
    }
}
