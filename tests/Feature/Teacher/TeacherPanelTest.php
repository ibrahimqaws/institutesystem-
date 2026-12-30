<?php

namespace Tests\Feature\Teacher;

use App\Models\Attendance;
use App\Models\Batch;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Material;
use App\Models\StudentNote;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * اختبارات المهمة 4: لوحة المدرس (UC-10..14).
 */
class TeacherPanelTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role): User
    {
        return User::factory()->create(['role' => $role, 'is_active' => true]);
    }

    /** مجموعة لمدرس معيّن مع طالب مسجّل نشط */
    private function batchWithStudent(User $teacher): array
    {
        $course = Course::create(['title' => 'PHP', 'price' => 500, 'duration_hours' => 40]);
        $batch = Batch::create([
            'name' => 'A', 'course_id' => $course->id, 'teacher_id' => $teacher->id,
            'start_date' => '2026-10-01', 'status' => 'active',
            'days' => 'sat,mon', 'start_time' => '16:00', 'end_time' => '18:00',
        ]);
        $student = $this->user('student');
        Enrollment::create(['student_id' => $student->id, 'batch_id' => $batch->id, 'enrollment_date' => now(), 'status' => 'active']);

        return [$batch, $student];
    }

    public function test_only_teacher_can_open_teacher_dashboard(): void
    {
        $this->withoutVite();

        $this->actingAs($this->user('student'))->get(route('teacher.dashboard'))->assertForbidden();
        $this->actingAs($this->user('admin'))->get(route('teacher.dashboard'))->assertForbidden();
        $this->actingAs($this->user('teacher'))->get(route('teacher.dashboard'))->assertOk();
    }

    public function test_dashboard_lists_only_own_batches(): void
    {
        $this->withoutVite();
        $teacher = $this->user('teacher');
        $this->batchWithStudent($teacher);
        $this->batchWithStudent($this->user('teacher'));

        $this->actingAs($teacher)->get(route('teacher.dashboard'))
            ->assertInertia(fn ($page) => $page->component('Teacher/Dashboard')->has('batches', 1));
    }

    public function test_teacher_cannot_touch_another_teachers_batch(): void
    {
        $other = $this->user('teacher');
        [$batch, $student] = $this->batchWithStudent($other);
        $me = $this->user('teacher');

        $this->actingAs($me)->get(route('teacher.attendance.batch', $batch))->assertForbidden();
        $this->actingAs($me)->get(route('teacher.materials.batch', $batch))->assertForbidden();
        $this->actingAs($me)->get(route('teacher.notes.batch', $batch))->assertForbidden();
        $this->actingAs($me)->post(route('teacher.attendance.store'), [
            'batch_id' => $batch->id, 'records' => [$student->id => ['status' => 'present']],
        ])->assertForbidden();
    }

    public function test_attendance_can_be_saved_for_chosen_past_date_but_not_future(): void
    {
        $teacher = $this->user('teacher');
        [$batch, $student] = $this->batchWithStudent($teacher);
        $past = now()->subDays(3)->toDateString();

        $this->actingAs($teacher)->post(route('teacher.attendance.store'), [
            'batch_id' => $batch->id, 'date' => $past,
            'records' => [$student->id => ['status' => 'absent', 'remarks' => 'مرض']],
        ])->assertSessionHas('success');

        $this->assertSame(1, Attendance::where('batch_id', $batch->id)->where('date', $past)->where('status', 'absent')->count());

        // إعادة الحفظ لنفس اليوم تعدّل ولا تكرّر
        $this->actingAs($teacher)->post(route('teacher.attendance.store'), [
            'batch_id' => $batch->id, 'date' => $past,
            'records' => [$student->id => ['status' => 'late']],
        ]);
        $this->assertSame(1, Attendance::where('batch_id', $batch->id)->where('date', $past)->count());

        $this->actingAs($teacher)->post(route('teacher.attendance.store'), [
            'batch_id' => $batch->id, 'date' => now()->addDay()->toDateString(),
            'records' => [$student->id => ['status' => 'present']],
        ])->assertSessionHasErrors('date');
    }

    public function test_grade_can_be_updated_and_deleted_by_owner_only(): void
    {
        $teacher = $this->user('teacher');
        [$batch, $student] = $this->batchWithStudent($teacher);

        $this->actingAs($teacher)->post(route('teacher.grades.store'), [
            'batch_id' => $batch->id, 'student_id' => $student->id,
            'title' => 'اختبار 1', 'score' => 40, 'max_score' => 50,
        ])->assertSessionHas('success');
        $grade = Grade::firstOrFail();

        $this->actingAs($teacher)->put(route('teacher.grades.update', $grade), [
            'title' => 'اختبار 1', 'score' => 45, 'max_score' => 50,
        ])->assertSessionHas('success');
        $this->assertEquals(45, $grade->fresh()->score);

        $this->actingAs($teacher)->put(route('teacher.grades.update', $grade), [
            'title' => 'اختبار 1', 'score' => 60, 'max_score' => 50,
        ])->assertSessionHasErrors('score');

        $this->actingAs($this->user('teacher'))->delete(route('teacher.grades.destroy', $grade))->assertForbidden();
        $this->actingAs($teacher)->delete(route('teacher.grades.destroy', $grade));
        $this->assertDatabaseMissing('grades', ['id' => $grade->id]);
    }

    public function test_material_upload_update_and_delete_removes_file(): void
    {
        Storage::fake('local');
        $teacher = $this->user('teacher');
        [$batch] = $this->batchWithStudent($teacher);

        // مادة علمية بلا ملف مرفوضة
        $this->actingAs($teacher)->post(route('teacher.materials.store'), [
            'batch_id' => $batch->id, 'title' => 'ملخص', 'type' => 'file',
        ])->assertSessionHasErrors('file');

        $this->actingAs($teacher)->post(route('teacher.materials.store'), [
            'batch_id' => $batch->id, 'title' => 'ملخص', 'type' => 'file',
            'file' => UploadedFile::fake()->create('a.pdf', 100, 'application/pdf'),
        ])->assertSessionHas('success');

        $material = Material::firstOrFail();
        Storage::disk('local')->assertExists($material->file_path);

        $this->actingAs($teacher)->post(route('teacher.materials.update', $material), ['title' => 'ملخص معدّل'])
            ->assertSessionHas('success');
        $this->assertSame('ملخص معدّل', $material->fresh()->title);

        $path = $material->file_path;
        $this->actingAs($teacher)->delete(route('teacher.materials.destroy', $material));
        $this->assertDatabaseMissing('materials', ['id' => $material->id]);
        Storage::disk('local')->assertMissing($path);
    }

    public function test_notes_are_listed_edited_and_deleted_by_author_only(): void
    {
        $teacher = $this->user('teacher');
        [$batch, $student] = $this->batchWithStudent($teacher);

        $this->actingAs($teacher)->post(route('teacher.notes.store'), [
            'student_id' => $student->id, 'batch_id' => $batch->id, 'type' => 'behavioral', 'content' => 'منضبط',
        ])->assertSessionHas('success');
        $note = StudentNote::firstOrFail();

        $this->actingAs($teacher)->getJson(route('teacher.notes.batch', $batch))
            ->assertOk()->assertJsonCount(1, 'notes');

        $this->actingAs($this->user('teacher'))->put(route('teacher.notes.update', $note), [
            'type' => 'academic', 'content' => 'x',
        ])->assertForbidden();

        $this->actingAs($teacher)->put(route('teacher.notes.update', $note), ['type' => 'academic', 'content' => 'ممتاز'])
            ->assertSessionHas('success');
        $this->assertSame('ممتاز', $note->fresh()->content);

        $this->actingAs($teacher)->delete(route('teacher.notes.destroy', $note));
        $this->assertDatabaseMissing('student_notes', ['id' => $note->id]);
    }

    public function test_note_requires_student_in_the_batch(): void
    {
        $teacher = $this->user('teacher');
        [$batch] = $this->batchWithStudent($teacher);
        $stranger = $this->user('student');

        $this->actingAs($teacher)->post(route('teacher.notes.store'), [
            'student_id' => $stranger->id, 'batch_id' => $batch->id, 'type' => 'academic', 'content' => 'x',
        ])->assertStatus(422);
    }
}
