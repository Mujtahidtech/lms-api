<?php

declare(strict_types=1);

namespace App\Domain\Subscriptions\Models;

use App\Domain\Subscriptions\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

class Subscription extends Model
{
    use HasUlids;

    /** @var list<string> */
    protected $fillable = [
        'subscriber_type', 'subscriber_id', 'plan_id', 'price_key', 'custom_features', 'status',
        'starts_at', 'ends_at', 'trial_ends_at', 'grace_ends_at', 'amount_cents', 'amount_paid_cents',
        'payment_method', 'gateway', 'gateway_ref', 'notes', 'activated_by', 'expiring_notified_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => SubscriptionStatus::class,
            'custom_features' => 'array',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'trial_ends_at' => 'datetime',
            'grace_ends_at' => 'datetime',
            'expiring_notified_at' => 'datetime',
            'amount_cents' => 'integer',
            'amount_paid_cents' => 'integer',
        ];
    }

    /** @return BelongsTo<Plan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class)->withTrashed();
    }

    /** @return MorphTo<Model, $this> */
    public function subscriber(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return array<string, mixed> */
    public function effectiveFeatures(): array
    {
        return array_merge($this->plan->features ?? [], $this->custom_features ?? []);
    }
}
