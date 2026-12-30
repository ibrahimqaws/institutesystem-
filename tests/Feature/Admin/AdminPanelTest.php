<?php

namespace Tests\Feature\Admin;

use App\Models\Batch;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\Payroll;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * اختبارات المهمة 3: صلاحيات المدير وقواعد العمل (UC-01..09).
 */
class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, array $extra = []): User
    {
        return User::factory()->create(array_merge(['role' => $role, 'is_active' => true], $extra));
    }

    private function batch(array $extra = []): Batch
    {
        $course = Course::create(['title' => 'PHP', 'price' => 500, 'duration_hours' => 40]);
        $teacher = $this->user('teacher');

        return Batch::create(array_merge([
            'name' => 'A', 'course_id' => $course->id, 'teacher_id' => $teacher->id,
            'start_date' => '2026-10-01', 'status' => 'active',
        ], $extra));
    }

    public function test_only_admin_can_open_admin_pages(): void
    {
        $this->withoutVite();

        $this->actingAs($this->user('student'))->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($this->user('teacher'))->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($this->user('admin'))->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($this->user('admin'))->get(route('admin.payrolls.index'))->assertOk();
    }

    public function test_admin_cannot_delete_or_deactivate_self_or_last_admin(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->delete(route('admin.users.destroy', $admin))->assertSessionHas('error');
        $this->actingAs($admin)->patch(route('admin.users.toggle', $admin))->assertSessionHas('error');

        $this->assertDatabaseHas('users', ['id' => $admin->id, 'is_active' => true]);
    }

    public function test_toggle_deactivates_student_and_student_with_payments_cannot_be_deleted(): void
    {
        $admin = $this->user('admin');
        $student = $this->user('student');
        $batch = $this->batch();
        Enrollment::create(['student_id' => $student->id, 'batch_id' => $batch->id, 'enrollment_date' => now(), 'status' => 'active']);

        $this->actingAs($admin)->patch(route('admin.users.toggle', $student))->assertSessionHas('success');
        $this->assertFalse($student->fresh()->is_active);

        $this->actingAs($admin)->delete(route('admin.users.destroy', $student))->assertSessionHas('error');
        $this->assertDatabaseHas('users', ['id' => $student->id]);
    }

    public function test_batch_schedule_conflict_for_same_teacher_is_rejected(): void
    {
        $admin = $this->user('admin');
        $first = $this->batch(['days' => 'sat,mon', 'start_time' => '16:00', 'end_time' => '18:00']);

        $payload = [
            'name' => 'B', 'course_id' => $first->course_id, 'teacher_id' => $first->teacher_id,
            'days' => ['mon'], 'start_time' => '17:00', 'end_time' => '19:00',
            'start_date' => '2026-10-05', 'end_date' => null,
        ];

        $this->actingAs($admin)->post(route('admin.batches.store'), $payload)->assertSessionHasErrors('schedule');
        $this->assertSame(1, Batch::count());

        // وقت لا يتداخل → يُقبل
        $this->actingAs($admin)->post(route('admin.batches.store'), array_merge($payload, ['start_time' => '18:00', 'end_time' => '20:00']))
            ->assertSessionHasNoErrors();
        $this->assertSame(2, Batch::count());
    }

    public function test_payment_cannot_exceed_remaining_and_requires_active_enrollment(): void
    {
        $admin = $this->user('admin');
        $student = $this->user('student');
        $batch = $this->batch();

        $payload = ['student_id' => $student->id, 'batch_id' => $batch->id, 'amount_paid' => 200, 'payment_date' => '2026-10-14', 'payment_method' => 'cash'];

        // بدون تسجيل نشط
        $this->actingAs($admin)->post(route('admin.payments.store'), $payload)->assertSessionHasErrors('batch_id');

        Enrollment::create(['student_id' => $student->id, 'batch_id' => $batch->id, 'enrollment_date' => now(), 'status' => 'active']);

        $this->actingAs($admin)->post(route('admin.payments.store'), $payload)->assertSessionHasNoErrors();
        $payment = Payment::first();
        $this->assertStringStartsWith('REC-', $payment->receipt_number);

        // المتبقي 300 فقط
        $this->actingAs($admin)->post(route('admin.payments.store'), array_merge($payload, ['amount_paid' => 301]))
            ->assertSessionHasErrors('amount_paid');

        $this->assertSame(300.0, Enrollment::first()->remaining());
    }

    public function test_payroll_generation_and_single_payment_creates_one_expense(): void
    {
        $admin = $this->user('admin');
        $teacher = $this->user('teacher', ['salary' => 1000]);

        $this->actingAs($admin)->post(route('admin.payrolls.generate'), ['month' => '2026-10'])->assertSessionHas('success');
        $payroll = Payroll::where('user_id', $teacher->id)->firstOrFail();
        $this->assertSame('pending', $payroll->status);

        // تحديث المكافأة والخصم
        $this->actingAs($admin)->put(route('admin.payrolls.update', $payroll), ['base_amount' => 1000, 'bonus' => 100, 'deductions' => 50])
            ->assertSessionHasNoErrors();
        $this->assertEquals(1050, $payroll->fresh()->net_amount);

        $this->actingAs($admin)->post(route('admin.payrolls.pay', $payroll))->assertSessionHas('success');
        $this->actingAs($admin)->post(route('admin.payrolls.pay', $payroll))->assertSessionHas('error');

        $this->assertSame(1, Expense::where('category', 'salary')->count());
        $this->assertEquals(1050, Expense::first()->amount);
        $this->assertSame('paid', $payroll->fresh()->status);

        // لا يمكن حذف مصروف الراتب من صفحة المصاريف
        $this->actingAs($admin)->delete(route('admin.expenses.destroy', Expense::first()))->assertSessionHas('error');
        $this->assertSame(1, Expense::count());
    }

    public function test_course_and_classroom_with_batches_cannot_be_deleted(): void
    {
        $admin = $this->user('admin');
        $room = Classroom::create(['name' => 'R1', 'capacity' => 10, 'type' => 'lab']);
        $batch = $this->batch(['classroom_id' => $room->id]);

        $this->actingAs($admin)->delete(route('admin.courses.destroy', $batch->course_id))->assertSessionHas('error');
        $this->actingAs($admin)->delete(route('admin.classrooms.destroy', $room))->assertSessionHas('error');

        $this->assertDatabaseHas('courses', ['id' => $batch->course_id]);
        $this->assertDatabaseHas('classrooms', ['id' => $room->id]);
    }

    public function test_enrollment_approval_respects_classroom_capacity(): void
    {
        $admin = $this->user('admin');
        $room = Classroom::create(['name' => 'Small', 'capacity' => 1, 'type' => 'lab']);
        $batch = $this->batch(['classroom_id' => $room->id]);

        $s1 = $this->user('student');
        $s2 = $this->user('student');
        Enrollment::create(['student_id' => $s1->id, 'batch_id' => $batch->id, 'enrollment_date' => now(), 'status' => 'active']);
        $pending = Enrollment::create(['student_id' => $s2->id, 'batch_id' => $batch->id, 'enrollment_date' => now(), 'status' => 'pending']);

        $this->actingAs($admin)->put(route('admin.enrollments.update', $pending), ['status' => 'active'])->assertSessionHas('error');
        $this->assertSame('pending', $pending->fresh()->status);
    }
}
