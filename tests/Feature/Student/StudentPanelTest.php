<?php

namespace Tests\Feature\Student;

use App\Models\Attendance;
use App\Models\Batch;
use App\Models\Classroom;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Material;
use App\Models\Payment;
use App\Models\StudentNote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * اختبارات المهمة 5: لوحة الطالب (UC-15..20).
 */
class StudentPanelTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role = 'student'): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => true]);
    }

    private function batch(array $overrides = [], float $price = 500): Batch
    {
        $course = Course::create(['title' => 'PHP', 'price' => $price, 'duration_hours' => 40]);
        $teacher = $this->user('teacher');

        return Batch::create(array_merge([
            'name' => 'A', 'course_id' => $course->id, 'teacher_id' => $teacher->id,
            'start_date' => now()->subDays(3)->toDateString(), 'status' => 'active',
            'days' => 'sat,mon', 'start_time' => '16:00', 'end_time' => '18:00',
        ], $overrides));
    }

    /** مقارنة رقمية متسامحة مع int/float (Inertia where تستخدم assertSame) */
    private function num(float $expected): \Closure
    {
        return fn ($actual) => abs((float) $actual - $expected) < 0.001;
    }

    private function enroll(User $student, Batch $batch, string $status = 'active'): Enrollment
    {
        return Enrollment::create([
            'student_id' => $student->id, 'batch_id' => $batch->id,
            'enrollment_date' => now()->toDateString(), 'status' => $status,
        ]);
    }

    public function test_only_student_can_open_student_pages(): void
    {
        $this->withoutVite();

        foreach (['teacher', 'admin'] as $role) {
            $this->actingAs($this->user($role))->get(route('student.dashboard'))->assertForbidden();
            $this->actingAs($this->user($role))->get(route('student.courses.available'))->assertForbidden();
        }

        $this->actingAs($this->user())->get(route('student.dashboard'))->assertOk();
    }

    public function test_guest_is_redirected_from_student_pages_and_downloads(): void
    {
        $material = Material::create([
            'batch_id' => $this->batch()->id, 'teacher_id' => $this->user('teacher')->id,
            'title' => 'x', 'type' => 'file', 'file_path' => 'materials/x.pdf',
        ]);

        $this->get(route('student.dashboard'))->assertRedirect(route('login'));
        $this->get(route('student.materials.download', $material))->assertRedirect(route('login'));
    }

    public function test_available_courses_lists_open_batches_with_my_status(): void
    {
        $this->withoutVite();
        $student = $this->user();
        $open = $this->batch(['name' => 'Open']);
        $this->batch(['name' => 'Cancelled', 'status' => 'cancelled']);
        $this->batch(['name' => 'Ended', 'end_date' => now()->subDay()->toDateString()]);
        $this->enroll($student, $open, 'pending');

        $this->actingAs($student)->get(route('student.courses.available'))
            ->assertInertia(fn ($page) => $page
                ->component('Student/Courses/Register')
                ->has('batches', 1)
                ->where('batches.0.name', 'Open')
                ->where('batches.0.my_status', 'pending'));
    }

    public function test_registration_creates_pending_enrollment_and_blocks_duplicates(): void
    {
        $student = $this->user();
        $batch = $this->batch();

        $this->actingAs($student)->post(route('student.courses.register'), ['batch_id' => $batch->id])
            ->assertSessionHas('success');
        $this->assertDatabaseHas('enrollments', ['student_id' => $student->id, 'batch_id' => $batch->id, 'status' => 'pending']);

        // الطلب المكرر مرفوض برسالة، بدون أي خطأ ولا سجل ثانٍ
        $this->actingAs($student)->post(route('student.courses.register'), ['batch_id' => $batch->id])
            ->assertSessionHas('error');
        $this->assertSame(1, Enrollment::where('student_id', $student->id)->count());
    }

    public function test_active_student_cannot_register_again_but_dropped_can_reapply(): void
    {
        $student = $this->user();
        $batch = $this->batch();
        $enrollment = $this->enroll($student, $batch, 'active');

        $this->actingAs($student)->post(route('student.courses.register'), ['batch_id' => $batch->id])
            ->assertSessionHas('error');
        $this->assertSame('active', $enrollment->fresh()->status);

        $enrollment->update(['status' => 'dropped']);
        $this->actingAs($student)->post(route('student.courses.register'), ['batch_id' => $batch->id])
            ->assertSessionHas('success');
        $this->assertSame('pending', $enrollment->fresh()->status);
        $this->assertSame(1, Enrollment::where('student_id', $student->id)->count());
    }

    public function test_registration_rejects_closed_and_full_batches(): void
    {
        $student = $this->user();

        $cancelled = $this->batch(['status' => 'cancelled']);
        $this->actingAs($student)->post(route('student.courses.register'), ['batch_id' => $cancelled->id])
            ->assertSessionHas('error');

        $room = Classroom::create(['name' => 'R1', 'capacity' => 1, 'type' => 'hall']);
        $full = $this->batch(['classroom_id' => $room->id]);
        $this->enroll($this->user(), $full, 'active');
        $this->actingAs($student)->post(route('student.courses.register'), ['batch_id' => $full->id])
            ->assertSessionHas('error');

        $this->assertDatabaseMissing('enrollments', ['student_id' => $student->id]);
    }

    public function test_registration_requires_valid_batch(): void
    {
        $this->actingAs($this->user())->post(route('student.courses.register'), ['batch_id' => 9999])
            ->assertSessionHasErrors('batch_id');
        $this->actingAs($this->user('teacher'))->post(route('student.courses.register'), ['batch_id' => 1])
            ->assertForbidden();
    }

    public function test_dashboard_shows_only_own_data(): void
    {
        $this->withoutVite();
        $me = $this->user();
        $other = $this->user();
        $batch = $this->batch();
        $teacher = User::find($batch->teacher_id);
        $this->enroll($me, $batch);
        $this->enroll($other, $batch);

        foreach ([$me, $other] as $s) {
            Attendance::create(['batch_id' => $batch->id, 'student_id' => $s->id, 'teacher_id' => $teacher->id, 'date' => now()->toDateString(), 'status' => 'present']);
            Grade::create(['batch_id' => $batch->id, 'student_id' => $s->id, 'title' => 'Quiz', 'score' => 8, 'max_score' => 10]);
            StudentNote::create(['batch_id' => $batch->id, 'student_id' => $s->id, 'teacher_id' => $teacher->id, 'type' => 'academic', 'content' => 'جيد']);
            Payment::create(['student_id' => $s->id, 'batch_id' => $batch->id, 'amount_paid' => 100, 'payment_date' => now()->toDateString(), 'payment_method' => 'cash', 'receipt_number' => 'R-' . $s->id]);
        }

        $this->actingAs($me)->get(route('student.dashboard'))
            ->assertInertia(fn ($page) => $page
                ->component('Student/Dashboard')
                ->has('enrollments', 1)
                ->has('schedule', 1)
                ->has('attendance', 1)
                ->has('grades', 1)
                ->where('grades.0.percentage', $this->num(80))
                ->has('notes', 1)
                ->has('finance.payments', 1)
                ->where('finance.payments.0.receipt_number', 'R-' . $me->id));
    }

    public function test_attendance_summary_counts_late_as_attended(): void
    {
        $this->withoutVite();
        $student = $this->user();
        $batch = $this->batch();
        $this->enroll($student, $batch);

        foreach (['present', 'late', 'absent', 'present'] as $i => $status) {
            Attendance::create([
                'batch_id' => $batch->id, 'student_id' => $student->id, 'teacher_id' => $batch->teacher_id,
                'date' => now()->subDays($i)->toDateString(), 'status' => $status,
            ]);
        }

        $this->actingAs($student)->get(route('student.dashboard'))
            ->assertInertia(fn ($page) => $page
                ->where('attendanceSummary.total', 4)
                ->where('attendanceSummary.absent', 1)
                ->where('attendanceSummary.rate', $this->num(75))
                ->where('stats.attendance_rate', $this->num(75)));
    }

    public function test_schedule_includes_only_active_enrollments_in_active_batches(): void
    {
        $this->withoutVite();
        $student = $this->user();
        $this->enroll($student, $this->batch(['name' => 'Active']), 'active');
        $this->enroll($student, $this->batch(['name' => 'Pending']), 'pending');
        $this->enroll($student, $this->batch(['name' => 'Dropped']), 'dropped');
        $this->enroll($student, $this->batch(['name' => 'Done', 'status' => 'completed']), 'active');

        $this->actingAs($student)->get(route('student.dashboard'))
            ->assertInertia(fn ($page) => $page
                ->has('enrollments', 4)
                ->has('schedule', 1)
                ->where('schedule.0.name', 'Active')
                ->where('stats.pending_requests', 1));
    }

    public function test_finance_uses_enrollment_remaining(): void
    {
        $this->withoutVite();
        $student = $this->user();
        $batch = $this->batch([], 500);
        $this->enroll($student, $batch);
        Payment::create(['student_id' => $student->id, 'batch_id' => $batch->id, 'amount_paid' => 200, 'payment_date' => now()->toDateString(), 'payment_method' => 'cash', 'receipt_number' => 'R-1']);
        Payment::create(['student_id' => $student->id, 'batch_id' => $batch->id, 'amount_paid' => 100, 'payment_date' => now()->toDateString(), 'payment_method' => 'transfer', 'receipt_number' => 'R-2']);

        $this->actingAs($student)->get(route('student.dashboard'))
            ->assertInertia(fn ($page) => $page
                ->where('finance.totals.fee', $this->num(500))
                ->where('finance.totals.paid', $this->num(300))
                ->where('finance.totals.remaining', $this->num(200))
                ->where('finance.courses.0.remaining', $this->num(200))
                ->where('stats.remaining', $this->num(200))
                ->has('finance.payments', 2));
    }

    public function test_materials_only_for_my_batches_with_protected_download_url(): void
    {
        $this->withoutVite();
        $student = $this->user();
        $mine = $this->batch(['name' => 'Mine']);
        $theirs = $this->batch(['name' => 'Theirs']);
        $this->enroll($student, $mine);

        $a = Material::create(['batch_id' => $mine->id, 'teacher_id' => $mine->teacher_id, 'title' => 'A', 'type' => 'file', 'file_path' => 'materials/a.pdf']);
        Material::create(['batch_id' => $theirs->id, 'teacher_id' => $theirs->teacher_id, 'title' => 'B', 'type' => 'file', 'file_path' => 'materials/b.pdf']);

        $this->actingAs($student)->get(route('student.dashboard'))
            ->assertInertia(fn ($page) => $page
                ->has('materials', 1)
                ->where('materials.0.title', 'A')
                ->where('materials.0.download_url', route('student.materials.download', $a)));
    }

    public function test_enrolled_student_can_download_but_others_cannot(): void
    {
        Storage::fake('local');
        $batch = $this->batch();
        $enrolled = $this->user();
        $this->enroll($enrolled, $batch);

        $path = UploadedFile::fake()->create('lecture.pdf', 50, 'application/pdf')->store('materials', 'local');
        $material = Material::create(['batch_id' => $batch->id, 'teacher_id' => $batch->teacher_id, 'title' => 'محاضرة 1', 'type' => 'file', 'file_path' => $path]);

        $this->actingAs($enrolled)->get(route('student.materials.download', $material))->assertOk();

        // طالب غير مسجّل، أو بتسجيل معلّق/منسحب، أو مدرس/مدير: ممنوع
        $this->actingAs($this->user())->get(route('student.materials.download', $material))->assertForbidden();

        $pending = $this->user();
        $this->enroll($pending, $batch, 'pending');
        $this->actingAs($pending)->get(route('student.materials.download', $material))->assertForbidden();

        $dropped = $this->user();
        $this->enroll($dropped, $batch, 'dropped');
        $this->actingAs($dropped)->get(route('student.materials.download', $material))->assertForbidden();

        $this->actingAs($this->user('teacher'))->get(route('student.materials.download', $material))->assertForbidden();
        $this->actingAs($this->user('admin'))->get(route('student.materials.download', $material))->assertForbidden();
    }

    public function test_download_returns_404_when_file_missing_or_assignment_has_no_file(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $batch = $this->batch();
        $student = $this->user();
        $this->enroll($student, $batch);

        $missing = Material::create(['batch_id' => $batch->id, 'teacher_id' => $batch->teacher_id, 'title' => 'م', 'type' => 'file', 'file_path' => 'materials/gone.pdf']);
        $noFile = Material::create(['batch_id' => $batch->id, 'teacher_id' => $batch->teacher_id, 'title' => 'واجب', 'type' => 'assignment']);

        $this->actingAs($student)->get(route('student.materials.download', $missing))->assertNotFound();
        $this->actingAs($student)->get(route('student.materials.download', $noFile))->assertNotFound();
    }

    public function test_new_uploads_are_stored_on_private_disk_not_public(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $batch = $this->batch();
        $teacher = User::find($batch->teacher_id);

        $this->actingAs($teacher)->post(route('teacher.materials.store'), [
            'batch_id' => $batch->id, 'title' => 'ملخص', 'type' => 'file',
            'file' => UploadedFile::fake()->create('a.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('success');

        $path = Material::firstOrFail()->file_path;
        Storage::disk('local')->assertExists($path);
        Storage::disk('public')->assertMissing($path);
    }
}
