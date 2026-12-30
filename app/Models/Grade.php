<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Grade extends Model
{
    protected $fillable = [
        'batch_id',
        'student_id',
        'title',
        'score',
        'max_score',
    ];

    protected $casts = [
        'score' => 'decimal:2',
        'max_score' => 'decimal:2',
    ];

    protected $appends = ['percentage'];

    public function getPercentageAttribute(): ?float
    {
        $score = $this->score;
        $max = (float) $this->max_score;

        return $max > 0 && $score !== null ? round(((float) $score / $max) * 100, 1) : null;
    }

    public function student(): BelongsTo { return $this->belongsTo(User::class, 'student_id'); }
    public function batch(): BelongsTo { return $this->belongsTo(Batch::class, 'batch_id'); }
}
