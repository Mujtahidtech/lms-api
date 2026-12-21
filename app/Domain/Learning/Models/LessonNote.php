<?php

declare(strict_types=1);

namespace App\Domain\Learning\Models;

use App\Support\Concerns\HasBilingual;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;

class LessonNote extends Model
{
    use HasBilingual, HasUlids;

    /** @var list<string> */
    protected array $bilingual = ['title', 'body'];

    /** @var list<string> */
    protected $fillable = ['lesson_id', 'author_user_id', 'title_ar', 'title_en', 'body_ar', 'body_en'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [];
    }
}
