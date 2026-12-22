<?php

declare(strict_types=1);

use Symfony\Component\Finder\Finder;

/**
 * Every English error message written in the code must have an Arabic translation in lang/ar.json,
 * otherwise Arabic users would suddenly see English.
 *
 * @return list<string>
 */
function englishErrorMessagesInCode(): array
{
    $patterns = [
        "/abort(?:_if|_unless)?\([^;]*?,\s*\d{3},\s*(?:__\()?'((?:[^'\\\\]|\\\\.)*)'/s",
        "/ApiResponse::error\(\s*'[A-Z_0-9]+',\s*(?:__\()?'((?:[^'\\\\]|\\\\.)*)'/s",
        "/'(?:error_)?message' => (?:__\()?'((?:[^'\\\\]|\\\\.)*)'/",
        "/withMessages\(\[[^\]]*?=> \[(?:__\()?'((?:[^'\\\\]|\\\\.)*)'/s",
        "/HttpException\(\s*\d{3},\s*(?:__\()?'((?:[^'\\\\]|\\\\.)*)'/s",
        "/__\('((?:[^'\\\\]|\\\\.)*)'/",
    ];

    $found = [];
    foreach (Finder::create()->files()->in(base_path('app'))->name('*.php') as $file) {
        $code = $file->getContents();
        foreach ($patterns as $pattern) {
            preg_match_all($pattern, $code, $matches);
            foreach ($matches[1] as $message) {
                $found[] = stripslashes($message);
            }
        }
    }

    return array_values(array_unique($found));
}

it('has an Arabic translation for every error message in the code', function (): void {
    $arabic = json_decode((string) file_get_contents(lang_path('ar.json')), true);
    $messages = englishErrorMessagesInCode();

    expect(count($messages))->toBeGreaterThan(80)
        ->and(array_values(array_diff($messages, array_keys($arabic))))->toBe([]);
});

it('keeps the same :placeholders in the Arabic text', function (): void {
    $arabic = json_decode((string) file_get_contents(lang_path('ar.json')), true);

    foreach ($arabic as $english => $translation) {
        preg_match_all('/:[a-z_]+/', $english, $en);
        preg_match_all('/:[a-z_]+/', $translation, $ar);
        sort($en[0]);
        sort($ar[0]);
        expect($ar[0])->toBe($en[0], "Placeholders differ for: {$english}");
    }
});

it('has an Arabic field name for every validated field', function (): void {
    $attributes = require lang_path('ar/validation.php');

    foreach (['name', 'email', 'password', 'mobile', 'title_ar', 'course_id', 'student_id', 'price_cents'] as $field) {
        expect($attributes['attributes'])->toHaveKey($field);
    }
    app()->setLocale('ar');
    expect(__('validation.required', ['attribute' => __('validation.attributes.title_ar')]))->toBe('حقل العنوان بالعربي مطلوب.');
});
