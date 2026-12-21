<?php

declare(strict_types=1);

test('teachers list the lessons of a course, a unit or a chapter in order', function (): void {
    $w = lmsWorld();
    $c = lmsCourse($w['teacherToken']);
    $chapter = asToken($w['teacherToken'])->postJson('/api/v1/units/'.$c['unit'].'/chapters', ['title_ar' => 'فصل'])->assertCreated()->json('data.chapter.id');
    $l3 = asToken($w['teacherToken'])->postJson('/api/v1/lessons', ['unit_id' => $c['unit'], 'chapter_id' => $chapter, 'title_ar' => 'الدرس 3', 'type' => 'video'])
        ->assertCreated()->json('data.lesson.id');
    asToken($w['teacherToken'])->postJson('/api/v1/lessons/'.$c['l2'].'/disable')->assertOk();

    asToken($w['teacherToken'])->getJson('/api/v1/courses/'.$c['course'].'/lessons')
        ->assertOk()->assertJsonCount(3, 'data.lessons')
        ->assertJsonPath('data.lessons.0.id', $c['l1'])
        ->assertJsonPath('data.lessons.0.assets_count', 0)
        ->assertJsonMissingPath('data.lessons.0.content_ar')
        ->assertJsonMissingPath('data.lessons.0.is_locked');

    asToken($w['teacherToken'])->getJson('/api/v1/courses/'.$c['course'].'/lessons?type=pdf')->assertJsonCount(1, 'data.lessons');
    asToken($w['teacherToken'])->getJson('/api/v1/units/'.$c['unit'].'/lessons')->assertOk()->assertJsonCount(3, 'data.lessons');
    asToken($w['teacherToken'])->getJson('/api/v1/chapters/'.$chapter.'/lessons')
        ->assertOk()->assertJsonCount(1, 'data.lessons')->assertJsonPath('data.lessons.0.id', $l3);
});

test('students see only switched-on lessons with their lock and progress state', function (): void {
    $w = lmsWorld();
    $c = lmsCourse($w['teacherToken']);
    $student = lmsStudentToken($w['s1']);

    // Not enrolled: the outline is visible (like the course tree), every lesson locked.
    asToken($student)->getJson('/api/v1/courses/'.$c['course'].'/lessons')
        ->assertOk()->assertJsonPath('data.lessons.0.is_locked', true)->assertJsonPath('data.lessons.1.is_locked', true);
    asToken($student)->getJson('/api/v1/lessons/'.$c['l1'].'/assets')->assertForbidden();

    asToken($w['teacherToken'])->postJson('/api/v1/enrollments', ['course_id' => $c['course'], 'student_id' => $w['s1']['id']])->assertCreated();
    $list = asToken($student)->getJson('/api/v1/courses/'.$c['course'].'/lessons')->assertOk()->assertJsonCount(2, 'data.lessons');
    expect($list->json('data.lessons.0.is_locked'))->toBeFalse()
        ->and($list->json('data.lessons.0.is_completed'))->toBeFalse()
        ->and($list->json('data.lessons.0.watched_percentage'))->toBe(0)
        // The course has sequential_lock: lesson 2 opens after lesson 1.
        ->and($list->json('data.lessons.1.is_locked'))->toBeTrue()
        ->and($list->json('data.lessons.1.lock_reason'))->not->toBeNull();

    asToken($w['teacherToken'])->postJson('/api/v1/lessons/'.$c['l2'].'/disable')->assertOk();
    asToken($student)->getJson('/api/v1/courses/'.$c['course'].'/lessons')->assertOk()->assertJsonCount(1, 'data.lessons');

    // A locked lesson's files are refused.
    asToken($w['teacherToken'])->postJson('/api/v1/lessons/'.$c['l2'].'/enable')->assertOk();
    asToken($student)->getJson('/api/v1/lessons/'.$c['l2'].'/assets')->assertForbidden();
    asToken($student)->getJson('/api/v1/lessons/'.$c['l1'].'/assets')->assertOk()->assertJsonCount(0, 'data.assets');
});
