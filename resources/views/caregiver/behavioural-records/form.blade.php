@php
    $isEditing = isset($record);

    $selectedChild = old(
        'child_id',
        $record->child_id ?? request('child_id')
    );

    $observationDate = old(
        'observation_date',
        isset($record) && $record->observation_date
            ? $record->observation_date->format('Y-m-d')
            : now()->format('Y-m-d')
    );
@endphp

<div class="space-y-8">

    {{-- Child and date --}}
    <div>
        <p class="eyebrow uppercase mb-1">
            Session Details
        </p>

        <h2 class="text-lg font-bold tracking-tight">
            Child and Activity Information
        </h2>

        <p class="mt-1 text-[13px] text-[var(--ink-soft)]">
            Choose your child, the date of the activity, and how long it lasted.
        </p>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-5 mt-5">

            {{-- Child --}}
            <div>
                <label for="child_id" class="block text-sm font-semibold mb-2">
                    Child <span class="text-red-500">*</span>
                </label>

                <select
                    id="child_id"
                    name="child_id"
                    required
                    class="w-full rounded-lg border border-[var(--line)] bg-white px-3 py-2.5 text-sm focus:border-[var(--ink)] focus:outline-none focus:ring-2 focus:ring-green-100"
                >
                    <option value="">Select child</option>

                    @foreach ($children as $child)
                        <option
                            value="{{ $child->id }}"
                            {{ (string) $selectedChild === (string) $child->id ? 'selected' : '' }}
                        >
                            {{ $child->first_name }}
                        </option>
                    @endforeach
                </select>

                @error('child_id')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Observation Date --}}
            <div>
                <label for="observation_date" class="block text-sm font-semibold mb-2">
                    Observation Date <span class="text-red-500">*</span>
                </label>

                <input
                    id="observation_date"
                    type="date"
                    name="observation_date"
                    value="{{ $observationDate }}"
                    max="{{ now()->format('Y-m-d') }}"
                    required
                    class="w-full rounded-lg border border-[var(--line)] bg-white px-3 py-2.5 text-sm focus:border-[var(--ink)] focus:outline-none focus:ring-2 focus:ring-green-100"
                >

                @error('observation_date')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Session Duration --}}
            <div>
                <label for="session_duration_minutes" class="block text-sm font-semibold mb-2">
                    Activity Length <span class="font-normal text-[var(--ink-soft)]">(minutes)</span>
                </label>

                <input
                    id="session_duration_minutes"
                    type="number"
                    name="session_duration_minutes"
                    value="{{ old('session_duration_minutes', $record->session_duration_minutes ?? '') }}"
                    min="1"
                    max="480"
                    placeholder="e.g. 15"
                    class="w-full rounded-lg border border-[var(--line)] bg-white px-3 py-2.5 text-sm focus:border-[var(--ink)] focus:outline-none focus:ring-2 focus:ring-green-100"
                >

                @error('session_duration_minutes')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </div>


    {{-- Objective Task Success & Prompts --}}
    <div class="border-t border-[var(--line)] pt-8">
        <p class="eyebrow uppercase mb-1">
            Objective Task Tracking
        </p>

        <h2 class="text-lg font-bold tracking-tight">
            Task Completion &amp; Prompts Needed
        </h2>

        <p class="mt-1 text-[13px] text-[var(--ink-soft)]">
            Record how often your child completed the activity (for example, picking the requested ball) and how many prompts it took.
        </p>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mt-5">
            <div>
                <label for="success_rate" class="block text-sm font-semibold mb-2">
                    Task Success Rate (%) <span class="text-red-500">*</span>
                </label>

                <input
                    id="success_rate"
                    type="number"
                    name="success_rate"
                    value="{{ old('success_rate', $record->success_rate ?? '') }}"
                    min="0"
                    max="100"
                    step="0.1"
                    required
                    placeholder="e.g. 60"
                    class="w-full rounded-lg border border-[var(--line)] bg-white px-3 py-2.5 text-sm focus:border-[var(--ink)] focus:outline-none focus:ring-2 focus:ring-green-100"
                >

                <p class="mt-1 text-xs text-[var(--ink-soft)]">
                    For example, 3 completed out of 5 tries = 60%.
                </p>

                @error('success_rate')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="prompts_required" class="block text-sm font-semibold mb-2">
                    How Many Prompts Did It Take?
                </label>

                <input
                    id="prompts_required"
                    type="number"
                    name="prompts_required"
                    value="{{ old('prompts_required', $record->prompts_required ?? '') }}"
                    min="0"
                    step="1"
                    placeholder="e.g. 2 (0 if done alone)"
                    class="w-full rounded-lg border border-[var(--line)] bg-white px-3 py-2.5 text-sm focus:border-[var(--ink)] focus:outline-none focus:ring-2 focus:ring-green-100"
                >

                <p class="mt-1 text-xs text-[var(--ink-soft)]">
                    Count each reminder you gave (verbal cue, pointing, or guiding their hand).
                </p>

                @error('prompts_required')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>
    </div>


    {{-- Behaviourally Anchored Everyday Ratings --}}
    <div class="border-t border-[var(--line)] pt-8">
        <p class="eyebrow uppercase mb-1">
            Everyday Behaviour Check-In
        </p>

        <h2 class="text-lg font-bold tracking-tight">
            What You Observed During the Activity
        </h2>

        <p class="mt-1 text-[13px] text-[var(--ink-soft)]">
            Pick the description that best matches what you actually saw during this activity.
        </p>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mt-5">

            {{-- Communication --}}
            <div>
                <label for="communication_score" class="block text-sm font-semibold mb-2">
                    How clearly did your child communicate? <span class="text-red-500">*</span>
                </label>

                <select
                    id="communication_score"
                    name="communication_score"
                    required
                    class="w-full rounded-lg border border-[var(--line)] bg-white px-3 py-2.5 text-sm focus:border-[var(--ink)] focus:outline-none focus:ring-2 focus:ring-green-100"
                >
                    <option value="">Choose what you observed...</option>
                    <option value="1" {{ old('communication_score', $record->communication_score ?? '') == 1 ? 'selected' : '' }}>1: Did not respond or show what they wanted</option>
                    <option value="2" {{ old('communication_score', $record->communication_score ?? '') == 2 ? 'selected' : '' }}>2: Used brief sounds/pulling or needed repeated help</option>
                    <option value="3" {{ old('communication_score', $record->communication_score ?? '') == 3 ? 'selected' : '' }}>3: Pointed, gestured, or used a word after 1 to 2 prompts</option>
                    <option value="4" {{ old('communication_score', $record->communication_score ?? '') == 4 ? 'selected' : '' }}>4: Communicated clearly with minimal reminders</option>
                    <option value="5" {{ old('communication_score', $record->communication_score ?? '') == 5 ? 'selected' : '' }}>5: Communicated independently throughout the task</option>
                </select>

                @error('communication_score')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Social Interaction --}}
            <div>
                <label for="social_interaction_score" class="block text-sm font-semibold mb-2">
                    How did your child interact with you? <span class="text-red-500">*</span>
                </label>

                <select
                    id="social_interaction_score"
                    name="social_interaction_score"
                    required
                    class="w-full rounded-lg border border-[var(--line)] bg-white px-3 py-2.5 text-sm focus:border-[var(--ink)] focus:outline-none focus:ring-2 focus:ring-green-100"
                >
                    <option value="">Choose what you observed...</option>
                    <option value="1" {{ old('social_interaction_score', $record->social_interaction_score ?? '') == 1 ? 'selected' : '' }}>1: Stayed on their own and avoided joining in</option>
                    <option value="2" {{ old('social_interaction_score', $record->social_interaction_score ?? '') == 2 ? 'selected' : '' }}>2: Noticed you briefly, then went back to solo play</option>
                    <option value="3" {{ old('social_interaction_score', $record->social_interaction_score ?? '') == 3 ? 'selected' : '' }}>3: Joined in for 1 to 2 turns when invited</option>
                    <option value="4" {{ old('social_interaction_score', $record->social_interaction_score ?? '') == 4 ? 'selected' : '' }}>4: Shared smiles and took several turns together</option>
                    <option value="5" {{ old('social_interaction_score', $record->social_interaction_score ?? '') == 5 ? 'selected' : '' }}>5: Stayed warmly connected and took turns easily</option>
                </select>

                @error('social_interaction_score')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Engagement --}}
            <div>
                <label for="engagement_level" class="block text-sm font-semibold mb-2">
                    How focused was your child on the activity? <span class="text-red-500">*</span>
                </label>

                <select
                    id="engagement_level"
                    name="engagement_level"
                    required
                    class="w-full rounded-lg border border-[var(--line)] bg-white px-3 py-2.5 text-sm focus:border-[var(--ink)] focus:outline-none focus:ring-2 focus:ring-green-100"
                >
                    <option value="">Choose what you observed...</option>
                    <option value="1" {{ old('engagement_level', $record->engagement_level ?? '') == 1 ? 'selected' : '' }}>1: Walked away or could not start the activity</option>
                    <option value="2" {{ old('engagement_level', $record->engagement_level ?? '') == 2 ? 'selected' : '' }}>2: Focused briefly (under 1 minute) before moving on</option>
                    <option value="3" {{ old('engagement_level', $record->engagement_level ?? '') == 3 ? 'selected' : '' }}>3: Stayed with the task with regular encouragement</option>
                    <option value="4" {{ old('engagement_level', $record->engagement_level ?? '') == 4 ? 'selected' : '' }}>4: Stayed focused for most of the activity</option>
                    <option value="5" {{ old('engagement_level', $record->engagement_level ?? '') == 5 ? 'selected' : '' }}>5: Stayed interested and participated start to finish</option>
                </select>

                @error('engagement_level')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Repetitive Behaviour --}}
            <div>
                <label for="repetitive_behaviour_score" class="block text-sm font-semibold mb-2">
                    Did repetitive habits interrupt the activity? <span class="text-red-500">*</span>
                </label>

                <select
                    id="repetitive_behaviour_score"
                    name="repetitive_behaviour_score"
                    required
                    class="w-full rounded-lg border border-[var(--line)] bg-white px-3 py-2.5 text-sm focus:border-[var(--ink)] focus:outline-none focus:ring-2 focus:ring-green-100"
                >
                    <option value="">Choose what you observed...</option>
                    <option value="1" {{ old('repetitive_behaviour_score', $record->repetitive_behaviour_score ?? '') == 1 ? 'selected' : '' }}>1: None observed during this activity</option>
                    <option value="2" {{ old('repetitive_behaviour_score', $record->repetitive_behaviour_score ?? '') == 2 ? 'selected' : '' }}>2: Happened briefly once, easy to guide back</option>
                    <option value="3" {{ old('repetitive_behaviour_score', $record->repetitive_behaviour_score ?? '') == 3 ? 'selected' : '' }}>3: Happened a few times, needed gentle redirection</option>
                    <option value="4" {{ old('repetitive_behaviour_score', $record->repetitive_behaviour_score ?? '') == 4 ? 'selected' : '' }}>4: Happened often and slowed down the activity</option>
                    <option value="5" {{ old('repetitive_behaviour_score', $record->repetitive_behaviour_score ?? '') == 5 ? 'selected' : '' }}>5: Very frequent, made it hard to finish the task</option>
                </select>

                @error('repetitive_behaviour_score')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            {{-- Eye Contact (optional) --}}
            <div class="md:col-span-2">
                <label for="eye_contact_rating" class="block text-sm font-semibold mb-2">
                    How often did your child look toward you or the object? <span class="font-normal text-[var(--ink-soft)]">(optional)</span>
                </label>

                <select
                    id="eye_contact_rating"
                    name="eye_contact_rating"
                    class="w-full rounded-lg border border-[var(--line)] bg-white px-3 py-2.5 text-sm focus:border-[var(--ink)] focus:outline-none focus:ring-2 focus:ring-green-100"
                >
                    <option value="">Not recorded</option>
                    <option value="1" {{ old('eye_contact_rating', $record->eye_contact_rating ?? '') == 1 ? 'selected' : '' }}>1: Did not look toward you or the object</option>
                    <option value="2" {{ old('eye_contact_rating', $record->eye_contact_rating ?? '') == 2 ? 'selected' : '' }}>2: Glanced briefly once</option>
                    <option value="3" {{ old('eye_contact_rating', $record->eye_contact_rating ?? '') == 3 ? 'selected' : '' }}>3: Looked toward you or the object when prompted</option>
                    <option value="4" {{ old('eye_contact_rating', $record->eye_contact_rating ?? '') == 4 ? 'selected' : '' }}>4: Looked regularly during shared moments</option>
                    <option value="5" {{ old('eye_contact_rating', $record->eye_contact_rating ?? '') == 5 ? 'selected' : '' }}>5: Looked comfortably and naturally throughout</option>
                </select>

                @error('eye_contact_rating')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

        </div>
    </div>


    {{-- Notes --}}
    <div class="border-t border-[var(--line)] pt-8">
        <label for="notes" class="block text-sm font-semibold mb-2">
            What Else Happened? <span class="font-normal text-[var(--ink-soft)]">(optional notes)</span>
        </label>

        <textarea
            id="notes"
            name="notes"
            rows="4"
            maxlength="2000"
            placeholder="Describe specific actions you saw (e.g. 'Picked the red ball on the 2nd try after I pointed to it')..."
            class="w-full rounded-lg border border-[var(--line)] bg-white px-3 py-3 text-sm focus:border-[var(--ink)] focus:outline-none focus:ring-2 focus:ring-green-100"
        >{{ old('notes', $record->notes ?? '') }}</textarea>

        @error('notes')
            <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
        @enderror

        <p class="mt-1 text-xs text-[var(--ink-soft)]">
            Maximum 2,000 characters.
        </p>
    </div>

</div>
