<?php

declare(strict_types=1);

use App\Domain\Learning\Http\Controllers\ContentController;
use App\Domain\Learning\Http\Controllers\CourseController;
use App\Domain\Learning\Http\Controllers\DiscussionController;
use Illuminate\Support\Facades\Route;

Route::get('media/assets/{asset}', [ContentController::class, 'stream'])
    ->middleware('signed')
    ->name('media.asset');

Route::middleware(['auth:sanctum', 'account.active'])->group(function (): void {
    Route::get('my/courses', [CourseController::class, 'myCourses']);

    Route::get('courses', [CourseController::class, 'index']);
    Route::post('courses', [CourseController::class, 'store']);
    Route::get('courses/{course}', [CourseController::class, 'show']);
    Route::put('courses/{course}', [CourseController::class, 'update']);
    Route::delete('courses/{course}', [CourseController::class, 'destroy']);
    Route::post('courses/{course}/publish', [CourseController::class, 'publish']);
    Route::post('courses/{course}/archive', [CourseController::class, 'archive']);
    Route::get('courses/{course}/tree', [CourseController::class, 'tree']);

    Route::get('courses/{course}/units', [ContentController::class, 'units']);
    Route::post('courses/{course}/units', [ContentController::class, 'storeUnit']);
    Route::put('units/{unit}', [ContentController::class, 'updateUnit']);
    Route::delete('units/{unit}', [ContentController::class, 'destroyUnit']);

    Route::get('units/{unit}/chapters', [ContentController::class, 'chapters']);
    Route::post('units/{unit}/chapters', [ContentController::class, 'storeChapter'])->middleware('feature:has_chapters');
    Route::put('chapters/{chapter}', [ContentController::class, 'updateChapter']);
    Route::delete('chapters/{chapter}', [ContentController::class, 'destroyChapter']);

    Route::get('courses/{course}/lessons', [ContentController::class, 'lessons']);
    Route::get('units/{unit}/lessons', [ContentController::class, 'unitLessons']);
    Route::get('chapters/{chapter}/lessons', [ContentController::class, 'chapterLessons']);
    Route::post('lessons', [ContentController::class, 'storeLesson']);
    Route::get('lessons/{lesson}', [ContentController::class, 'showLesson']);
    Route::put('lessons/{lesson}', [ContentController::class, 'updateLesson']);
    Route::delete('lessons/{lesson}', [ContentController::class, 'destroyLesson']);
    Route::post('lessons/{lesson}/progress', [ContentController::class, 'progress']);

    Route::get('lessons/{lesson}/assets', [ContentController::class, 'assets']);
    Route::post('lessons/{lesson}/assets', [ContentController::class, 'storeAsset']);
    Route::delete('lessons/{lesson}/assets/{asset}', [ContentController::class, 'destroyAsset']);
    Route::get('lessons/{lesson}/assets/{asset}/signed-url', [ContentController::class, 'signedUrl']);

    Route::get('lessons/{lesson}/notes', [DiscussionController::class, 'notes']);
    Route::post('lessons/{lesson}/notes', [DiscussionController::class, 'storeNote']);
    Route::put('notes/{note}', [DiscussionController::class, 'updateNote']);
    Route::delete('notes/{note}', [DiscussionController::class, 'destroyNote']);

    Route::get('lessons/{lesson}/comments', [DiscussionController::class, 'comments']);
    Route::post('lessons/{lesson}/comments', [DiscussionController::class, 'storeComment']);
    Route::patch('comments/{comment}', [DiscussionController::class, 'updateComment']);
    Route::delete('comments/{comment}', [DiscussionController::class, 'destroyComment']);
});
