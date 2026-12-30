<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Material extends Model
{
    /** القرص الخاص (غير متاح للعامة): التنزيل يتم فقط عبر مسار محمي */
    public const DISK = 'local';

    /** القرص القديم (public) - يُدعم للقراءة/الحذف فقط للملفات المرفوعة قبل المهمة 5 */
    private const LEGACY_DISK = 'public';

    protected $fillable = ['batch_id', 'teacher_id', 'title', 'description', 'type', 'file_path', 'due_date'];

    protected $casts = ['due_date' => 'datetime'];

    public function batch(): BelongsTo { return $this->belongsTo(Batch::class); }
    public function teacher(): BelongsTo { return $this->belongsTo(User::class, 'teacher_id'); }

    /** اسم القرص الذي يحتوي الملف فعلاً (الخاص أولاً ثم القديم)، أو null إن لم يوجد */
    public function resolveDisk(): ?string
    {
        if (! $this->file_path) {
            return null;
        }

        foreach ([self::DISK, self::LEGACY_DISK] as $disk) {
            if (Storage::disk($disk)->exists($this->file_path)) {
                return $disk;
            }
        }

        return null;
    }

    /** حذف الملف الفعلي من القرص الخاص (ومن القديم إن كان هناك نسخة قديمة) */
    public function deleteStoredFile(): void
    {
        if (! $this->file_path) {
            return;
        }

        Storage::disk(self::DISK)->delete($this->file_path);
        Storage::disk(self::LEGACY_DISK)->delete($this->file_path);
    }
}
