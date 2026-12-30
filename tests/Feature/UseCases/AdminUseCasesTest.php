<?php

namespace Tests\Feature\UseCases;

use App\Models\Attendance;
use App\Models\Batch;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

/**
 * تغطية حالات استخدام المدير UC-02 … UC-09 (المسار السعيد + القواعد الأساسية).
 * الاختبارات السلبية والحمايات التفصيلية موجودة في tests/Feature/Admin/AdminPanelTest.php.
 */
class AdminUseCasesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
    }

    private function make(string $role, array $extra = []): User
    {
        return User::factory()->create(array_merge(['role' => $role, 'is_active' => true], $extra));
    }

    private function course(float $price = 500): Course
    {
        return Course::create(['title' => 'PHP', 'price' => $price, 'duration_hours' => 40]);
    }

    private function batchPayload(array $extra = []): array
    {
        $course = Course::first() ?? $this->course();
        $teacher = User::where('role', 'teacher')->first() ?? $this->make('teacher');
        $room = Classroom::first() ?? Classroom::create(['name' => 'A1', 'capacity' => 20, 'type' => 'lecture']);

        return array_merge([
            'name' => 'مجموعة المساء',
            'course_id' => $course->id,
            'teacher_id' => $teacher->id,
            'classroom_id' => $room->id,
            'days' => ['sat', 'mon'],
            'start_time' => '16:00',
            'end_time' => '18:00',
            'start_date' => '2026-10-01',
            'status' => 'active',
        ], $extra);
    }

    // ---------------------------------------------------------------- UC-02

    public function test_uc02_admin_creates_teacher_and_student_accounts(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'أحمد المدرس', 'email' => 'ahmad@institute.test', 'phone' => '0500000000',
            'role' => 'teacher', 'is_active' => true, 'salary' => 1500, 'password' => 'secret-pass-1',
        ])->assertSessionHasNoErrors();

        $teacher = User::where('email', 'ahmad@institute.test')->firstOrFail();
        $this->assertSame('teacher', $teacher->role);
        $this->assertTrue(Hash::check('secret-pass-1', $teacher->password), 'كلمة المرور يجب أن تُخزَّن مشفّرة');
        $this->assertNotSame('secret-pass-1', $teacher->password);
        $this->assertEquals(1500, $teacher->salary);

        // الطالب لا يحمل راتباً حتى لو أُرسل
        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'سارة', 'email' => 'sara@institute.test',
            'role' => 'student', 'is_active' => true, 'salary' => 999, 'password' => 'secret-pass-2',
        ])->assertSessionHasNoErrors();

        $this->assertNull(User::where('email', 'sara@institute.test')->first()->salary);
    }

    public function test_uc02_rejects_unknown_role_duplicate_email_and_short_password(): void
    {
        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'x', 'email' => 'x@institute.test', 'role' => 'superadmin',
            'is_active' => true, 'password' => 'secret-pass-1',
        ])->assertSessionHasErrors('role');

        $existing = $this->make('student');
        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'y', 'email' => $existing->email, 'role' => 'student',
            'is_active' => true, 'password' => 'secret-pass-1',
        ])->assertSessionHasErrors('email');

        $this->actingAs($this->admin)->post(route('admin.users.store'), [
            'name' => 'z', 'email' => 'z@institute.test', 'role' => 'student',
            'is_active' => true, 'password' => '123',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'x@institute.test']);
        $this->assertDatabaseMissing('users', ['email' => 'z@institute.test']);
    }

    public function test_uc02_admin_updates_user_and_password_is_optional(): void
    {
        $student = $this->make('student', ['name' => 'قديم']);
        $oldHash = $student->password;

        $this->actingAs($this->admin)->put(route('admin.users.update', $student), [
            'name' => 'جديد', 'email' => $student->email, 'phone' => '0511111111',
            'role' => 'student', 'is_active' => true,
        ])->assertSessionHasNoErrors();

        $student->refresh();
        $this->assertSame('جديد', $student->name);
        $this->assertSame($oldHash, $student->password, 'تعديل بدون كلمة مرور يجب ألا يغيّرها');
    }

    public function test_uc02_admin_deletes_user_without_records(): void
    {
        $student = $this->make('student');

        $this->actingAs($this->admin)->delete(route('admin.users.destroy', $student));

        $this->assertDatabaseMissing('users', ['id' => $student->id]);
    }

    // ---------------------------------------------------------------- UC-03

    public function test_uc03_classroom_crud(): void
    {
        $this->actingAs($this->admin)->post(route('admin.classrooms.store'), [
            'name' => 'مختبر 1', 'capacity' => 25, 'type' => 'lab',
        ])->assertSessionHasNoErrors();

        $room = Classroom::where('name', 'مختبر 1')->firstOrFail();

        $this->actingAs($this->admin)->put(route('admin.classrooms.update', $room), [
            'name' => 'مختبر 2', 'capacity' => 30, 'type' => 'lab',
        ])->assertSessionHasNoErrors();
        $this->assertSame(30, (int) $room->fresh()->capacity);

        $this->actingAs($this->admin)->post(route('admin.classrooms.store'), [
            'name' => 'خطأ', 'capacity' => 0, 'type' => 'spaceship',
        ])->assertSessionHasErrors(['capacity', 'type']);

        $this->actingAs($this->admin)->delete(route('admin.classrooms.destroy', $room));
        $this->assertDatabaseMissing('classrooms', ['id' => $room->id]);
    }

    // ---------------------------------------------------------------- UC-04

    public function test_uc04_course_crud_with_price_and_hours(): void
    {
        $this->actingAs($this->admin)->post(route('admin.courses.store'), [
            'title' => 'لارافيل', 'description' => 'وصف', 'price' => 750.5, 'duration_hours' => 60,
        ])->assertSessionHasNoErrors();

        $course = Course::where('title', 'لارافيل')->firstOrFail();
        $this->assertEquals(750.5, (float) $course->price);
        $this->assertSame(60, (int) $course->duration_hours);

        $this->actingAs($this->admin)->put(route('admin.courses.update', $course), [
            'title' => 'لارافيل متقدم', 'price' => 900, 'duration_hours' => 80,
        ])->assertSessionHasNoErrors();
        $this->assertSame('لارافيل متقدم', $course->fresh()->title);

        $this->actingAs($this->admin)->post(route('admin.courses.store'), [
            'title' => '', 'price' => -5, 'duration_hours' => 0,
        ])->assertSessionHasErrors(['title', 'price', 'duration_hours']);

        $this->actingAs($this->admin)->delete(route('admin.courses.destroy', $course));
        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }

    // ---------------------------------------------------------------- UC-05

    public function test_uc05_batch_links_teacher_room_and_time(): void
    {
        $payload = $this->batchPayload();

        $this->actingAs($this->admin)->post(route('admin.batches.store'), $payload)
            ->assertSessionHasNoErrors();

        $batch = Batch::where('name', 'مجموعة المساء')->firstOrFail();
        $this->assertSame($payload['teacher_id'], $batch->teacher_id);
        $this->assertSame($payload['classroom_id'], $batch->classroom_id);
        $this->assertSame('sat,mon', $batch->days);
        $this->assertStringStartsWith('16:00', $batch->start_time);
        $this->assertStringStartsWith('18:00', $batch->end_time);
        $this->assertStringContainsString('السبت', $batch->schedule_label);
    }

    public function test_uc05_batch_validation_rejects_bad_input(): void
    {
        $student = $this->make('student');

        $this->actingAs($this->admin)->post(route('admin.batches.store'), $this->batchPayload([
            'teacher_id' => $student->id,            // ليس مدرساً
            'days' => ['funday'],                    // يوم غير معروف
            'start_time' => '18:00', 'end_time' => '16:00', // النهاية قبل البداية
        ]))->assertSessionHasErrors(['teacher_id', 'days.0', 'end_time']);

        $this->assertSame(0, Batch::count());
    }

    public function test_uc05_same_room_overlap_is_rejected_but_other_days_are_fine(): void
    {
        $first = $this->batchPayload();
        $this->actingAs($this->admin)->post(route('admin.batches.store'), $first)->assertSessionHasNoErrors();

        // مدرس مختلف لكن نفس القاعة والأيام والوقت => تعارض
        $otherTeacher = $this->make('teacher');
        $this->actingAs($this->admin)->post(route('admin.batches.store'), $this->batchPayload([
            'name' => 'مجموعة ثانية', 'teacher_id' => $otherTeacher->id,
            'start_time' => '17:00', 'end_time' => '19:00',
        ]))->assertSessionHasErrors('schedule');

        // نفس القاعة بأيام أخرى => مسموح
        $this->actingAs($this->admin)->post(route('admin.batches.store'), $this->batchPayload([
            'name' => 'مجموعة ثالثة', 'teacher_id' => $otherTeacher->id, 'days' => ['tue', 'thu'],
        ]))->assertSessionHasNoErrors();

        $this->assertSame(2, Batch::count());
    }

    public function test_uc05_empty_batch_can_be_deleted_but_batch_with_enrollment_cannot(): void
    {
        $this->actingAs($this->admin)->post(route('admin.batches.store'), $this->batchPayload());
        $batch = Batch::firstOrFail();

        $student = $this->make('student');
        Enrollment::create(['student_id' => $student->id, 'batch_id' => $batch->id, 'enrollment_date' => '2026-10-02', 'status' => 'active']);

        $this->actingAs($this->admin)->delete(route('admin.batches.destroy', $batch));
        $this->assertDatabaseHas('batches', ['id' => $batch->id]);

        Enrollment::query()->delete();
        $this->actingAs($this->admin)->delete(route('admin.batches.destroy', $batch));
        $this->assertDatabaseMissing('batches', ['id' => $batch->id]);
    }

    // ---------------------------------------------------------------- UC-06

    public function test_uc06_installment_is_recorded_and_receipt_shows_remaining(): void
    {
        $course = $this->course(500);
        $teacher = $this->make('teacher');
        $batch = Batch::create(['name' => 'B', 'course_id' => $course->id, 'teacher_id' => $teacher->id, 'start_date' => '2026-10-01', 'status' => 'active']);
        $student = $this->make('student');
        Enrollment::create(['student_id' => $student->id, 'batch_id' => $batch->id, 'enrollment_date' => '2026-10-01', 'status' => 'active']);

        $this->actingAs($this->admin)->post(route('admin.payments.store'), [
            'student_id' => $student->id, 'batch_id' => $batch->id, 'amount_paid' => 200,
            'payment_date' => now()->toDateString(), 'payment_method' => 'cash',
        ])->assertSessionHasNoErrors();

        $payment = Payment::firstOrFail();
        $this->assertStringStartsWith('REC-', $payment->receipt_number, 'رقم السند يُولَّد تلقائياً');

        $this->actingAs($this->admin)->get(route('admin.payments.receipt', $payment))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Payments/Receipt')
                ->where('remaining', fn ($v) => (float) $v === 300.0)
                ->where('total_paid', fn ($v) => (float) $v === 200.0));

        // الدفعة الثانية تكمل الرسوم تماماً، وأي زيادة بعدها مرفوضة
        $this->actingAs($this->admin)->post(route('admin.payments.store'), [
            'student_id' => $student->id, 'batch_id' => $batch->id, 'amount_paid' => 300,
            'payment_date' => now()->toDateString(), 'payment_method' => 'transfer',
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->admin)->post(route('admin.payments.store'), [
            'student_id' => $student->id, 'batch_id' => $batch->id, 'amount_paid' => 1,
            'payment_date' => now()->toDateString(), 'payment_method' => 'cash',
        ])->assertSessionHasErrors('amount_paid');

        $this->assertSame(2, Payment::count());
    }

    public function test_uc06_payment_can_be_edited_and_deleted(): void
    {
        $course = $this->course(500);
        $batch = Batch::create(['name' => 'B', 'course_id' => $course->id, 'teacher_id' => $this->make('teacher')->id, 'start_date' => '2026-10-01', 'status' => 'active']);
        $student = $this->make('student');
        Enrollment::create(['student_id' => $student->id, 'batch_id' => $batch->id, 'enrollment_date' => '2026-10-01', 'status' => 'active']);
        $payment = Payment::create([
            'student_id' => $student->id, 'batch_id' => $batch->id, 'amount_paid' => 100,
            'payment_date' => '2026-10-02', 'payment_method' => 'cash', 'receipt_number' => 'REC-X-1',
        ]);

        $this->actingAs($this->admin)->put(route('admin.payments.update', $payment), [
            'amount_paid' => 450, 'payment_date' => '2026-10-03', 'payment_method' => 'card',
        ])->assertSessionHasNoErrors();
        $this->assertEquals(450, (float) $payment->fresh()->amount_paid);

        // تجاوز الرسوم عند التعديل مرفوض
        $this->actingAs($this->admin)->put(route('admin.payments.update', $payment), [
            'amount_paid' => 501, 'payment_date' => '2026-10-03', 'payment_method' => 'card',
        ])->assertSessionHasErrors('amount_paid');

        $this->actingAs($this->admin)->delete(route('admin.payments.destroy', $payment));
        $this->assertDatabaseMissing('payments', ['id' => $payment->id]);
    }

    // ---------------------------------------------------------------- UC-08

    public function test_uc08_general_expense_crud_and_voucher(): void
    {
        $this->actingAs($this->admin)->post(route('admin.expenses.store'), [
            'title' => 'إيجار المقر', 'category' => 'rent', 'amount' => 1200, 'expense_date' => now()->toDateString(),
        ])->assertSessionHasNoErrors();

        $expense = Expense::firstOrFail();

        $this->actingAs($this->admin)->put(route('admin.expenses.update', $expense), [
            'title' => 'إيجار المقر - أكتوبر', 'category' => 'rent', 'amount' => 1300, 'expense_date' => now()->toDateString(),
        ])->assertSessionHasNoErrors();
        $this->assertEquals(1300, (float) $expense->fresh()->amount);

        $this->actingAs($this->admin)->get(route('admin.expenses.voucher', $expense))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Admin/Expenses/Voucher'));

        $this->actingAs($this->admin)->get(route('admin.expenses.index', ['category' => 'rent']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Expenses/Index')
                ->where('total', fn ($v) => (float) $v === 1300.0));

        $this->actingAs($this->admin)->delete(route('admin.expenses.destroy', $expense));
        $this->assertDatabaseMissing('expenses', ['id' => $expense->id]);
    }

    public function test_uc08_salary_category_cannot_be_created_manually_and_bad_amounts_fail(): void
    {
        $this->actingAs($this->admin)->post(route('admin.expenses.store'), [
            'title' => 'راتب', 'category' => 'salary', 'amount' => 100, 'expense_date' => now()->toDateString(),
        ])->assertSessionHasErrors('category');

        $this->actingAs($this->admin)->post(route('admin.expenses.store'), [
            'title' => 'x', 'category' => 'other', 'amount' => 0, 'expense_date' => now()->toDateString(),
        ])->assertSessionHasErrors('amount');

        $this->assertSame(0, Expense::count());
    }

    // ---------------------------------------------------------------- UC-09

    public function test_uc09_dashboard_statistics_are_correct(): void
    {
        $course = $this->course(500);
        $teacher = $this->make('teacher');
        $batch = Batch::create(['name' => 'B', 'course_id' => $course->id, 'teacher_id' => $teacher->id, 'start_date' => '2026-10-01', 'status' => 'active']);

        $students = [$this->make('student'), $this->make('student'), $this->make('student')];
        foreach ($students as $s) {
            Enrollment::create(['student_id' => $s->id, 'batch_id' => $batch->id, 'enrollment_date' => '2026-10-01', 'status' => 'active']);
        }
        Enrollment::create(['student_id' => $this->make('student')->id, 'batch_id' => $batch->id, 'enrollment_date' => '2026-10-01', 'status' => 'pending']);

        Payment::create([
            'student_id' => $students[0]->id, 'batch_id' => $batch->id, 'amount_paid' => 200,
            'payment_date' => now()->toDateString(), 'payment_method' => 'cash', 'receipt_number' => 'REC-D-1',
        ]);
        Expense::create(['title' => 'كهرباء', 'category' => 'utilities', 'amount' => 50, 'expense_date' => now()->toDateString()]);

        foreach (['present', 'absent', 'late'] as $i => $status) {
            Attendance::create([
                'batch_id' => $batch->id, 'student_id' => $students[$i]->id, 'teacher_id' => $teacher->id,
                'date' => now()->toDateString(), 'status' => $status,
            ]);
        }

        $this->actingAs($this->admin)->get(route('admin.dashboard'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Dashboard')
                ->where('stats.students', 4)
                ->where('stats.teachers', 1)
                ->where('stats.courses', 1)
                ->where('stats.active_batches', 1)
                ->where('stats.pending_enrollments', 1)
                ->where('finance.revenue_month', fn ($v) => (float) $v === 200.0)
                ->where('finance.expenses_month', fn ($v) => (float) $v === 50.0)
                ->where('finance.profit_month', fn ($v) => (float) $v === 150.0)
                // 3 طلاب نشطين × 500 = 1500 - 200 مدفوع = 1300
                ->where('finance.outstanding', fn ($v) => (float) $v === 1300.0)
                ->where('attendance.records', 3)
                ->where('attendance.absent', 1)
                ->where('attendance.absence_rate', fn ($v) => (float) $v === 33.3));
    }

    public function test_uc09_financial_report_totals_and_monthly_series(): void
    {
        $course = $this->course(500);
        $batch = Batch::create(['name' => 'B', 'course_id' => $course->id, 'teacher_id' => $this->make('teacher')->id, 'start_date' => '2026-10-01', 'status' => 'active']);
        $student = $this->make('student');
        Enrollment::create(['student_id' => $student->id, 'batch_id' => $batch->id, 'enrollment_date' => '2026-10-01', 'status' => 'active']);

        Payment::create([
            'student_id' => $student->id, 'batch_id' => $batch->id, 'amount_paid' => 400,
            'payment_date' => now()->toDateString(), 'payment_method' => 'cash', 'receipt_number' => 'REC-R-1',
        ]);
        Expense::create(['title' => 'تسويق', 'category' => 'marketing', 'amount' => 100, 'expense_date' => now()->toDateString()]);

        $month = now()->format('Y-m');

        $this->actingAs($this->admin)->get(route('admin.financial.report'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Admin/Reports/Financial')
                ->where('total_revenue', fn ($v) => (float) $v === 400.0)
                ->where('total_expenses', fn ($v) => (float) $v === 100.0)
                ->where('net_profit', fn ($v) => (float) $v === 300.0)
                ->where('monthly_revenue.0.month', $month)
                ->where('monthly_revenue.0.total', fn ($v) => (float) $v === 400.0)
                ->where('monthly_expenses.0.month', $month)
                ->has('expenses_by_category', 1)
                ->has('recent_payments', 1)
                ->has('recent_expenses', 1));
    }
}
