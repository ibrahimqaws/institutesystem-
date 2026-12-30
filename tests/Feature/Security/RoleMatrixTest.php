<?php

namespace Tests\Feature\Security;

use App\Models\Batch;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Expense;
use App\Models\Grade;
use App\Models\Material;
use App\Models\Payment;
use App\Models\Payroll;
use App\Models\StudentNote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route as LaravelRoute;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * مصفوفة الصلاحيات (UC-01): كل مسار داخل مجموعات admin / teacher / student
 * يجب أن يرفض (403) أي دور آخر، ويحوّل الزائر إلى تسجيل الدخول.
 * الاختبار يقرأ المسارات من الراوتر نفسه، فأي مسار يُضاف لاحقاً دون حماية يكسر الاختبار تلقائياً.
 */
class RoleMatrixTest extends TestCase
{
    use RefreshDatabase;

    private const PREFIX_ROLE = [
        'admin.' => 'admin',
        'teacher.' => 'teacher',
        'student.' => 'student',
    ];

    /** @var array<string,int> معرّفات سجلات حقيقية لتعبئة معاملات المسارات */
    private array $ids = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->buildFixtures();
    }

    private function buildFixtures(): void
    {
        $owner = User::factory()->create(['role' => 'teacher', 'is_active' => true]);
        $student = User::factory()->create(['role' => 'student', 'is_active' => true]);
        $course = Course::create(['title' => 'PHP', 'price' => 500, 'duration_hours' => 40]);
        $room = Classroom::create(['name' => 'A1', 'capacity' => 20, 'type' => 'lecture']);
        $batch = Batch::create([
            'name' => 'B1', 'course_id' => $course->id, 'teacher_id' => $owner->id,
            'classroom_id' => $room->id, 'start_date' => '2026-10-01', 'status' => 'active',
        ]);
        $enrollment = Enrollment::create([
            'student_id' => $student->id, 'batch_id' => $batch->id,
            'enrollment_date' => '2026-10-01', 'status' => 'active',
        ]);
        $payment = Payment::create([
            'student_id' => $student->id, 'batch_id' => $batch->id, 'amount_paid' => 100,
            'payment_date' => '2026-10-02', 'payment_method' => 'cash', 'receipt_number' => 'REC-TEST-1',
        ]);
        $expense = Expense::create([
            'title' => 'إيجار', 'category' => 'rent', 'amount' => 50, 'expense_date' => '2026-10-02',
        ]);
        $payroll = Payroll::create([
            'user_id' => $owner->id, 'period_month' => '2026-10-01', 'base_amount' => 300,
            'bonus' => 0, 'deductions' => 0, 'net_amount' => 300, 'status' => 'pending',
        ]);
        $grade = Grade::create([
            'batch_id' => $batch->id, 'student_id' => $student->id,
            'title' => 'نصفي', 'score' => 80, 'max_score' => 100,
        ]);
        $material = Material::create([
            'batch_id' => $batch->id, 'teacher_id' => $owner->id, 'title' => 'م1', 'type' => 'assignment',
        ]);
        $note = StudentNote::create([
            'student_id' => $student->id, 'teacher_id' => $owner->id, 'batch_id' => $batch->id,
            'type' => 'academic', 'content' => 'ملاحظة',
        ]);

        $this->ids = [
            'batch' => $batch->id, 'user' => $student->id, 'course' => $course->id,
            'classroom' => $room->id, 'enrollment' => $enrollment->id, 'payment' => $payment->id,
            'expense' => $expense->id, 'payroll' => $payroll->id, 'grade' => $grade->id,
            'material' => $material->id, 'note' => $note->id,
        ];
    }

    /** @return array<int,array{0:string,1:string,2:string,3:string}> [prefix-role, method, uri, name] */
    private function protectedRoutes(): array
    {
        $found = [];

        foreach (Route::getRoutes() as $route) {
            /** @var LaravelRoute $route */
            $name = (string) $route->getName();

            foreach (self::PREFIX_ROLE as $prefix => $role) {
                if (! str_starts_with($name, $prefix)) {
                    continue;
                }

                $method = collect($route->methods())->first(fn ($m) => ! in_array($m, ['HEAD', 'OPTIONS'], true));
                $found[] = [$role, $method, $this->fillUri($route), $name];
            }
        }

        return $found;
    }

    private function fillUri(LaravelRoute $route): string
    {
        $uri = $route->uri();

        foreach ($route->parameterNames() as $param) {
            $this->assertArrayHasKey($param, $this->ids, "معامل مسار غير معروف في الاختبار: {$param}");
            $uri = preg_replace('/\{' . $param . '\??\}/', (string) $this->ids[$param], $uri);
        }

        return '/' . ltrim($uri, '/');
    }

    private function actor(string $role): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => true]);
    }

    public function test_route_inventory_is_not_empty_and_covers_all_three_panels(): void
    {
        $roles = collect($this->protectedRoutes())->pluck(0)->unique()->sort()->values()->all();

        $this->assertSame(['admin', 'student', 'teacher'], $roles);
        $this->assertGreaterThan(40, count($this->protectedRoutes()));
    }

    public function test_guests_are_redirected_to_login_on_every_protected_route(): void
    {
        foreach ($this->protectedRoutes() as [$role, $method, $uri, $name]) {
            $response = $this->call($method, $uri);

            $response->assertRedirect(route('login'));
        }
    }

    public function test_every_role_is_forbidden_on_other_roles_routes(): void
    {
        foreach (['admin', 'teacher', 'student'] as $actorRole) {
            $actor = $this->actor($actorRole);

            foreach ($this->protectedRoutes() as [$routeRole, $method, $uri, $name]) {
                if ($routeRole === $actorRole) {
                    continue;
                }

                $response = $this->actingAs($actor)->call($method, $uri);

                $this->assertSame(
                    403,
                    $response->getStatusCode(),
                    "الدور {$actorRole} يجب أن يُمنع من {$method} {$uri} ({$name}) لكن الحالة كانت {$response->getStatusCode()}"
                );
            }
        }
    }

    public function test_disabled_account_is_logged_out_on_next_request(): void
    {
        $student = $this->actor('student');
        $this->actingAs($student)->get(route('student.dashboard'))->assertOk();

        $student->update(['is_active' => false]);

        $this->get(route('student.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_disabled_account_cannot_log_in(): void
    {
        $student = User::factory()->create(['role' => 'student', 'is_active' => false]);

        $this->post('/login', ['email' => $student->email, 'password' => 'password']);

        $this->assertGuest();
    }

    public function test_unknown_role_is_rejected_from_dashboard_redirect(): void
    {
        $odd = User::factory()->create(['role' => 'user', 'is_active' => true]);

        $this->actingAs($odd)->get('/dashboard')->assertForbidden();
    }

    public function test_dashboard_redirects_each_role_to_its_own_panel(): void
    {
        $this->actingAs($this->actor('admin'))->get('/dashboard')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($this->actor('teacher'))->get('/dashboard')->assertRedirect(route('teacher.dashboard'));
        $this->actingAs($this->actor('student'))->get('/dashboard')->assertRedirect(route('student.dashboard'));
    }

    public function test_only_login_and_password_reset_routes_exist_outside_role_groups(): void
    {
        $allowedNamePrefixes = ['admin.', 'teacher.', 'student.'];
        $allowedNames = [
            'login', 'password.request', 'password.email', 'password.reset', 'password.store',
            'password.update', 'logout', 'dashboard', 'profile.edit', 'profile.update',
            'profile.avatar.update', 'profile.avatar.destroy',
        ];

        foreach (Route::getRoutes() as $route) {
            $name = (string) $route->getName();
            $uri = $route->uri();

            // مسارات إطار العمل وأدواته
            if (in_array($uri, ['up', '/'], true) || str_starts_with($uri, 'storage/') || str_starts_with($uri, 'sanctum')) {
                continue;
            }

            $ok = in_array($name, $allowedNames, true)
                || collect($allowedNamePrefixes)->contains(fn ($p) => str_starts_with($name, $p));

            $this->assertTrue($ok, "مسار خارج النطاق وغير محمي بدور: [{$name}] {$uri}");
        }
    }
}
