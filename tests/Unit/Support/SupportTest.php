<?php

declare(strict_types=1);

use App\Domain\Identity\Enums\UserRole;
use App\Domain\Learning\Models\Course;
use App\Domain\Team\Models\Assistant;
use App\Http\Middleware\SetLocale;
use App\Models\User;
use App\Support\Access;
use App\Support\ApiResponse;
use App\Support\Spreadsheet;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Pagination\LengthAwarePaginator;
use Symfony\Component\HttpKernel\Exception\HttpException;

describe('ApiResponse', function (): void {
    it('wraps data in the success envelope', function (): void {
        $response = ApiResponse::success(['a' => 1], ['page' => 2], 201);

        expect($response->status())->toBe(201)
            ->and($response->getData(true))->toBe(['success' => true, 'data' => ['a' => 1], 'meta' => ['page' => 2]]);
    });

    it('builds the error envelope and only adds errors when given', function (): void {
        expect(ApiResponse::error('X', 'Bad', [], 418)->getData(true))->toBe(['success' => false, 'error' => ['code' => 'X', 'message' => 'Bad']])
            ->and(ApiResponse::error('X', 'Bad', ['f' => ['e']])->getData(true)['error']['errors'])->toBe(['f' => ['e']])
            ->and(ApiResponse::error('X', 'Bad')->status())->toBe(400);
    });

    it('paginates with meta and an optional mapper', function (): void {
        $paginator = new LengthAwarePaginator([1, 2], 5, 2, 1);
        $data = ApiResponse::paginated($paginator, 'items', fn ($n) => $n * 10)->getData(true);

        expect($data['data']['items'])->toBe([10, 20])
            ->and($data['meta'])->toMatchArray(['total' => 5, 'per_page' => 2, 'current_page' => 1, 'last_page' => 3]);
    });

    it('clamps per_page between 1 and 100', function (): void {
        expect(ApiResponse::perPage(Request::create('/', 'GET', ['per_page' => 500])))->toBe(100)
            ->and(ApiResponse::perPage(Request::create('/', 'GET', ['per_page' => 0])))->toBe(1)
            ->and(ApiResponse::perPage(Request::create('/'), 15))->toBe(15);
    });
});

describe('SetLocale middleware', function (): void {
    it('uses Accept-Language ar|en and defaults to Arabic', function (string $header, string $expected): void {
        $request = Request::create('/');
        $request->headers->set('Accept-Language', $header);

        $response = (new SetLocale)->handle($request, fn () => response('ok'));

        expect(app()->getLocale())->toBe($expected)
            ->and($response->headers->get('Content-Language'))->toBe($expected);
    })->with([
        'english' => ['en', 'en'],
        'english with region' => ['en-US,en;q=0.9', 'en'],
        'arabic' => ['ar', 'ar'],
        'unsupported falls back to arabic' => ['fr', 'ar'],
        'empty falls back to arabic' => ['', 'ar'],
    ]);
});

describe('HasBilingual', function (): void {
    it('adds the field resolved for the current locale, falling back to Arabic', function (): void {
        $course = new Course(['title_ar' => 'عربي', 'title_en' => 'English']);
        $arabicOnly = new Course(['title_ar' => 'عربي فقط']);

        app()->setLocale('en');
        expect($course->toArray()['title'])->toBe('English')
            ->and($arabicOnly->toArray()['title'])->toBe('عربي فقط');

        app()->setLocale('ar');
        expect($course->toArray()['title'])->toBe('عربي');
    });
});

describe('Access', function (): void {
    it('resolves the owner root for each role', function (): void {
        $teacher = unitTeacher();

        expect(Access::root($teacher->user))->toBe([null, $teacher->id])
            ->and(Access::root(unitSupervisor()))->toBe([null, null]);
    });

    it('lets owners and supervisors manage rows, nobody else', function (): void {
        $teacher = unitTeacher();
        $other = unitTeacher();

        expect(Access::canManage($teacher->user, null, $teacher->id))->toBeTrue()
            ->and(Access::canManage($other->user, null, $teacher->id))->toBeFalse()
            ->and(Access::canManage(unitSupervisor(), null, $teacher->id))->toBeTrue();
    });

    it('gives assistants only the permissions they were granted', function (): void {
        $teacher = unitTeacher();
        $user = User::query()->create(['name' => 'A', 'mobile' => '01299999999', 'email' => 'u01299999999@lms.test', 'password' => 'x', 'role' => UserRole::Assistant, 'status' => 'active']);
        Assistant::query()->create(['user_id' => $user->id, 'teacher_id' => $teacher->id, 'permissions' => ['attendance.take'], 'is_active' => true]);

        expect(Access::hasPermission($user, 'attendance.take'))->toBeTrue()
            ->and(Access::hasPermission($user, 'payments.collect'))->toBeFalse()
            ->and(Access::canManage($user, null, $teacher->id, 'attendance.take'))->toBeTrue()
            ->and(Access::canManage($user, null, $teacher->id, 'payments.collect'))->toBeFalse();

        $user->assistant->update(['is_active' => false]);
        expect(Access::root($user->refresh()))->toBe([null, null]);
    });

    it('scopes queries to the owner', function (): void {
        $teacher = unitTeacher();
        $other = unitTeacher();
        unitCourse($teacher);
        unitCourse($other);

        expect(Access::scope(Course::query(), $teacher->user)->count())->toBe(1)
            ->and(Access::scope(Course::query(), unitSupervisor())->count())->toBe(2);
    });

    it('refuses non-staff in requireStaff with 403', function (): void {
        $student = unitStudent(unitTeacher());

        expect(fn () => Access::requireStaff($student->user))->toThrow(HttpException::class);
    });
});

describe('Spreadsheet', function (): void {
    it('reads CSV rows keyed by lower-cased headers and skips blank rows', function (): void {
        $file = UploadedFile::fake()->createWithContent('s.csv', "\xEF\xBB\xBFName,Parent_Mobile\n Ali ,0110\n,\nMona,0111\n");

        expect(Spreadsheet::read($file))->toBe([
            ['name' => 'Ali', 'parent_mobile' => '0110'],
            ['name' => 'Mona', 'parent_mobile' => '0111'],
        ]);
    });
});
