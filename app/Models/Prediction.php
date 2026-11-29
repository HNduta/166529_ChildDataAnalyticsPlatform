<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Prediction extends Model
{
    use HasFactory;

    protected $fillable = [
        'child_id',
        'observation_id',
        'model_used',
        'predicted_outcome',
        'confidence_score',
        'date_generated',
        'validated_by_clinician',
        'clinician_feedback',
    ];

    protected function casts(): array
    {
        return [
            'confidence_score' => 'decimal:4',
            'date_generated' => 'datetime',
            'validated_by_clinician' => 'boolean',
        ];
    }

    public function child(): BelongsTo
    {
        return $this->belongsTo(Child::class, 'child_id');
    }

    public function observation(): BelongsTo
    {
        return $this->belongsTo(BehaviouralRecord::class, 'observation_id');
    }

    public function recommendations(): HasMany
    {
        return $this->hasMany(Recommendation::class, 'prediction_id');
    }

    /**
     * Return a caregiver-friendly label for the predicted outcome class.
     * Class 0 = On-Track (Improving / Slow Progress)
     * Class 1 = May Need Additional Support (At-Risk: Regression / Plateau)
     */
    public function caregiverIndicatorLabel(): string
    {
        return match ((string) $this->predicted_outcome) {
            '0' => 'On-Track',
            '1' => 'May Need Additional Support',
            default => 'Pending Assessment',
        };
    }

    /**
     * Return a plain-language caregiver explanation of the indicator.
     */
    public function caregiverIndicatorDescription(): string
    {
        return match ((string) $this->predicted_outcome) {
            '0' => 'Recorded observations and specialist assessment inputs align with steady or gradual developmental progress. This exploratory indicator does not mean a child has no developmental difficulties, and a qualified clinician should always interpret the results.',
            '1' => 'Recorded observations and specialist assessment inputs suggest areas where progress may have plateaued or where extra structured support could be helpful. This exploratory indicator is not a medical diagnosis and should be discussed with a qualified clinician.',
            default => 'An exploratory developmental indicator will appear automatically once complete assessment information is available.',
        };
    }

    /**
     * Return a clinical decision-support summary description for clinicians,
     * keeping essential clinical guidance without developer/ML jargon.
     */
    public function clinicalProgressSummaryDescription(): string
    {
        return match ((string) $this->predicted_outcome) {
            '0' => 'Caregiver behavioural observations and standardized ADOS-2, cognitive, and adaptive composite scores indicate steady developmental progress across active intervention domains. Requires verification and sign-off by a qualified clinician.',
            '1' => 'Caregiver behavioural observations and standardized ADOS-2, cognitive, and adaptive composite scores indicate potential plateauing or a need for targeted clinical and home intervention adjustments. Requires verification and sign-off by a qualified clinician.',
            default => 'A clinical progress summary will be available once all standardized specialist assessment domains are recorded.',
        };
    }

    /**
     * Generate and store exactly 2 non-repetitive, plain-English support
     * recommendations targeting the child's top 2 priority concern areas.
     *
     * Older un-implemented recommendations from previous predictions are
     * archived so the caregiver screen stays focused on 2 priorities at a time.
     */
    public function syncSupportRecommendations(array $inputs = []): void
    {
        if ($this->recommendations()->exists()) {
            return;
        }

        // Archive older active recommendations from previous predictions so cards never pile up
        Recommendation::query()
            ->where('child_id', $this->child_id)
            ->where('prediction_id', '!=', $this->id)
            ->whereIn('status', ['active', 'urgent', 'new'])
            ->update(['status' => 'archived']);

        $rawDomain = strtolower(trim((string) ($inputs['domain'] ?? $inputs['primary_domain'] ?? '')));
        $mappedDomain = match (true) {
            str_contains($rawDomain, 'comm') || str_contains($rawDomain, 'speech') || str_contains($rawDomain, 'lang') => 'Communication',
            str_contains($rawDomain, 'social') => 'Social Interaction',
            str_contains($rawDomain, 'adapt') || str_contains($rawDomain, 'indep') || str_contains($rawDomain, 'daily') || str_contains($rawDomain, 'self') => 'Everyday Independence',
            str_contains($rawDomain, 'behav') || str_contains($rawDomain, 'sens') || str_contains($rawDomain, 'reg') => 'Calm Routines & Transitions',
            str_contains($rawDomain, 'cogn') || str_contains($rawDomain, 'motor') || str_contains($rawDomain, 'engag') => 'Engagement and Participation',
            default => '',
        };

        $isAdditionalSupportNeeded = (string) $this->predicted_outcome === '1';

        // Rank concern areas using the child's actual behavioural observations (1–5 scale)
        // Lower ability scores (Comm/Social/Engagement) or higher Repetitive Behaviour = higher priority concern
        $priorityAreas = [];
        $childRecords = BehaviouralRecord::query()->where('child_id', $this->child_id);

        if ((clone $childRecords)->exists()) {
            $avgComm = (float) (clone $childRecords)->avg('communication_score');
            $avgSocial = (float) (clone $childRecords)->avg('social_interaction_score');
            $avgEngage = (float) (clone $childRecords)->avg('engagement_level');
            $avgRep = (float) (clone $childRecords)->avg('repetitive_behaviour_score');

            $concernScores = [
                'Communication' => 6.0 - min(5.0, max(1.0, $avgComm)),
                'Social Interaction' => 6.0 - min(5.0, max(1.0, $avgSocial)),
                'Engagement and Participation' => 6.0 - min(5.0, max(1.0, $avgEngage)),
                'Calm Routines & Transitions' => min(5.0, max(1.0, $avgRep)),
            ];

            // Give the specialist's selected assessment domain a gentle priority boost
            if ($mappedDomain !== '') {
                $concernScores[$mappedDomain] = ($concernScores[$mappedDomain] ?? 3.0) + 0.75;
            }

            arsort($concernScores);
            $priorityAreas = array_slice(array_keys($concernScores), 0, 2);
        } else {
            $firstArea = $mappedDomain !== '' ? $mappedDomain : 'Communication';
            $secondArea = $isAdditionalSupportNeeded
                ? ($firstArea === 'Calm Routines & Transitions' ? 'Communication' : 'Calm Routines & Transitions')
                : ($firstArea === 'Social Interaction' ? 'Communication' : 'Social Interaction');
            $priorityAreas = [$firstArea, $secondArea];
        }

        $templates = [
            'Communication' => $isAdditionalSupportNeeded
                ? 'Practice short, 10-minute communication moments at home using two clear picture or toy choices, and celebrate every point, sound, or word.'
                : 'Keep up your daily communication routines while giving your child 5 extra seconds to point, gesture, or try the first word on their own.',
            'Social Interaction' => $isAdditionalSupportNeeded
                ? 'Spend 5 to 10 calm minutes joining your child\'s favourite toy side by side, gently inviting one simple back and forth turn at a time.'
                : 'Play relaxed back and forth turn taking games (like rolling a ball, stacking blocks, or sharing a picture book) to build on your child\'s steady engagement.',
            'Engagement and Participation' => $isAdditionalSupportNeeded
                ? 'Keep learning tasks short (5 to 10 minutes) in a quiet space using your child\'s favourite toys, and finish while the activity still feels fun.'
                : 'Use your child\'s favourite interests (such as balls, animals, or music) to stretch everyday table or play activities by a few comfortable minutes.',
            'Calm Routines & Transitions' => $isAdditionalSupportNeeded
                ? 'Give a gentle 5 minute and 2 minute heads up (or a simple first, then picture card) before switching activities, with a quiet comfort break when needed.'
                : 'Keep daily transitions smooth by using the same short tidy up cue or calm song before moving from playtime to meals or bedtime.',
            'Everyday Independence' => $isAdditionalSupportNeeded
                ? 'Break one daily routine (like washing hands or putting on shoes) into 2 to 3 easy steps and help your child finish just the final step on their own.'
                : 'Encourage growing independence by letting your child take the lead on one familiar daily step: like drying hands or putting toys in a basket.',
        ];

        foreach (array_slice(array_values(array_unique($priorityAreas)), 0, 2) as $area) {
            $this->recommendations()->create([
                'child_id' => $this->child_id,
                'recommendation_text' => $templates[$area] ?? $templates['Communication'],
                'category' => $area,
                'date_generated' => ($this->date_generated ?? now())->toDateString(),
                'status' => 'active',
            ]);
        }
    }
}