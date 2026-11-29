<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BehaviouralAnalyticsDataTest extends TestCase
{
    use RefreshDatabase;
    /**
     * A basic feature test example.
     */
    public function test_example(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_caregiver_child_profile_page_renders_with_updated_tabs_and_sidebar(): void
    {
        $user = User::where('role', 'caregiver')->first() ?? User::factory()->create(['role' => 'caregiver']);
        $child = $user->children()->first() ?? $user->children()->create([
            'first_name' => 'Amani Angel',
            'age_in_months' => 48,
            'sex' => 'Female',
            'diagnosis_confirmed' => true,
        ]);

        $response = $this->actingAs($user)->get(route('children.show', $child));

        $response->assertStatus(200);

        // Verify tabs
        $response->assertSee('Overview');
        $response->assertSee('Behavioral Logs');
        $response->assertSee('ML Predictions and Analytics');
        $response->assertSee('Goals and Milestones');
        $response->assertSee('Recommendations');
        $response->assertDontSee('AI Insights');

        // Verify sidebar navigation does not contain removed items
        $response->assertDontSee('Goals &amp; Milestones');

        // Verify behavioral logs tab content is present
        $response->assertSee('tab-content-behavioral-logs', false);
    }

    public function test_behavioural_records_page_renders(): void
    {
        $user = User::where('role', 'caregiver')->first() ?? User::factory()->create(['role' => 'caregiver']);

        $response = $this->actingAs($user)->get(route('behavioural-records.index'));

        $response->assertStatus(200);
        $response->assertSee('Behavioural Records');
        $response->assertDontSee('Goals &amp; Milestones');
    }

    public function test_behavioral_logs_tab_shows_only_records_for_selected_child(): void
    {
        $user = User::factory()->create(['role' => 'caregiver']);
        $child1 = $user->children()->create([
            'first_name' => 'Amani Angel',
            'age_in_months' => 48,
            'sex' => 'Female',
            'diagnosis_confirmed' => true,
        ]);
        $child2 = $user->children()->create([
            'first_name' => 'Baraka Sam',
            'age_in_months' => 60,
            'sex' => 'Male',
            'diagnosis_confirmed' => false,
        ]);

        $record1 = $child1->behaviouralRecords()->create([
            'caregiver_id' => $user->id,
            'observation_date' => now()->toDateString(),
            'communication_score' => 4,
            'social_interaction_score' => 3,
            'engagement_level' => 4,
            'repetitive_behaviour_score' => 2,
            'session_duration_minutes' => 35,
            'success_rate' => 65.0,
            'notes' => 'Amani specific observation note',
        ]);

        $record2 = $child2->behaviouralRecords()->create([
            'caregiver_id' => $user->id,
            'observation_date' => now()->toDateString(),
            'communication_score' => 2,
            'social_interaction_score' => 1,
            'engagement_level' => 2,
            'repetitive_behaviour_score' => 4,
            'session_duration_minutes' => 20,
            'success_rate' => 45.0,
            'notes' => 'Baraka specific observation note',
        ]);

        $response = $this->actingAs($user)->get(route('children.show', ['child' => $child1, 'tab' => 'behavioral-logs']));

        $response->assertStatus(200);
        $response->assertSee('Amani Angel');
        $response->assertSee('Amani specific observation note');
        $response->assertDontSee('Baraka specific observation note');
    }

    public function test_ml_predictions_and_analytics_tab_renders_accurate_model_features_and_placeholders(): void
    {
        $user = User::factory()->create(['role' => 'caregiver']);
        $child = $user->children()->create([
            'first_name' => 'Amani Angel',
            'age_in_months' => 48,
            'sex' => 'Female',
            'diagnosis_confirmed' => true,
        ]);

        $response = $this->actingAs($user)->get(route('children.show', ['child' => $child, 'tab' => 'ml-predictions-analytics']));

        $response->assertStatus(200);

        // Header & KPI indicators
        $response->assertSee('Behavioral Intelligence Dashboard');
        $response->assertSee('Observation Density');
        $response->assertSee('Prediction Status');
        $response->assertSee('Average Session');

        // Removed badges must NOT be present
        $response->assertDontSee('Clinical Analytics v2.4');
        $response->assertDontSee('Dedicated Intelligence Dashboard');

        // Developmental Trajectories & Goal Progression
        $response->assertSee('Developmental Trajectories');
        $response->assertSee('Goal Progression');
        $response->assertSee('No Active Therapy Goals');

        // AI-Driven Behavioral Insights placeholder when 0 records
        $response->assertSee('AI-Driven Behavioral Insights');
        $response->assertSee('No Behavioral Records Yet');

        // Feature Contribution: accurate 14 features from child_intervention_pipeline.joblib
        $response->assertSee('Feature Contribution');
        $response->assertSee('child_intervention_pipeline');
        $response->assertSee('avg_success_first_2');
        $response->assertSee('age_years');
        $response->assertSee('gender');
        $response->assertSee('primary_domain');
        $response->assertSee('ados2_rrb');
        $response->assertSee('cognitive_verbal_percentile');
        $response->assertSee('adaptive_composite_percentile');

        // Dummy wireframe doctors must NOT be present
        $response->assertDontSee('Dr. Prudence Mawazo');
        $response->assertDontSee('Dr. Marcus Juma');
        $response->assertDontSee('Dr. Emily Watamu');

        // Faithful placeholder for Clinical Validations
        $response->assertSee('Recent Clinical Validations');
        $response->assertSee('No clinical validations recorded yet');
    }

    public function test_ml_predictions_and_analytics_tab_with_real_observations_and_validations(): void
    {
        $user = User::factory()->create(['role' => 'caregiver']);
        $child = $user->children()->create([
            'first_name' => 'Amani Angel',
            'age_in_months' => 48,
            'sex' => 'Female',
            'diagnosis_confirmed' => true,
        ]);

        // Create 2 records
        $child->behaviouralRecords()->create([
            'caregiver_id' => $user->id,
            'observation_date' => now()->subDay()->toDateString(),
            'communication_score' => 8,
            'social_interaction_score' => 7,
            'engagement_level' => 8,
            'repetitive_behaviour_score' => 2,
            'session_duration_minutes' => 45,
            'success_rate' => 80.0,
            'notes' => 'First session',
        ]);

        $record2 = $child->behaviouralRecords()->create([
            'caregiver_id' => $user->id,
            'observation_date' => now()->toDateString(),
            'communication_score' => 6,
            'social_interaction_score' => 5,
            'engagement_level' => 7,
            'repetitive_behaviour_score' => 3,
            'session_duration_minutes' => 50,
            'success_rate' => 50.0,
            'notes' => 'Second session',
        ]);

        // Create a clinician-validated prediction
        $clinician = User::factory()->create(['role' => 'clinician', 'name' => 'Dr. Sarah Connor']);
        $child->predictions()->create([
            'observation_id' => $record2->id,
            'predicted_outcome' => '1',
            'confidence_score' => 0.8850,
            'date_generated' => now(),
            'model_used' => 'child_intervention_pipeline',
            'validated_by_clinician' => true,
            'clinician_feedback' => 'Child shows strong positive trajectory',
        ]);

        $response = $this->actingAs($user)->get(route('children.show', ['child' => $child, 'tab' => 'ml-predictions-analytics']));

        $response->assertStatus(200);

        // Verification of real data & caregiver-friendly labels (Class 1 -> May Need Additional Support)
        $response->assertSee('2 Sessions Logged');
        $response->assertSee('Developmental Progress Indicator');
        $response->assertSee('May Need Additional Support');
        $response->assertDontSee('Run ML Service Prediction');
        $response->assertSee('88.5%');
        $response->assertSee('65.0%'); // avg_success_first_2 = (80 + 50) / 2 = 65%

        // Dynamic AI insights
        $response->assertSee('Consistent Communication Response');

        // Real validation record
        $response->assertSee('Child shows strong positive trajectory');
        $response->assertDontSee('No clinical validations recorded yet');
    }

    public function test_dedicated_goals_recommendations_and_predictions_pages_render_with_consistent_ui(): void
    {
        $user = User::factory()->create(['role' => 'caregiver']);
        $child = $user->children()->create([
            'first_name' => 'Amani Angel',
            'age_in_months' => 48,
            'sex' => 'Female',
            'diagnosis_confirmed' => true,
        ]);

        $goalsResponse = $this->actingAs($user)->get(route('children.goals-milestones', $child));
        $goalsResponse->assertStatus(200);
        $goalsResponse->assertSee('Goals &amp; Milestones', false);
        $goalsResponse->assertSee('Active Goals');
        $goalsResponse->assertDontSee('Plus Jakarta Sans');

        $recsResponse = $this->actingAs($user)->get(route('children.recommendations', $child));
        $recsResponse->assertStatus(200);
        $recsResponse->assertSee('Support Recommendations');
        $recsResponse->assertSee('Activities to Try');
        $recsResponse->assertDontSee('Plus Jakarta Sans');

        $predResponse = $this->actingAs($user)->get(route('children.predictions-analytics', $child));
        $predResponse->assertStatus(200);
        $predResponse->assertSee('Behavioral Intelligence Dashboard');
        $predResponse->assertSee('Developmental Progress Indicator');
        $predResponse->assertSee('Developmental Progress Indicator Pending Clinician Assessment');
        $predResponse->assertDontSee('Run ML Service Prediction');
        $predResponse->assertSee('Feature Contribution');
        $predResponse->assertSee('child_intervention_pipeline');
        $predResponse->assertDontSee('Plus Jakarta Sans');
    }

    public function test_automatic_prediction_generation_and_duplicate_prevention_on_refresh(): void
    {
        \Illuminate\Support\Facades\Http::fake([
            '*/predict' => \Illuminate\Support\Facades\Http::response([
                'predicted_class' => 0,
                'class_scores' => [
                    '0' => 0.78,
                    '1' => 0.22,
                ],
                'score_interpretation' => 'Uncalibrated model scores; they are not validated clinical probabilities.',
                'disclaimer' => 'For exploratory decision support only.',
            ], 200),
        ]);

        $user = User::factory()->create(['role' => 'caregiver']);
        $child = $user->children()->create([
            'first_name' => 'Amani Angel',
            'age_in_months' => 48,
            'sex' => 'Female',
            'diagnosis_confirmed' => true,
        ]);

        // Record observation with complete 14-feature assessment inputs
        $record = $child->behaviouralRecords()->create([
            'caregiver_id' => $user->id,
            'observation_date' => now()->toDateString(),
            'communication_score' => 7,
            'social_interaction_score' => 7,
            'engagement_level' => 8,
            'repetitive_behaviour_score' => 2,
            'session_duration_minutes' => 40,
            'success_rate' => 75.0,
            'notes' => 'Assessed session',
            'ml_assessment_inputs' => [
                'avg_success_first_2' => 75.0,
                'age_years' => 4.0,
                'ados2_social_affect' => 7.0,
                'ados2_rrb' => 3.0,
                'cognitive_verbal_percentile' => 45.0,
                'cognitive_nonverbal_percentile' => 55.0,
                'cognitive_gca_percentile' => 50.0,
                'adaptive_composite_percentile' => 48.0,
                'num_current_services' => 2,
                'domain' => 'Communication',
                'gender' => 'Female',
                'support_level' => 'Level 1',
                'primary_domain' => 'Communication',
                'ados2_comparison_score' => 'low',
            ],
        ]);

        // First page open: automatically generates prediction without button click
        // and displays the model's exploratory indicator immediately (Smart Middle Ground)
        $firstResponse = $this->actingAs($user)->get(route('children.predictions-analytics', $child));
        $firstResponse->assertStatus(200);
        $firstResponse->assertSee('Developmental Progress Indicator');
        $firstResponse->assertSee('On-Track');
        $firstResponse->assertSee('Uncalibrated Model Score');
        $firstResponse->assertSee('78.0%');
        $firstResponse->assertSee('22.0%');
        $firstResponse->assertSee('Exploratory ML indicator: for clinician-guided decision support, not a medical diagnosis.');
        $firstResponse->assertDontSee('Under Clinician Review');
        $firstResponse->assertSee('Prediction History');
        $firstResponse->assertSee('View Specialist Assessment Inputs');
        $firstResponse->assertDontSee('Run ML Service Prediction');

        $this->assertSame(1, $child->predictions()->count());
        $this->assertSame(2, $child->recommendations()->where('status', 'active')->count());
        \Illuminate\Support\Facades\Http::assertSentCount(1);

        // Second page open (refresh without assessment/observation changes): does NOT call FastAPI again or duplicate prediction
        $secondResponse = $this->actingAs($user)->get(route('children.predictions-analytics', $child));
        $secondResponse->assertStatus(200);
        $secondResponse->assertSee('On-Track');

        $this->assertSame(1, $child->predictions()->count());
        \Illuminate\Support\Facades\Http::assertSentCount(1);

        // When clinician saves interpretation & care notes, caregiver sees them cleanly alongside the model indicator
        $child->predictions()->firstOrFail()->update([
            'validated_by_clinician' => true,
            'clinician_feedback' => 'Steady home communication progress; maintain daily visual choice cards.',
        ]);

        $withNotesResponse = $this->actingAs($user)->get(route('children.predictions-analytics', $child));
        $withNotesResponse->assertStatus(200);
        $withNotesResponse->assertSee('Clinician Interpretation &amp; Care Notes', false);
        $withNotesResponse->assertSee('Steady home communication progress; maintain daily visual choice cards.');
    }

    public function test_unavailable_ml_service_displays_friendly_message_and_no_fabricated_prediction(): void
    {
        \Illuminate\Support\Facades\Http::fake([
            '*/predict' => \Illuminate\Support\Facades\Http::response([
                'detail' => 'Service unavailable',
            ], 503),
        ]);

        $user = User::factory()->create(['role' => 'caregiver']);
        $child = $user->children()->create([
            'first_name' => 'Amani Angel',
            'age_in_months' => 48,
            'sex' => 'Female',
            'diagnosis_confirmed' => true,
        ]);

        $child->behaviouralRecords()->create([
            'caregiver_id' => $user->id,
            'observation_date' => now()->toDateString(),
            'communication_score' => 5,
            'social_interaction_score' => 5,
            'engagement_level' => 6,
            'repetitive_behaviour_score' => 3,
            'session_duration_minutes' => 30,
            'success_rate' => 55.0,
            'notes' => 'Session while ML service down',
            'ml_assessment_inputs' => [
                'avg_success_first_2' => 55.0,
                'age_years' => 4.0,
                'ados2_social_affect' => 9.0,
                'ados2_rrb' => 4.0,
                'cognitive_verbal_percentile' => 35.0,
                'cognitive_nonverbal_percentile' => 40.0,
                'cognitive_gca_percentile' => 38.0,
                'adaptive_composite_percentile' => 36.0,
                'num_current_services' => 2,
                'domain' => 'Communication',
                'gender' => 'Female',
                'support_level' => 'Level 2',
                'primary_domain' => 'Social Interaction',
                'ados2_comparison_score' => 'moderate',
            ],
        ]);

        $response = $this->actingAs($user)->get(route('children.predictions-analytics', $child));
        $response->assertStatus(200);
        $response->assertSee('Developmental Progress Analysis Temporarily Unavailable');
        $this->assertSame(0, $child->predictions()->count());
    }

    public function test_role_based_access_control_for_caregiver_clinician_and_unauthorized_users(): void
    {
        \Illuminate\Support\Facades\Http::fake([
            '*/predict' => \Illuminate\Support\Facades\Http::response([
                'predicted_class' => 1,
                'class_scores' => ['0' => 0.19, '1' => 0.81],
                'score_interpretation' => 'Uncalibrated model scores.',
                'disclaimer' => 'For exploratory decision support only.',
            ], 200),
        ]);

        $caregiver1 = User::factory()->create(['role' => 'caregiver']);
        $caregiver2 = User::factory()->create(['role' => 'caregiver']);
        $assignedClinician = User::factory()->create(['role' => 'clinician']);
        $unassignedClinician = User::factory()->create(['role' => 'clinician']);

        $child1 = $caregiver1->children()->create([
            'first_name' => 'Amani Angel',
            'age_in_months' => 48,
            'sex' => 'Female',
            'diagnosis_confirmed' => true,
        ]);
        $child1->clinicians()->attach($assignedClinician->id);

        $record1 = $child1->behaviouralRecords()->create([
            'caregiver_id' => $caregiver1->id,
            'observation_date' => now()->toDateString(),
            'communication_score' => 4,
            'social_interaction_score' => 4,
            'engagement_level' => 5,
            'repetitive_behaviour_score' => 4,
            'session_duration_minutes' => 30,
            'success_rate' => 45.0,
            'notes' => 'Observation for clinician review',
        ]);

        // 1. Caregiver 2 cannot access Caregiver 1's child profile, predictions, or recommendations
        $this->actingAs($caregiver2)->get(route('children.show', $child1))->assertStatus(404);
        $this->actingAs($caregiver2)->get(route('children.predictions-analytics', $child1))->assertStatus(404);
        $this->actingAs($caregiver2)->get(route('children.recommendations', $child1))->assertStatus(404);

        // 2. Caregiver cannot access clinician assessment or prediction trigger routes
        $this->actingAs($caregiver1)->get(route('clinician.assessments.edit', $record1))->assertStatus(403);
        $this->actingAs($caregiver1)->post(route('behavioural-records.predict', $record1))->assertStatus(403);
        $this->actingAs($caregiver1)->get(route('clinician.predictions.index'))->assertStatus(403);
        $this->actingAs($caregiver1)->get(route('administrator.dashboard'))->assertStatus(403);

        // 3. Unassigned clinician cannot access child1's assessment or prediction trigger
        $this->actingAs($unassignedClinician)->get(route('clinician.assessments.edit', $record1))->assertStatus(403);
        $this->actingAs($unassignedClinician)->post(route('behavioural-records.predict', $record1))->assertStatus(403);

        // 4. Assigned clinician CAN view assessment form, save 14 inputs, and generate prediction
        $this->actingAs($assignedClinician)->get(route('clinician.assessments.edit', $record1))->assertStatus(200);

        $assessmentPayload = [
            'avg_success_first_2' => 45.0,
            'age_years' => 4.0,
            'ados2_social_affect' => 11.0,
            'ados2_rrb' => 5.0,
            'cognitive_verbal_percentile' => 25.0,
            'cognitive_nonverbal_percentile' => 35.0,
            'cognitive_gca_percentile' => 30.0,
            'adaptive_composite_percentile' => 28.0,
            'num_current_services' => 2,
            'domain' => 'Social Interaction',
            'gender' => 'Female',
            'support_level' => 'Level 2',
            'primary_domain' => 'Social Interaction',
            'ados2_comparison_score' => 'moderate',
        ];

        $this->actingAs($assignedClinician)
            ->put(route('clinician.assessments.update', $record1), $assessmentPayload)
            ->assertRedirect(route('clinician.assessments.edit', $record1));

        $predictResponse = $this->actingAs($assignedClinician)
            ->postJson(route('behavioural-records.predict', $record1));
        $predictResponse->assertStatus(201);
        $predictResponse->assertJsonPath('prediction.predicted_outcome', '1');

        // Verify stored prediction & generated recommendations for Class 1 (May Need Additional Support)
        $this->assertSame(1, $child1->predictions()->count());
        $this->assertSame(2, $child1->recommendations()->count());
    }

    public function test_user_and_child_profile_pictures_upload_replace_default_and_validation(): void
    {
        Storage::fake('public');

        // Minimal valid 1x1 PNG binary (does not require GD extension in CLI PHP)
        $pngBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');

        // 1. Caregiver registration with optional profile picture + automatic caregiver role assignment
        $regAvatar = UploadedFile::fake()->createWithContent('caregiver.png', $pngBytes);
        $regResponse = $this->post(route('register'), [
            'name' => 'Grace Caregiver',
            'email' => 'grace@example.com',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
            'profile_picture' => $regAvatar,
        ]);
        $regResponse->assertRedirect(route('caregiver.dashboard'));

        $caregiver = User::where('email', 'grace@example.com')->firstOrFail();
        $this->assertSame('caregiver', $caregiver->role);
        $this->assertNotNull($caregiver->profile_picture);
        Storage::disk('public')->assertExists($caregiver->profile_picture);

        // 2. Replace caregiver profile picture via ProfileController@update and verify old file is cleaned up
        $oldCaregiverPic = $caregiver->profile_picture;
        $newCaregiverPic = UploadedFile::fake()->createWithContent('grace-updated.png', $pngBytes);
        $this->actingAs($caregiver)
            ->patch(route('profile.update'), [
                'name' => 'Grace Updated',
                'email' => 'grace@example.com',
                'profile_picture' => $newCaregiverPic,
            ])
            ->assertRedirect(route('profile.edit'));

        $caregiver->refresh();
        $this->assertNotSame($oldCaregiverPic, $caregiver->profile_picture);
        Storage::disk('public')->assertMissing($oldCaregiverPic);
        Storage::disk('public')->assertExists($caregiver->profile_picture);

        // 3. Clinician and Administrator profile picture upload & update
        foreach (['clinician', 'administrator'] as $role) {
            $roleUser = User::factory()->create([
                'name' => ucfirst($role) . ' User',
                'email' => $role . '@example.com',
                'role' => $role,
            ]);
            // Default avatar when no picture is uploaded
            $this->assertNull($roleUser->profile_picture);

            $rolePic = UploadedFile::fake()->createWithContent($role . '.png', $pngBytes);
            $this->actingAs($roleUser)
                ->patch(route('profile.update'), [
                    'name' => $roleUser->name,
                    'email' => $roleUser->email,
                    'profile_picture' => $rolePic,
                ])
                ->assertRedirect(route('profile.edit'));

            $roleUser->refresh();
            $this->assertNotNull($roleUser->profile_picture);
            Storage::disk('public')->assertExists($roleUser->profile_picture);
        }

        // 4. Child profile picture upload on creation and replacement on update
        $childPic1 = UploadedFile::fake()->createWithContent('child-initial.png', $pngBytes);
        $this->actingAs($caregiver)
            ->post(route('children.store'), [
                'first_name' => 'Baraka',
                'age_in_months' => 42,
                'sex' => 'Male',
                'diagnosis_confirmed' => '1',
                'profile_picture' => $childPic1,
            ])
            ->assertRedirect(route('children.index'));

        $child = $caregiver->children()->where('first_name', 'Baraka')->firstOrFail();
        $this->assertNotNull($child->profile_picture);
        Storage::disk('public')->assertExists($child->profile_picture);

        $oldChildPic = $child->profile_picture;
        $childPic2 = UploadedFile::fake()->createWithContent('child-replaced.png', $pngBytes);
        $this->actingAs($caregiver)
            ->put(route('children.update', $child), [
                'first_name' => 'Baraka',
                'age_in_months' => 43,
                'sex' => 'Male',
                'diagnosis_confirmed' => '1',
                'profile_picture' => $childPic2,
            ])
            ->assertRedirect(route('children.show', $child));

        $child->refresh();
        $this->assertNotSame($oldChildPic, $child->profile_picture);
        Storage::disk('public')->assertMissing($oldChildPic);
        Storage::disk('public')->assertExists($child->profile_picture);

        // 5. Reject invalid image format (.pdf) and oversized file (> 2048 KB)
        $invalidFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
        $this->actingAs($caregiver)
            ->from(route('profile.edit'))
            ->patch(route('profile.update'), [
                'name' => $caregiver->name,
                'email' => $caregiver->email,
                'profile_picture' => $invalidFile,
            ])
            ->assertSessionHasErrors('profile_picture');

        $oversizedImage = UploadedFile::fake()->create('huge.png', 3000, 'image/png');
        $this->actingAs($caregiver)
            ->from(route('children.edit', $child))
            ->put(route('children.update', $child), [
                'first_name' => 'Baraka',
                'age_in_months' => 43,
                'sex' => 'Male',
                'profile_picture' => $oversizedImage,
            ])
            ->assertSessionHasErrors('profile_picture');

        // 6. Reject unauthorised child profile picture update by another caregiver
        $otherCaregiver = User::factory()->create(['role' => 'caregiver']);
        $unauthorizedPic = UploadedFile::fake()->createWithContent('hack.png', $pngBytes);
        $this->actingAs($otherCaregiver)
            ->put(route('children.update', $child), [
                'first_name' => 'Hacked',
                'age_in_months' => 43,
                'sex' => 'Male',
                'profile_picture' => $unauthorizedPic,
            ])
            ->assertStatus(404);
    }

    public function test_login_and_registration_pages_render_image_placeholders_and_clinician_and_recommendations_workflows(): void
    {
        // 1. Login and Registration pages render user-supplied image when present, or clearly identified placeholders otherwise
        $loginResponse = $this->get(route('login'))->assertStatus(200);
        if (
            is_file(public_path('images/auth/login.png'))
            || is_file(public_path('images/auth/login.jpg'))
            || is_file(public_path('images/auth/login.jpeg'))
            || is_file(public_path('images/auth/login.webp'))
            || is_file(public_path('images/auth/login-illustration.png'))
            || is_file(public_path('images/auth/login-illustration.jpg'))
            || is_file(public_path('images/auth/login-illustration.jpeg'))
            || is_file(public_path('images/auth/login-illustration.webp'))
        ) {
            $loginResponse->assertSee('images/auth/', false);
        } else {
            $loginResponse->assertSee('Login Image Placeholder', false);
        }

        $registerResponse = $this->get(route('register'))->assertStatus(200)->assertSee('Profile Picture', false);
        if (
            is_file(public_path('images/auth/register.png'))
            || is_file(public_path('images/auth/register.jpg'))
            || is_file(public_path('images/auth/register.jpeg'))
            || is_file(public_path('images/auth/register.webp'))
            || is_file(public_path('images/auth/register-illustration.png'))
            || is_file(public_path('images/auth/register-illustration.jpg'))
            || is_file(public_path('images/auth/register-illustration.jpeg'))
            || is_file(public_path('images/auth/register-illustration.webp'))
        ) {
            $registerResponse->assertSee('images/auth/', false);
        } else {
            $registerResponse->assertSee('Registration Image Placeholder', false);
        }

        // 2. Clinician Dashboard renders real caseload, pending predictions, and supports clinician validation
        $caregiver = User::factory()->create(['name' => 'Neema Caregiver', 'role' => 'caregiver']);
        $clinician = User::factory()->create(['name' => 'Dr. Kamau', 'role' => 'clinician']);

        // Verify redesigned Profile Settings page renders with AutiSync theme
        $this->actingAs($caregiver)
            ->get(route('profile.edit'))
            ->assertStatus(200)
            ->assertSee('Account &amp; Profile Settings', false)
            ->assertSee('Choose New Photo', false)
            ->assertSee('Save Profile Changes', false);

        $child = $caregiver->children()->create([
            'first_name' => 'Tunu',
            'age_in_months' => 50,
            'sex' => 'Female',
            'diagnosis_confirmed' => true,
        ]);
        $child->clinicians()->attach($clinician->id);

        $obs = $child->behaviouralRecords()->create([
            'caregiver_id' => $caregiver->id,
            'observation_date' => '2026-10-20',
            'communication_score' => 6,
            'social_interaction_score' => 5,
            'engagement_level' => 7,
            'repetitive_behaviour_score' => 4,
            'session_duration_minutes' => 30,
            'success_rate' => 65.0,
            'notes' => 'Steady home communication practice',
        ]);

        $prediction = $obs->predictions()->create([
            'child_id' => $child->id,
            'model_used' => 'child_intervention_pipeline',
            'predicted_outcome' => '0',
            'confidence_score' => 0.85,
            'date_generated' => now(),
            'validated_by_clinician' => false,
        ]);
        $prediction->syncSupportRecommendations(['domain' => 'Communication']);

        $clinicianDash = $this->actingAs($clinician)->get(route('clinician.dashboard'));
        $clinicianDash->assertStatus(200);
        $clinicianDash->assertSee('Welcome, Dr. Kamau', false);
        $clinicianDash->assertSee('Tunu', false);
        $clinicianDash->assertSee('Evaluations Pending Review (1)', false);
        $clinicianDash->assertSee('Review Progress Summaries (1)', false);
        $clinicianDash->assertSee('Action Needed: Incomplete Assessments', false);
        $clinicianDash->assertSee('Ready for Review', false);
        $clinicianDash->assertSee('Automated progress reports ready for your clinical review', false);
        $clinicianDash->assertSee('Calculated Progress Score: 85.0%', false);
        $clinicianDash->assertSee('Review Observation Details →', false);

        // Validate prediction from Clinician Dashboard
        $this->actingAs($clinician)
            ->patch(route('clinician.predictions.validate', $prediction), [
                'validated_by_clinician' => '1',
                'clinician_feedback' => 'Confirmed steady progress in communication routines.',
            ])
            ->assertRedirect(route('clinician.dashboard'));

        $prediction->refresh();
        $this->assertTrue($prediction->validated_by_clinician);
        $this->assertSame('Confirmed steady progress in communication routines.', $prediction->clinician_feedback);

        // 3. Caregiver Recommendations page renders structured, non-technical caregiver guidance & supports status toggle
        $recPage = $this->actingAs($caregiver)->get(route('children.recommendations', $child));
        $recPage->assertStatus(200);
        $recPage->assertSee('Area: Communication', false);
        $recPage->assertSee('Why this matters', false);
        $recPage->assertSee('What you can do at home', false);
        $recPage->assertSee('How to practise it', false);
        $recPage->assertSee('What to look out for', false);
        $recPage->assertSee('Helpful reminder:', false);
        $recPage->assertSee('Supportive Home Guidance: Not a Medical Diagnosis', false);
        $recPage->assertDontSee('#REC-', false);

        $firstRec = $child->recommendations()->firstOrFail();
        $this->assertSame('active', $firstRec->status);

        $this->actingAs($caregiver)
            ->patch(route('children.recommendations.update-status', [$child, $firstRec]), [
                'status' => 'implemented',
            ])
            ->assertRedirect(route('children.recommendations', $child));

        $firstRec->refresh();
        $this->assertSame('implemented', $firstRec->status);
    }

    public function test_clinician_child_monitoring_therapy_goals_milestones_and_browser_prediction_workflow(): void
    {
        $caregiver = User::factory()->create(['name' => 'Amina Caregiver', 'role' => 'caregiver']);
        $assignedClinician = User::factory()->create(['name' => 'Dr. Wanjiku', 'role' => 'clinician']);
        $unassignedClinician = User::factory()->create(['name' => 'Dr. Otieno', 'role' => 'clinician']);

        $child = $caregiver->children()->create([
            'first_name' => 'Zuri',
            'age_in_months' => 42,
            'sex' => 'Female',
            'diagnosis_confirmed' => true,
        ]);
        $child->clinicians()->attach($assignedClinician->id);

        $observation = $child->behaviouralRecords()->create([
            'caregiver_id' => $caregiver->id,
            'observation_date' => '2026-11-01',
            'communication_score' => 7,
            'social_interaction_score' => 6,
            'engagement_level' => 8,
            'repetitive_behaviour_score' => 3,
            'session_duration_minutes' => 35,
            'success_rate' => 72.5,
            'notes' => 'Used picture cards during snack time.',
            'ml_assessment_inputs' => [
                'avg_success_first_2' => 72.5,
                'age_years' => 3.5,
                'ados2_social_affect' => 8,
                'ados2_rrb' => 3,
                'cognitive_verbal_percentile' => 62,
                'cognitive_nonverbal_percentile' => 68,
                'cognitive_gca_percentile' => 65,
                'adaptive_composite_percentile' => 60,
                'num_current_services' => 2,
                'domain' => 'Communication',
                'gender' => 'F',
                'support_level' => 'Level 1',
                'primary_domain' => 'Communication',
                'ados2_comparison_score' => 'Moderate',
            ],
        ]);

        // 1. Access control: unassigned clinician and caregiver are forbidden from clinician monitoring view
        $this->actingAs($unassignedClinician)
            ->get(route('clinician.children.show', $child))
            ->assertStatus(403);

        $this->actingAs($caregiver)
            ->get(route('clinician.children.show', $child))
            ->assertStatus(403);

        // 2. Assigned clinician can view child monitoring page with longitudinal scores and humanized clinical terminology
        $showResponse = $this->actingAs($assignedClinician)
            ->get(route('clinician.children.show', $child));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('Zuri · Clinical Monitoring', false);
        $showResponse->assertSee('Used picture cards during snack time.', false);
        $showResponse->assertSee('Overall Domain Summary', false);
        $showResponse->assertSee('Caregiver Logs &amp; Session History', false);
        $showResponse->assertSee('14-Feature Clinical Assessment Checklist', false);
        $showResponse->assertSee('Calculate Clinical Progress Status', false);
        $showResponse->assertSee('Mild Severity', false);
        $showResponse->assertDontSee('Run Indicator', false);
        $showResponse->assertDontSee('Enter 14 Inputs', false);

        // 3. Assigned clinician can create a SMART Therapy Goal
        $this->actingAs($assignedClinician)
            ->post(route('clinician.goals.store', $child), [
                'goal_domain' => 'Communication',
                'goal_description' => 'Initiate two-word requests during structured play in 4 out of 5 opportunities.',
                'baseline_level' => '35',
                'target_level' => '80',
                'target_date' => '2026-12-15',
                'status' => 'in_progress',
            ])
            ->assertRedirect(route('clinician.children.show', $child));

        $goal = $child->therapyGoals()->firstOrFail();
        $this->assertSame('Communication', $goal->goal_domain);
        $this->assertSame('in_progress', $goal->status);
        $this->assertSame($assignedClinician->id, $goal->clinician_id);

        // 4. Assigned clinician can update goal status and levels
        $this->actingAs($assignedClinician)
            ->patch(route('clinician.goals.update', [$child, $goal]), [
                'status' => 'on_track',
                'baseline_level' => '55',
                'target_level' => '80',
            ])
            ->assertRedirect(route('clinician.children.show', $child));

        $goal->refresh();
        $this->assertSame('on_track', $goal->status);
        $this->assertSame('55', $goal->baseline_level);

        // 5. Assigned clinician can add a Developmental Milestone and toggle its achievement flag
        $this->actingAs($assignedClinician)
            ->post(route('clinician.milestones.store', [$child, $goal]), [
                'milestone_description' => 'Point to preferred snack picture card independently.',
            ])
            ->assertRedirect(route('clinician.children.show', $child));

        $milestone = $goal->milestones()->firstOrFail();
        $this->assertFalse($milestone->achieved_flag);

        $this->actingAs($assignedClinician)
            ->patch(route('clinician.milestones.toggle', [$child, $milestone]), [
                'achieved_flag' => '1',
            ])
            ->assertRedirect(route('clinician.children.show', $child));

        $milestone->refresh();
        $this->assertTrue($milestone->achieved_flag);
        $this->assertNotNull($milestone->date_achieved);

        // 5b. Assigned clinician can also create domain-objective goals without guessing percentages
        $this->actingAs($assignedClinician)
            ->post(route('clinician.goals.store', $child), [
                'goal_domain' => 'Social Interaction',
                'goal_description' => 'Sustain 4 consecutive back and forth turns during structured ball or block play with a caregiver.',
                'baseline_level' => '1 to 2 turns',
                'target_level' => '4+ turns independently',
                'target_date' => '2026-12-30',
                'status' => 'active',
            ])
            ->assertRedirect(route('clinician.children.show', $child));

        $socialGoal = $child->therapyGoals()->where('goal_domain', 'Social Interaction')->firstOrFail();
        $this->assertSame('1 to 2 turns', $socialGoal->baseline_level);
        $this->assertSame('4+ turns independently', $socialGoal->target_level);
        $this->assertSame(25, $socialGoal->progressPercentage());

        // Caregiver immediately sees the clinician's therapy goal and achieved milestone
        $caregiverGoalsPage = $this->actingAs($caregiver)->get(route('children.goals-milestones', $child));
        $caregiverGoalsPage->assertStatus(200);
        $caregiverGoalsPage->assertSee('Initiate two-word requests during structured play', false);
        $caregiverGoalsPage->assertSee('Point to preferred snack picture card independently.', false);

        // 6. Assigned clinician can trigger developmental indicator from browser UI (non-JSON redirect)
        Http::fake([
            '*' => Http::response([
                'predicted_class' => 0,
                'class_scores' => [
                    '0' => 0.84,
                    '1' => 0.16,
                ],
                'score_interpretation' => 'Uncalibrated model score.',
                'disclaimer' => 'Decision support only.',
            ], 200),
        ]);

        $this->actingAs($assignedClinician)
            ->post(route('behavioural-records.predict', $observation), [
                'redirect_to' => '/clinician/children/' . $child->id,
            ])
            ->assertRedirect('/clinician/children/' . $child->id);

        $this->assertDatabaseHas('predictions', [
            'child_id' => $child->id,
            'observation_id' => $observation->id,
            'predicted_outcome' => '0',
        ]);

        // Verify Model Progress Indicator & Clinician Interpretation Notes panel (Smart Middle Ground)
        $showAfterPredict = $this->actingAs($assignedClinician)
            ->get(route('clinician.children.show', $child));
        $showAfterPredict->assertStatus(200);
        $showAfterPredict->assertSee('Model Progress Indicator &amp; Clinical Interpretation', false);
        $showAfterPredict->assertSee('Clinician Interpretation &amp; Care Notes', false);
        $showAfterPredict->assertSee('+ Insert Recommended Home Activity', false);
        $showAfterPredict->assertSee('+ Request Caregiver Follow-Up', false);
        $showAfterPredict->assertSee('Save Clinical Interpretation &amp; Care Notes', false);
        $showAfterPredict->assertDontSee('Hold / Do Not Approve', false);
        $showAfterPredict->assertSee('Uncalibrated Model Score:', false);
        $showAfterPredict->assertSee('Exploratory ML indicator: for clinician-guided decision support, not a medical diagnosis.', false);
        $showAfterPredict->assertDontSee('exploratory indicator does not mean', false);

        // Clinician saves interpretation & care notes alongside the immediate model output
        $prediction = $child->predictions()->latest('id')->firstOrFail();
        $this->actingAs($assignedClinician)
            ->patch(route('clinician.predictions.validate', $prediction), [
                'validated_by_clinician' => '1',
                'clinician_feedback' => 'Continue daily visual prompt routines and review next week.',
                'redirect_to' => '/clinician/children/' . $child->id,
            ])
            ->assertRedirect('/clinician/children/' . $child->id);

        $prediction->refresh();
        $this->assertTrue($prediction->validated_by_clinician);
        $this->assertSame('Continue daily visual prompt routines and review next week.', $prediction->clinician_feedback);

        // Verify objective caregiver observation form renders plain-English concrete task & prompt controls
        $createObsPage = $this->actingAs($caregiver)->get(route('behavioural-records.create'));
        $createObsPage->assertStatus(200);
        $createObsPage->assertSee('What Did Your Child Do Today?', false);
        $createObsPage->assertSee('How Many Prompts Did It Take?', false);
        $createObsPage->assertSee('Picked a specific ball/toy', false);

        // Submitting objective attempt counts auto-computes success_rate and stores task details cleanly
        $this->actingAs($caregiver)
            ->post(route('behavioural-records.store'), [
                'child_id' => $child->id,
                'observation_date' => '2026-11-02',
                'activity_task' => 'Picked the blue ball from 3 toys when asked',
                'successful_attempts' => 3,
                'total_attempts' => 5,
                'success_rate' => 60,
                'prompts_required' => 2,
                'prompt_type' => 'Pointing or showing (visual/gesture cue)',
                'communication_score' => 3,
                'social_interaction_score' => 4,
                'engagement_level' => 4,
                'repetitive_behaviour_score' => 2,
                'session_duration_minutes' => 15,
                'notes' => 'Smiled when handing over the ball.',
            ])
            ->assertRedirect(route('behavioural-records.index'));

        $latestSavedObs = $child->behaviouralRecords()->latest('id')->firstOrFail();
        $this->assertEquals(60.0, $latestSavedObs->success_rate);
        $this->assertSame(2, $latestSavedObs->prompts_required);
        $this->assertSame(15, $latestSavedObs->session_duration_minutes);
        $this->assertStringContainsString('Picked the blue ball from 3 toys when asked', (string) $latestSavedObs->notes);
        $this->assertStringContainsString('Completed: 3 of 5 tries', (string) $latestSavedObs->notes);

        // Verify a second prediction archives older active recommendations so only top 2 priority concerns stay active
        $secondPred = $latestSavedObs->predictions()->create([
            'child_id' => $child->id,
            'model_used' => 'child_intervention_pipeline',
            'predicted_outcome' => '1',
            'confidence_score' => 0.65,
            'date_generated' => now()->addMinute(),
            'validated_by_clinician' => false,
        ]);
        $secondPred->syncSupportRecommendations(['domain' => 'Communication']);
        $this->assertSame(2, $child->recommendations()->where('status', 'active')->count());

        // Verify Specialist Clinical Assessment form renders clinical reference guide, Profile A/B auto-fill, and model-aligned dropdowns
        $assessPage = $this->actingAs($assignedClinician)
            ->get(route('clinician.assessments.edit', $observation));
        $assessPage->assertStatus(200);
        $assessPage->assertSee('14-Domain Specialist Clinical Assessment Reference', false);
        $assessPage->assertSee('Profile A (On-Track)', false);
        $assessPage->assertSee('Profile B (Needs Support)', false);
        $assessPage->assertSee('Sex / Gender', false);
        $assessPage->assertSee('Social Interaction', false);
        $assessPage->assertSee('Adaptive Skills', false);
        $assessPage->assertSee('Non-binary', false);
        $assessPage->assertSee('value="moderate"', false);
        $assessPage->assertSee('14-Domain Assessment Complete', false);

        // Verify cross-database-safe search query on child profile (notes, date, and numeric success_rate)
        $searchByNote = $this->actingAs($caregiver)->get(route('children.show', ['child' => $child, 'search' => 'picture cards']));
        $searchByNote->assertStatus(200);
        $searchByNote->assertSee('Used picture cards during snack time.', false);

        $searchByDate = $this->actingAs($caregiver)->get(route('children.show', ['child' => $child, 'search' => '2026-11-01']));
        $searchByDate->assertStatus(200);
        $searchByDate->assertSee('Used picture cards during snack time.', false);

        $searchByScore = $this->actingAs($caregiver)->get(route('children.show', ['child' => $child, 'search' => '72.5']));
        $searchByScore->assertStatus(200);
        $searchByScore->assertSee('Used picture cards during snack time.', false);
    }

    public function test_administrator_dashboard_live_metrics_service_health_and_caregiver_clinician_assignment(): void
    {
        $admin = User::factory()->create(['name' => 'Grace Admin', 'role' => 'administrator']);
        $caregiver = User::factory()->create(['name' => 'Faith Caregiver', 'role' => 'caregiver']);
        $clinicianA = User::factory()->create(['name' => 'Dr. Mutua', 'role' => 'clinician']);
        $clinicianB = User::factory()->create(['name' => 'Dr. Achieng', 'role' => 'clinician']);

        // 1. Caregiver can select an assigned clinician when creating a child profile
        $this->actingAs($caregiver)
            ->get(route('children.create'))
            ->assertStatus(200)
            ->assertSee('Assigned Specialist Clinician', false)
            ->assertSee('Dr. Mutua', false);

        $this->actingAs($caregiver)
            ->post(route('children.store'), [
                'first_name' => 'Baraka',
                'age_in_months' => 45,
                'sex' => 'Male',
                'born_with_jaundice' => '0',
                'family_member_with_asd' => '0',
                'diagnosis_confirmed' => '1',
                'clinician_id' => $clinicianA->id,
            ])
            ->assertRedirect(route('children.index'));

        $child = Child::where('first_name', 'Baraka')->firstOrFail();
        $this->assertTrue($child->clinicians()->where('users.id', $clinicianA->id)->exists());

        // 2. Caregiver can update the assigned clinician on the Edit Child Profile page
        $this->actingAs($caregiver)
            ->get(route('children.edit', $child))
            ->assertStatus(200)
            ->assertSee('Assigned Specialist Clinician', false)
            ->assertSee('Dr. Achieng', false);

        $this->actingAs($caregiver)
            ->put(route('children.update', $child), [
                'first_name' => 'Baraka',
                'age_in_months' => 46,
                'sex' => 'Male',
                'born_with_jaundice' => '0',
                'family_member_with_asd' => '0',
                'diagnosis_confirmed' => '1',
                'clinician_id' => $clinicianB->id,
            ])
            ->assertRedirect(route('children.show', $child));

        $this->assertFalse($child->clinicians()->where('users.id', $clinicianA->id)->exists());
        $this->assertTrue($child->clinicians()->where('users.id', $clinicianB->id)->exists());

        // 3. Administrator Dashboard displays live platform metrics, service health, and has no .skel placeholders
        $obs = $child->behaviouralRecords()->create([
            'caregiver_id' => $caregiver->id,
            'observation_date' => '2026-11-05',
            'communication_score' => 7,
            'social_interaction_score' => 6,
            'engagement_level' => 7,
            'repetitive_behaviour_score' => 3,
            'session_duration_minutes' => 30,
            'success_rate' => 70.0,
        ]);
        $obs->predictions()->create([
            'child_id' => $child->id,
            'model_used' => 'child_intervention_pipeline',
            'predicted_outcome' => '0',
            'confidence_score' => 0.82,
            'date_generated' => now(),
            'validated_by_clinician' => true,
        ]);

        Http::fake([
            '*/health' => Http::response([
                'status' => 'healthy',
                'model_loaded' => true,
            ], 200),
        ]);

        $adminDash = $this->actingAs($admin)->get(route('administrator.dashboard'));
        $adminDash->assertStatus(200);
        $adminDash->assertSee('System Health &amp; Governance', false);
        $adminDash->assertSee('System &amp; Service Health Panel', false);
        $adminDash->assertSee('Healthy · Online', false);
        $adminDash->assertSee('child_intervention_pipeline.joblib', false);
        $adminDash->assertSee('Dr. Achieng', false);
        $adminDash->assertSee('Faith Caregiver', false);
        $adminDash->assertDontSee('class="skel"', false);
        $adminDash->assertDontSee('/administrator/dashboard', false);
    }

    public function test_administrator_user_governance_role_management_and_privilege_safeguards(): void
    {
        $admin = User::factory()->create([
            'name' => 'Primary Admin',
            'email' => 'admin@autisync.test',
            'role' => 'administrator',
        ]);
        $caregiver = User::factory()->create([
            'name' => 'Grace Caregiver',
            'email' => 'grace@autisync.test',
            'role' => 'caregiver',
        ]);
        $clinician = User::factory()->create([
            'name' => 'Dr. Kamau',
            'email' => 'kamau@autisync.test',
            'role' => 'clinician',
        ]);
        $child = Child::create([
            'caregiver_id' => $caregiver->id,
            'first_name' => 'Imani',
            'age_in_months' => 42,
            'sex' => 'Female',
            'born_with_jaundice' => false,
            'family_member_with_asd' => false,
            'diagnosis_confirmed' => true,
        ]);

        // 1. Non-admin users are blocked from administrator governance actions (403 Forbidden)
        $this->actingAs($caregiver)
            ->post(route('administrator.users.store'), [
                'name' => 'Unauthorized User',
                'email' => 'unauth@autisync.test',
                'role' => 'clinician',
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertStatus(403);

        $this->actingAs($clinician)
            ->patch(route('administrator.users.update-role', $caregiver), [
                'role' => 'administrator',
            ])
            ->assertStatus(403);

        $this->actingAs($caregiver)
            ->post(route('administrator.children.assign-clinician', $child), [
                'clinician_id' => $clinician->id,
            ])
            ->assertStatus(403);

        // 2. Administrator can onboard a new Clinician account from /admin/dashboard
        $this->actingAs($admin)
            ->post(route('administrator.users.store'), [
                'name' => 'Dr. Wanjiku',
                'email' => 'wanjiku@autisync.test',
                'role' => 'clinician',
                'password' => 'ClinicianPass123!',
                'password_confirmation' => 'ClinicianPass123!',
            ])
            ->assertRedirect(route('administrator.dashboard'))
            ->assertSessionHas('success');

        $newClinician = User::where('email', 'wanjiku@autisync.test')->firstOrFail();
        $this->assertSame('clinician', $newClinician->role);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('ClinicianPass123!', $newClinician->password));

        // 3. Administrator can assign and unassign clinicians to children
        $this->actingAs($admin)
            ->post(route('administrator.children.assign-clinician', $child), [
                'clinician_id' => $newClinician->id,
            ])
            ->assertRedirect(route('administrator.dashboard'))
            ->assertSessionHas('success');

        $this->assertTrue($child->clinicians()->where('users.id', $newClinician->id)->exists());

        // 4. Administrator can update another user's role; changing a clinician to caregiver detaches caseload
        $this->actingAs($admin)
            ->patch(route('administrator.users.update-role', $newClinician), [
                'role' => 'caregiver',
            ])
            ->assertRedirect(route('administrator.dashboard'))
            ->assertSessionHas('success');

        $this->assertSame('caregiver', $newClinician->fresh()->role);
        $this->assertFalse($child->clinicians()->where('users.id', $newClinician->id)->exists());

        // 5. Privilege Safeguard: Administrator cannot modify their own role
        $this->actingAs($admin)
            ->patch(route('administrator.users.update-role', $admin), [
                'role' => 'caregiver',
            ])
            ->assertSessionHasErrors('role');

        $this->assertSame('administrator', $admin->fresh()->role);

        // 6. Administrator can assign and unassign Dr. Kamau
        $this->actingAs($admin)
            ->post(route('administrator.children.assign-clinician', $child), [
                'clinician_id' => $clinician->id,
            ])
            ->assertRedirect(route('administrator.dashboard'));
        $this->assertTrue($child->clinicians()->where('users.id', $clinician->id)->exists());

        $this->actingAs($admin)
            ->delete(route('administrator.children.unassign-clinician', [$child, $clinician]))
            ->assertRedirect(route('administrator.dashboard'))
            ->assertSessionHas('success');
        $this->assertFalse($child->clinicians()->where('users.id', $clinician->id)->exists());
    }

    public function test_administrator_child_and_caseload_oversight_displays_completeness_without_exposing_private_clinical_notes(): void
    {
        $admin = User::factory()->create([
            'name' => 'Oversight Admin',
            'email' => 'oversight@autisync.test',
            'role' => 'administrator',
        ]);
        $caregiver = User::factory()->create([
            'name' => 'Mary Caregiver',
            'email' => 'mary@autisync.test',
            'role' => 'caregiver',
        ]);
        $clinician = User::factory()->create([
            'name' => 'Dr. Otieno',
            'email' => 'otieno@autisync.test',
            'role' => 'clinician',
        ]);
        $child = Child::create([
            'caregiver_id' => $caregiver->id,
            'first_name' => 'Zawadi',
            'age_in_months' => 48,
            'sex' => 'Female',
            'born_with_jaundice' => false,
            'family_member_with_asd' => false,
            'diagnosis_confirmed' => true,
        ]);
        $child->clinicians()->syncWithoutDetaching([$clinician->id]);

        $record = $child->behaviouralRecords()->create([
            'caregiver_id' => $caregiver->id,
            'observation_date' => '2026-11-08',
            'communication_score' => 8,
            'social_interaction_score' => 7,
            'engagement_level' => 8,
            'repetitive_behaviour_score' => 2,
            'session_duration_minutes' => 35,
            'success_rate' => 78.0,
            'notes' => 'CONFIDENTIAL_CAREGIVER_REFLECTION_DO_NOT_EXPOSE_TO_ADMIN',
            'ml_assessment_inputs' => [
                'avg_success_first_2' => 78.0,
                'age_years' => 4.0,
                'ados2_social_affect' => 7.0,
                'ados2_rrb' => 2.0,
                'cognitive_verbal_percentile' => 60.0,
                'cognitive_nonverbal_percentile' => 65.0,
                'cognitive_gca_percentile' => 62.0,
                'adaptive_composite_percentile' => 58.0,
                'num_current_services' => 2,
                'domain' => 'communication',
                'gender' => 'female',
                'support_level' => 'mild',
                'primary_domain' => 'social',
                'ados2_comparison_score' => 'mild',
            ],
        ]);

        $record->predictions()->create([
            'child_id' => $child->id,
            'model_used' => 'child_intervention_pipeline',
            'predicted_outcome' => '0',
            'confidence_score' => 0.85,
            'date_generated' => now(),
            'validated_by_clinician' => true,
            'clinician_notes' => 'CONFIDENTIAL_CLINICIAN_VALIDATION_NOTE_DO_NOT_EXPOSE_TO_ADMIN',
        ]);

        Http::fake([
            '*/health' => Http::response([
                'status' => 'healthy',
                'model_loaded' => true,
            ], 200),
        ]);

        $response = $this->actingAs($admin)->get(route('administrator.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Child &amp; Caseload Oversight', false);
        $response->assertSee('Record Completeness (Privacy-Safe)', false);
        $response->assertSee('Assessment Ready (1)', false);
        $response->assertSee('1 verified', false);
        $response->assertSee('Clinical notes &amp; raw scores restricted', false);

        // Ensure confidential clinical/caregiver notes are never rendered on the Administrator Dashboard
        $response->assertDontSee('CONFIDENTIAL_CAREGIVER_REFLECTION_DO_NOT_EXPOSE_TO_ADMIN', false);
        $response->assertDontSee('CONFIDENTIAL_CLINICIAN_VALIDATION_NOTE_DO_NOT_EXPOSE_TO_ADMIN', false);
    }
}

