<?php

namespace App\Http\Controllers;

use App\Models\BehaviouralRecord;
use App\Models\Prediction;
use App\Services\ChildPredictionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

class PredictionController extends Controller
{
    public function generate(
        Request $request,
        BehaviouralRecord $behaviouralRecord,
        ChildPredictionService $predictionService
    ): JsonResponse|RedirectResponse {
        abort_unless(
            $request->user()
                && $request->user()->role === 'clinician',
            403
        );

        $assigned = $behaviouralRecord->child()
            ->whereHas('clinicians', function ($query) use ($request) {
                $query->where('users.id', $request->user()->id);
            })
            ->exists();

        abort_unless($assigned, 403);

        $input = $behaviouralRecord->ml_assessment_inputs;

        if (!is_array($input)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Complete and save all 14 assessment inputs first.',
                ], 422);
            }

            return redirect()
                ->route('clinician.assessments.edit', $behaviouralRecord)
                ->withErrors(['assessment' => 'Complete and save all 14 assessment inputs first.']);
        }

        $requiredFields = [
            'avg_success_first_2',
            'age_years',
            'ados2_social_affect',
            'ados2_rrb',
            'cognitive_verbal_percentile',
            'cognitive_nonverbal_percentile',
            'cognitive_gca_percentile',
            'adaptive_composite_percentile',
            'num_current_services',
            'domain',
            'gender',
            'support_level',
            'primary_domain',
            'ados2_comparison_score',
        ];

        $missingFields = array_diff(
            $requiredFields,
            array_keys($input)
        );

        if (!empty($missingFields)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Complete all required assessment inputs first.',
                    'missing_fields' => array_values($missingFields),
                ], 422);
            }

            return redirect()
                ->route('clinician.assessments.edit', $behaviouralRecord)
                ->withErrors(['assessment' => 'Complete all required assessment inputs first.']);
        }

        try {
            $result = $predictionService->predict($input);
        } catch (ValidationException $exception) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'The assessment inputs are invalid.',
                    'errors' => $exception->errors(),
                ], 422);
            }

            return redirect()
                ->route('clinician.assessments.edit', $behaviouralRecord)
                ->withErrors($exception->errors());
        } catch (Throwable $exception) {
            Log::warning(
                'Prediction request failed.',
                [
                    'observation_id' => $behaviouralRecord->id,
                    'exception' => $exception::class,
                ]
            );

            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'The prediction service is unavailable or returned an invalid response.',
                ], 503);
            }

            return redirect()
                ->back(fallback: route('clinician.children.show', $behaviouralRecord->child_id))
                ->withErrors(['prediction' => 'The prediction service is unavailable or returned an invalid response.']);
        }

        if (
            !is_array($result)
            || !isset($result['predicted_class'])
            || !in_array($result['predicted_class'], [0, 1], true)
            || !isset($result['class_scores'])
            || !is_array($result['class_scores'])
            || !array_key_exists(
                (string) $result['predicted_class'],
                $result['class_scores']
            )
            || !isset($result['disclaimer'])
            || !is_string($result['disclaimer'])
        ) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'The prediction service returned an invalid response.',
                ], 502);
            }

            return redirect()
                ->back(fallback: route('clinician.children.show', $behaviouralRecord->child_id))
                ->withErrors(['prediction' => 'The prediction service returned an invalid response.']);
        }

        $predictedKey = (string) $result['predicted_class'];
        $confidenceScore = isset($result['class_scores'][$predictedKey])
            ? round((float) $result['class_scores'][$predictedKey], 4)
            : null;

        $prediction = $behaviouralRecord->predictions()->create([
            'child_id' => $behaviouralRecord->child_id,
            'model_used' => 'child_intervention_pipeline',
            'predicted_outcome' => $predictedKey,
            'confidence_score' => $confidenceScore,
            'date_generated' => now(),
            'validated_by_clinician' => false,
        ]);

        $prediction->syncSupportRecommendations($input);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Prediction generated successfully.',
                'prediction' => $prediction,
                'class_scores' => $result['class_scores'],
                'score_interpretation' => $result['score_interpretation'] ?? null,
                'disclaimer' => $result['disclaimer'],
            ], 201);
        }

        $redirectTo = $request->input('redirect_to');
        if (is_string($redirectTo) && str_starts_with($redirectTo, '/')) {
            return redirect($redirectTo)
                ->with('success', 'Developmental progress indicator generated and caregiver support recommendations updated.');
        }

        return redirect()
            ->route('clinician.children.show', $behaviouralRecord->child_id)
            ->with('success', 'Developmental progress indicator generated and caregiver support recommendations updated.');
    }

    public function caregiverIndex(Request $request): JsonResponse
    {
        abort_unless(
            $request->user()
                && $request->user()->role === 'caregiver',
            403
        );

        $predictions = Prediction::query()
            ->whereHas('child', function ($query) use ($request) {
                $query->where(
                    'caregiver_id',
                    $request->user()->id
                );
            })
            ->with(['child', 'observation'])
            ->latest('date_generated')
            ->paginate(10);

        return response()->json($predictions);
    }

    public function clinicianIndex(Request $request): JsonResponse
    {
        abort_unless(
            $request->user()
                && $request->user()->role === 'clinician',
            403
        );

        $predictions = Prediction::query()
            ->whereHas('child.clinicians', function ($query) use ($request) {
                $query->where('users.id', $request->user()->id);
            })
            ->with(['child', 'observation'])
            ->latest('date_generated')
            ->paginate(10);

        return response()->json($predictions);
    }

    public function validatePrediction(
        Request $request,
        Prediction $prediction
    ) {
        abort_unless(
            $request->user()
                && $request->user()->role === 'clinician',
            403
        );

        $assigned = $prediction->child()
            ->whereHas('clinicians', function ($query) use ($request) {
                $query->where('users.id', $request->user()->id);
            })
            ->exists();

        abort_unless($assigned, 403);

        $validated = $request->validate([
            'validated_by_clinician' => ['required', 'boolean'],
            'clinician_feedback' => ['nullable', 'string', 'max:2000'],
        ]);

        $isValidated = $request->boolean('validated_by_clinician');

        $prediction->update([
            'validated_by_clinician' => $isValidated,
            'clinician_feedback' => $validated['clinician_feedback'] ?? null,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'Prediction validation updated successfully.',
                'prediction' => $prediction->fresh(['child', 'observation']),
            ]);
        }

        $statusMessage = 'Clinician interpretation and care notes saved successfully.';

        $redirectTo = $request->input('redirect_to');
        if (is_string($redirectTo) && str_starts_with($redirectTo, '/')) {
            return redirect($redirectTo)
                ->with('success', $statusMessage);
        }

        return redirect()
            ->route('clinician.dashboard')
            ->with('success', $statusMessage);
    }
}