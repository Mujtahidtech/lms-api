<?php

declare(strict_types=1);

namespace App\Support\Concerns;

/**
 * Adds a locale-resolved value for each "{field}_ar / {field}_en" pair listed in $bilingual.
 * Models using this trait must declare: protected array $bilingual = ['title'];
 */
trait HasBilingual
{
    /** @return array<string, mixed> */
    public function toArray(): array
    {
        $array = parent::toArray();
        $locale = app()->getLocale() === 'en' ? 'en' : 'ar';
        $other = $locale === 'en' ? 'ar' : 'en';

        foreach ($this->bilingualFields() as $field) {
            $array[$field] = $this->getAttribute("{$field}_{$locale}") ?: $this->getAttribute("{$field}_{$other}");
        }

        return $array;
    }

    /** @return list<string> */
    protected function bilingualFields(): array
    {
        return $this->bilingual;
    }
}
