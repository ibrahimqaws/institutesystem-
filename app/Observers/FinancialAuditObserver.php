<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

/**
 * يسجّل كل إنشاء وتعديل وحذف للنماذج المالية في جدول audit_logs.
 * القيم الزمنية (created_at, updated_at) لا تُسجَّل لتقليل الضجيج.
 */
class FinancialAuditObserver
{
    private const IGNORED = ['created_at', 'updated_at'];

    public function created(Model $model): void
    {
        $this->write($model, 'created', $this->visible($model->getAttributes()));
    }

    public function updated(Model $model): void
    {
        $changes = [];
        foreach ($model->getChanges() as $key => $new) {
            if (in_array($key, self::IGNORED, true)) {
                continue;
            }
            $changes[$key] = ['old' => $model->getOriginal($key), 'new' => $new];
        }

        if ($changes) {
            $this->write($model, 'updated', $changes);
        }
    }

    public function deleted(Model $model): void
    {
        $this->write($model, 'deleted', $this->visible($model->getAttributes()));
    }

    private function visible(array $attributes): array
    {
        return array_diff_key($attributes, array_flip(self::IGNORED));
    }

    private function write(Model $model, string $action, array $changes): void
    {
        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'auditable_type' => class_basename($model),
            'auditable_id' => $model->getKey(),
            'changes' => $changes,
            'created_at' => now(),
        ]);
    }
}
