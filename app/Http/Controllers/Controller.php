<?php

namespace App\Http\Controllers;

use App\Models\Batch;

abstract class Controller
{
    /**
     * يتأكد أن المجموعة تخص المدرس المسجل دخوله (يمنع الوصول لمجموعات مدرسين آخرين).
     */
    protected function ensureTeacherOwnsBatch(Batch|int $batch): Batch
    {
        $batch = $batch instanceof Batch ? $batch : Batch::findOrFail($batch);

        abort_unless(
            (int) $batch->teacher_id === (int) auth()->id(),
            403,
            'هذه المجموعة ليست من مجموعاتك.'
        );

        return $batch;
    }

    /**
     * يتأكد أن الطالب مسجل (نشط) داخل المجموعة.
     */
    protected function ensureStudentInBatch(Batch $batch, int $studentId): void
    {
        abort_unless(
            $batch->students()->where('users.id', $studentId)->exists(),
            422,
            'هذا الطالب غير مسجل في المجموعة.'
        );
    }
}
