<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TherapyGoal extends Model
{
    use HasFactory;

    protected $fillable = [
        'child_id',
        'clinician_id',
        'goal_domain',
        'goal_description',
        'baseline_level',
        'target_level',
        'target_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'target_date' => 'date',
        ];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'child_id');
    }

    public function clinician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'clinician_id');
    }

    public function milestones(): HasMany
    {
        return $this->hasMany(Milestone::class, 'goal_id');
    }

    /**
     * Compute an objective progress percentage for this therapy goal:
     * 1. Completed / achieved goals return 100%.
     * 2. Goals with milestones derive progress directly from achieved milestones.
     * 3. Legacy numeric baseline/target pairs compute baseline / target ratio.
     * 4. Descriptive objective measures (e.g. "1 to 2 turns" -> "4+ turns")
     *    derive a ratio from leading counts when present, or status fallback.
     */
    public function progressPercentage(): int
    {
        $status = strtolower((string) ($this->status ?? 'active'));

        if (in_array($status, ['completed', 'achieved'], true)) {
            return 100;
        }

        $milestones = $this->relationLoaded('milestones')
            ? $this->milestones
            : $this->milestones()->get();

        if ($milestones->isNotEmpty()) {
            $achievedCount = $milestones->where('achieved_flag', true)->count();

            return (int) min(100, round(($achievedCount / $milestones->count()) * 100));
        }

        $baseline = trim((string) $this->baseline_level);
        $target = trim((string) $this->target_level);

        if (is_numeric($baseline) && is_numeric($target) && (float) $target > 0) {
            return (int) min(100, max(0, round(((float) $baseline / (float) $target) * 100)));
        }

        if (
            preg_match('/(\d+(?:\.\d+)?)/', $baseline, $baseMatch)
            && preg_match('/(\d+(?:\.\d+)?)/', $target, $targetMatch)
            && (float) $targetMatch[1] > 0
            && (float) $baseMatch[1] <= (float) $targetMatch[1]
        ) {
            return (int) min(100, max(0, round(((float) $baseMatch[1] / (float) $targetMatch[1]) * 100)));
        }

        return match ($status) {
            'on_track' => 75,
            'in_progress' => 45,
            default => 25,
        };
    }
}