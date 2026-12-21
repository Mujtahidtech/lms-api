<?php

declare(strict_types=1);

namespace App\Domain\Subscriptions\Models;

use App\Support\Concerns\HasBilingual;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Plan extends Model
{
    use HasBilingual, HasUlids, SoftDeletes;

    /** @var list<string> */
    protected array $bilingual = ['name', 'description'];

    /** @var list<string> */
    protected $fillable = [
        'name_ar', 'name_en', 'description_ar', 'description_en', 'prices', 'features', 'is_active', 'sort_order',
    ];

    /** @var list<string> */
    protected $hidden = ['deleted_at'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'prices' => 'array',
            'features' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /** @return array<string, mixed>|null */
    public function price(?string $key): ?array
    {
        foreach ($this->prices ?? [] as $price) {
            if (($price['key'] ?? null) === $key) {
                return $price;
            }
        }

        return null;
    }

    /** @return HasMany<Subscription, $this> */
    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }
}
