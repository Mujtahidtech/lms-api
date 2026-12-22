<?php

declare(strict_types=1);

namespace App\Support;

/**
 * Arabic + English fields: "{field}_ar" and "{field}_en".
 *
 * Requests send either or both. Responses return both plus "{field}" resolved for the
 * request language (Accept-Language), falling back to the other language.
 */
final class Bilingual
{
    /**
     * Validation rules for text pairs.
     *
     * @param  list<string>  $fields
     * @return array<string, list<string>>
     */
    public static function rules(array $fields, int $max = 255, string $presence = 'nullable'): array
    {
        $rules = [];
        foreach ($fields as $field) {
            $rules["{$field}_ar"] = [$presence, 'nullable', 'string', "max:{$max}"];
            $rules["{$field}_en"] = [$presence, 'nullable', 'string', "max:{$max}"];
        }

        return $rules;
    }

    /**
     * Validation rules for list pairs, e.g. grade_levels_ar: ["الصف الأول"].
     *
     * @param  list<string>  $fields
     * @return array<string, list<string>>
     */
    public static function listRules(array $fields, int $max = 100): array
    {
        $rules = [];
        foreach ($fields as $field) {
            foreach (['ar', 'en'] as $lang) {
                $rules["{$field}_{$lang}"] = ['sometimes', 'nullable', 'array', 'max:50'];
                $rules["{$field}_{$lang}.*"] = ['string', "max:{$max}"];
            }
        }

        return $rules;
    }

    /**
     * The pair columns that were sent (sent as null clears the value).
     *
     * @param  array<string, mixed>  $data
     * @param  list<string>  $fields
     * @return array<string, mixed>
     */
    public static function pick(array $data, array $fields): array
    {
        $picked = [];
        foreach ($fields as $field) {
            foreach (['ar', 'en'] as $lang) {
                $key = "{$field}_{$lang}";
                if (array_key_exists($key, $data)) {
                    $value = $data[$key];
                    $picked[$key] = is_string($value) ? (trim($value) === '' ? null : trim($value)) : $value;
                }
            }
        }

        return $picked;
    }

    public static function locale(): string
    {
        return app()->getLocale() === 'en' ? 'en' : 'ar';
    }

    public static function resolve(mixed $ar, mixed $en): mixed
    {
        [$first, $second] = self::locale() === 'en' ? [$en, $ar] : [$ar, $en];

        return ($first === null || $first === '' || $first === []) ? $second : $first;
    }

    /**
     * "{field}", "{field}_ar", "{field}_en" for a response.
     *
     * @return array<string, mixed>
     */
    public static function present(object $model, string $field, mixed $empty = null): array
    {
        $ar = $model->{"{$field}_ar"} ?? null;
        $en = $model->{"{$field}_en"} ?? null;

        return [
            $field => self::resolve($ar, $en) ?? $empty,
            "{$field}_ar" => $ar ?? $empty,
            "{$field}_en" => $en ?? $empty,
        ];
    }
}
