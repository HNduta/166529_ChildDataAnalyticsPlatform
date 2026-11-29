<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Observation Form · AutiSync</title>

    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        :root{
            --ink:#12735A;
            --ink-soft:#6f6a62;
            --line:#e6dfd4;
            --surface:#ffffff;
            --canvas:#faf6f0;
            --accent:#e8845c;
            --accent-soft:#f4b79c;
            --accent-tint:#fdf1ea;
        }

        html,body{
            font-family:'Inter',ui-sans-serif,system-ui,sans-serif;
            background:var(--canvas);
            color:var(--ink);
        }

        .eyebrow{
            font-size:11px;
            letter-spacing:.06em;
            color:var(--ink-soft);
            font-weight:600;
        }

        .scrollbar-thin::-webkit-scrollbar{
            width:6px;
        }

        .scrollbar-thin::-webkit-scrollbar-thumb{
            background:#e6dfd4;
            border-radius:999px;
        }

        .navlink{
            display:flex;
            align-items:center;
            gap:10px;
            padding:8px 12px;
            border-radius:8px;
            font-size:14px;
            color:#5b574f;
            font-weight:500;
        }

        .navlink:hover{
            background:#f3ede3;
            color:var(--ink);
        }

        .navlink.active{
            background:var(--ink);
            color:#fff;
        }

        button:focus-visible,
        a:focus-visible,
        input:focus-visible,
        select:focus-visible,
        textarea:focus-visible{
            outline:2px solid var(--ink);
            outline-offset:2px;
        }

        .field-label{
            display:block;
            font-size:13px;
            font-weight:600;
            color:var(--ink);
            margin-bottom:6px;
        }

        .field-input{
            width:100%;
            border:1px solid var(--line);
            border-radius:10px;
            padding:10px 12px 10px 38px;
            font-size:14px;
            background:#fff;
            color:var(--ink);
            outline:none;
            transition:border-color .2s ease, box-shadow .2s ease;
        }

        .field-input:focus{
            border-color:var(--ink);
            box-shadow:0 0 0 2px rgba(18,115,90,.12);
        }

        .field-input::placeholder{
            color:#a89f93;
        }

        .field-icon{
            position:absolute;
            left:12px;
            top:50%;
            transform:translateY(-50%);
            color:var(--ink-soft);
            pointer-events:none;
        }

        select.field-input{
            appearance:none;
            background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='16' height='16' fill='none' stroke='%236f6a62' stroke-width='2' viewBox='0 0 24 24'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");
            background-repeat:no-repeat;
            background-position:right 12px center;
            padding-right:36px;
        }

        textarea.field-input{
            resize:vertical;
            padding-left:12px;
        }
    </style>
</head>

<body class="min-h-screen">

    @php
        $isEditing = isset($record) && $record !== null;

        $formAction = $isEditing
            ? route('behavioural-records.update', $record)
            : route('behavioural-records.store');

        $formMethod = $isEditing ? 'PUT' : 'POST';
    @endphp

    <div class="flex min-h-screen">

        {{-- ============================= SIDEBAR ============================= --}}
        <aside class="hidden lg:flex lg:flex-col w-64 shrink-0 bg-white border-r border-[var(--line)] h-screen sticky top-0 overflow-y-auto scrollbar-thin">

            <div class="flex items-center gap-2 px-5 h-16 border-b border-[var(--line)]">
                <div class="w-8 h-8 rounded-lg bg-[var(--ink)] flex items-center justify-center text-white text-sm font-bold">
                    A
                </div>

                <div class="leading-tight">
                    <p class="text-[15px] font-bold tracking-tight">AutiSync</p>
                    <p class="text-[10px] tracking-[.12em] text-[var(--ink-soft)] font-semibold">
                        ANALYTICS
                    </p>
                </div>
            </div>

            <nav class="px-3 py-5 space-y-6 flex-1">

                <div>
                    <p class="eyebrow px-3 mb-2 uppercase">Caregiver</p>

                    <div class="space-y-1">

                        <a href="{{ url('/caregiver/dashboard') }}" class="navlink">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <rect x="3" y="3" width="7" height="7" rx="1.5"/>
                                <rect x="14" y="3" width="7" height="7" rx="1.5"/>
                                <rect x="3" y="14" width="7" height="7" rx="1.5"/>
                                <rect x="14" y="14" width="7" height="7" rx="1.5"/>
                            </svg>
                            Dashboard
                        </a>

                        <a href="{{ route('children.index') }}" class="navlink">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <circle cx="12" cy="8" r="4"/>
                                <path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>
                            </svg>
                            Child Profile
                        </a>

                    </div>
                </div>

                <div>
                    <p class="eyebrow px-3 mb-2 uppercase">Behavior</p>

                    <div class="space-y-1">

                        <a href="{{ route('behavioural-records.create') }}" class="navlink active">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path d="M7 3h7l5 5v13a1 1 0 01-1 1H7a1 1 0 01-1-1V4a1 1 0 011-1z"/>
                                <path d="M9 12h6M9 16h6"/>
                            </svg>
                            Observation Form
                        </a>

                        <a href="{{ route('behavioural-records.index') }}" class="navlink">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path d="M4 19V6M10 19V10M16 19V4M22 19V13"/>
                            </svg>
                            Records
                        </a>

                    </div>
                </div>



                <div>
                    <p class="eyebrow px-3 mb-2 uppercase">Support</p>

                    <div class="space-y-1">

                        <a href="{{ route('caregiver.recommendations') }}" class="navlink">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path d="M20.8 4.6a5.5 5.5 0 00-7.8 0L12 5.6l-1-1a5.5 5.5 0 10-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 000-7.8z"/>
                            </svg>
                            Recommendations
                        </a>

                    </div>
                </div>

                <div>
                    <p class="eyebrow px-3 mb-2 uppercase">Account Settings</p>
                    <div class="space-y-1">
                        <a href="{{ route('profile.edit') }}" class="navlink">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>
                            Profile &amp; Picture
                        </a>
                    </div>
                </div>

            </nav>
        </aside>


        {{-- ============================= MAIN ============================= --}}
        <div class="flex-1 min-w-0">

            {{-- Topbar --}}
            <header class="min-h-16 flex items-center gap-4 px-4 sm:px-8 py-2 border-b border-[var(--line)] bg-white sticky top-0 z-10">

                <div class="flex items-center gap-3">

                    <a
                        href="{{ route('caregiver.dashboard') }}"
                        class="text-[13px] font-semibold text-[var(--accent)] hover:underline transition whitespace-nowrap"
                    >
                        ← Dashboard
                    </a>

                    <span class="text-[var(--line)]">|</span>

                    <span class="text-sm font-bold text-[var(--ink)] whitespace-nowrap">
                        Record Observation
                    </span>

                </div>

                <div class="hidden md:block flex-1 max-w-md ml-2">

                    <label class="relative block">

                        <svg class="w-4 h-4 absolute left-3 top-1/2 -translate-y-1/2 text-[var(--ink-soft)]"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="2"
                             viewBox="0 0 24 24"
                             aria-hidden="true">
                            <circle cx="11" cy="11" r="7"/>
                            <path d="M21 21l-4.3-4.3"/>
                        </svg>

                        <input
                            type="text"
                            placeholder="Search records..."
                            disabled
                            class="w-full bg-[var(--canvas)] border border-[var(--line)] rounded-lg pl-9 pr-3 py-2 text-sm placeholder:text-[var(--ink-soft)] focus:outline-none"
                        >

                    </label>

                </div>

                <div class="ml-auto flex items-center gap-3">

                    <button
                        type="button"
                        class="relative w-9 h-9 rounded-lg border border-[var(--line)] flex items-center justify-center"
                        aria-label="Notifications"
                    >
                        <svg class="w-4 h-4"
                             fill="none"
                             stroke="currentColor"
                             stroke-width="2"
                             viewBox="0 0 24 24"
                             aria-hidden="true">
                            <path d="M6 8a6 6 0 1112 0c0 5 2 6 2 6H4s2-1 2-6z"/>
                            <path d="M10 21a2 2 0 004 0"/>
                        </svg>
                    </button>

                    <a href="{{ route('profile.edit') }}" class="flex items-center gap-2.5 hover:opacity-90 transition" title="Profile Settings">
                        @php
                            $userAvatarUrl = auth()->user()?->profilePictureUrl();
                        @endphp
                        <div class="w-8 h-8 rounded-full bg-[var(--canvas)] border border-[var(--line)] flex items-center justify-center text-xs font-semibold overflow-hidden">
                            @if ($userAvatarUrl)
                                <img src="{{ $userAvatarUrl }}" alt="{{ auth()->user()->name }}" class="w-full h-full object-cover">
                            @else
                                {{ auth()->user()->initials() }}
                            @endif
                        </div>

                        <div class="hidden sm:block leading-tight">

                            <p class="text-[13px] font-semibold">
                                {{ auth()->user()->name }}
                            </p>

                            <p class="text-[11px] text-[var(--ink-soft)]">
                                {{ ucfirst(auth()->user()->role) }}
                            </p>

                        </div>

                    </a>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf

                        <button
                            type="submit"
                            class="text-[13px] font-semibold text-[var(--accent)] hover:underline transition whitespace-nowrap"
                        >
                            Logout
                        </button>
                    </form>

                </div>

            </header>


            {{-- Main Content --}}
            <main class="px-4 sm:px-8 py-8">

                <div class="max-w-6xl mx-auto">

                    <div class="mb-6 pb-6 border-b border-[var(--line)]">

                        <p class="flex items-center gap-2 text-[11px] uppercase tracking-[0.12em] font-semibold text-[var(--ink-soft)] mb-2">

                            <svg class="w-3.5 h-3.5"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="2"
                                 viewBox="0 0 24 24"
                                 aria-hidden="true">
                                <path d="M7 3h7l5 5v13a1 1 0 01-1 1H7a1 1 0 01-1-1V4a1 1 0 011-1z"/>
                                <path d="M9 12h6M9 16h6"/>
                            </svg>

                            Session Documentation

                        </p>

                        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[var(--ink)]">
                            Behavioural Observation Form
                        </h1>

                        <p class="mt-2 text-sm text-[var(--ink-soft)] max-w-2xl">
                            @if ($isEditing)
                                Review and update the recorded information for this session. Keeping observations accurate helps track your child's unique growth and tailor insights directly for them.
                            @else
                                Record how your child did during today’s session. Every entry helps track their unique growth and tailor insights directly for them.
                            @endif
                        </p>

                    </div>


                    {{-- Section jump links (anchors only) --}}
                    <nav
                        class="bg-white border border-[var(--line)] rounded-xl mb-6 flex items-center overflow-x-auto"
                        aria-label="Form sections"
                    >
                        <a href="#session-details"
                           class="flex-1 text-center px-6 py-3 text-sm font-semibold text-[var(--ink-soft)] hover:text-[var(--accent)] whitespace-nowrap">
                            Session
                        </a>

                        <a href="#success-rate-section"
                           class="flex-1 text-center px-6 py-3 text-sm font-semibold text-[var(--ink-soft)] hover:text-[var(--accent)] whitespace-nowrap">
                            Activity &amp; Tries
                        </a>

                        <a href="#additional-metrics"
                           class="flex-1 text-center px-6 py-3 text-sm font-semibold text-[var(--ink-soft)] hover:text-[var(--accent)] whitespace-nowrap">
                            What You Saw
                        </a>

                        <a href="#notes-section"
                           class="flex-1 text-center px-6 py-3 text-sm font-semibold text-[var(--ink-soft)] hover:text-[var(--accent)] whitespace-nowrap">
                            Notes
                        </a>
                    </nav>


                    {{-- Validation Errors --}}
                    @if ($errors->any())

                        <div class="mb-6 rounded-xl border border-red-200 bg-red-50 p-4">

                            <p class="text-sm font-semibold text-red-700 mb-2">
                                Please correct the following errors:
                            </p>

                            <ul class="list-disc list-inside text-sm text-red-600 space-y-1">

                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach

                            </ul>

                        </div>

                    @endif


                    <div class="grid grid-cols-1 xl:grid-cols-[1fr_320px] gap-6 items-start">

                        {{-- ===================== FORM ===================== --}}
                        <form
                            id="observation-form"
                            method="POST"
                            action="{{ $formAction }}"
                            class="space-y-6"
                        >

                            @csrf

                            @if ($isEditing)
                                @method('PUT')
                            @endif


                            {{-- ----- Session Details ----- --}}
                            <section
                                id="session-details"
                                class="bg-white border border-[var(--line)] rounded-2xl scroll-mt-24"
                            >

                                <div class="px-5 sm:px-7 pt-5 sm:pt-6 pb-4 border-b border-[var(--line)]">

                                    <div class="flex items-center gap-2.5">

                                        <span class="w-8 h-8 rounded-lg bg-[var(--accent-tint)] border border-[var(--accent-soft)] text-[var(--accent)] flex items-center justify-center">

                                            <svg class="w-4 h-4"
                                                 fill="none"
                                                 stroke="currentColor"
                                                 stroke-width="2"
                                                 viewBox="0 0 24 24"
                                                 aria-hidden="true">
                                                <rect x="3" y="4" width="18" height="17" rx="2"/>
                                                <path d="M3 9h18M8 3v4M16 3v4"/>
                                            </svg>

                                        </span>

                                        <h2 class="text-lg font-bold tracking-tight text-[var(--ink)]">
                                            Session Details
                                        </h2>

                                    </div>

                                    <p class="text-[12.5px] text-[var(--ink-soft)] mt-1.5">
                                        Who this observation is about and when it happened.
                                    </p>

                                </div>


                                <div class="p-5 sm:p-7">

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">

                                        {{-- Child --}}
                                        <div class="sm:col-span-2">

                                            <label for="child_id" class="field-label">
                                                Child
                                            </label>

                                            <div class="relative">

                                                <svg class="w-4 h-4 field-icon"
                                                     fill="none"
                                                     stroke="currentColor"
                                                     stroke-width="2"
                                                     viewBox="0 0 24 24"
                                                     aria-hidden="true">
                                                    <circle cx="12" cy="8" r="4"/>
                                                    <path d="M4 21c0-4 4-6 8-6s8 2 8 6"/>
                                                </svg>

                                                <select
                                                    id="child_id"
                                                    name="child_id"
                                                    required
                                                    class="field-input"
                                                >

                                                    <option value="">
                                                        Select child
                                                    </option>

                                                    @foreach ($children as $child)

                                                        <option
                                                            value="{{ $child->id }}"
                                                            data-name="{{ $child->first_name }}"
                                                            data-age="{{ $child->age_in_months }}"
                                                            {{ (string) old('child_id', $isEditing ? $record->child_id : request('child_id', '')) === (string) $child->id ? 'selected' : '' }}
                                                        >
                                                            {{ $child->first_name }}: {{ $child->age_in_months }} months
                                                        </option>

                                                    @endforeach

                                                </select>

                                            </div>


                                            @if ($children->isEmpty())

                                                <p class="mt-2 text-sm text-[var(--ink-soft)]">

                                                    You do not have any child profiles yet.

                                                    <a
                                                        href="{{ route('children.create') }}"
                                                        class="font-semibold text-[var(--accent)] underline"
                                                    >
                                                        Add a child profile first.
                                                    </a>

                                                </p>

                                            @endif

                                        </div>


                                        {{-- Observation Date --}}
                                        <div>

                                            <label for="observation_date" class="field-label">
                                                Observation Date <span class="text-red-500">*</span>
                                            </label>

                                            <div class="relative">

                                                <svg class="w-4 h-4 field-icon"
                                                     fill="none"
                                                     stroke="currentColor"
                                                     stroke-width="2"
                                                     viewBox="0 0 24 24"
                                                     aria-hidden="true">
                                                    <rect x="3" y="4" width="18" height="17" rx="2"/>
                                                    <path d="M3 9h18M8 3v4M16 3v4"/>
                                                </svg>

                                                <input
                                                    type="date"
                                                    id="observation_date"
                                                    name="observation_date"
                                                    value="{{ old(
                                                        'observation_date',
                                                        $isEditing && $record->observation_date
                                                            ? $record->observation_date->format('Y-m-d')
                                                            : now()->format('Y-m-d')
                                                    ) }}"
                                                    max="{{ now()->format('Y-m-d') }}"
                                                    required
                                                    class="field-input"
                                                >

                                            </div>

                                        </div>


                                        {{-- Session Duration --}}
                                        <div>

                                            <label for="session_duration_minutes" class="field-label">
                                                How Long Did the Activity Last?
                                                <span class="font-normal text-[var(--ink-soft)]">
                                                    (optional)
                                                </span>
                                            </label>

                                            <div class="flex items-center gap-3">

                                                <div class="relative flex-1">

                                                    <svg class="w-4 h-4 field-icon"
                                                         fill="none"
                                                         stroke="currentColor"
                                                         stroke-width="2"
                                                         viewBox="0 0 24 24"
                                                         aria-hidden="true">
                                                        <circle cx="12" cy="12" r="9"/>
                                                        <path d="M12 7v5l3 2"/>
                                                    </svg>

                                                    <input
                                                        type="number"
                                                        id="session_duration_minutes"
                                                        name="session_duration_minutes"
                                                        value="{{ old('session_duration_minutes', $isEditing ? $record->session_duration_minutes : '') }}"
                                                        min="1"
                                                        max="480"
                                                        placeholder="e.g. 15"
                                                        class="field-input"
                                                    >

                                                </div>

                                                <span class="text-sm text-[var(--ink-soft)] whitespace-nowrap">
                                                    minutes
                                                </span>

                                            </div>

                                        </div>

                                    </div>

                                </div>

                            </section>


                            {{-- ----- Objective Task, Attempts & Prompts ----- --}}
                            <section
                                id="success-rate-section"
                                class="border border-[var(--accent-soft)] rounded-2xl p-5 sm:p-7 bg-[var(--accent-tint)] scroll-mt-24 space-y-5"
                            >

                                <div>
                                    <div class="flex items-center gap-2.5">
                                        <span class="w-8 h-8 rounded-lg bg-white border border-[var(--accent-soft)] text-[var(--accent)] flex items-center justify-center shrink-0">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                                                <circle cx="12" cy="12" r="9"/>
                                                <circle cx="12" cy="12" r="4"/>
                                                <circle cx="12" cy="12" r=".5"/>
                                            </svg>
                                        </span>
                                        <div>
                                            <h2 class="text-lg font-bold tracking-tight text-[var(--ink)]">
                                                What Did Your Child Do Today?
                                            </h2>
                                            <p class="text-[12.5px] text-[var(--ink-soft)]">
                                                Record what actually happened during a specific home task: such as picking a requested ball, pointing to a snack, or following a simple step.
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                {{-- Observable Activity / Task --}}
                                <div>
                                    <label for="activity_task" class="field-label">
                                        Specific Task Practised
                                        <span class="font-normal text-[var(--ink-soft)]">(optional, e.g. picking the red ball when asked)</span>
                                    </label>
                                    <div class="flex flex-wrap gap-1.5 mb-2.5">
                                        <button type="button" onclick="setActivityTask('Picked the requested ball or toy from a choice of items')" class="text-[11px] font-semibold bg-white border border-[var(--accent-soft)] hover:border-[var(--ink)] text-[var(--ink)] px-2.5 py-1 rounded-full transition">
                                            + Picked a specific ball/toy
                                        </button>
                                        <button type="button" onclick="setActivityTask('Pointed to or asked for a preferred snack or drink')" class="text-[11px] font-semibold bg-white border border-[var(--accent-soft)] hover:border-[var(--ink)] text-[var(--ink)] px-2.5 py-1 rounded-full transition">
                                            + Requested a snack
                                        </button>
                                        <button type="button" onclick="setActivityTask('Responded when their name was called')" class="text-[11px] font-semibold bg-white border border-[var(--accent-soft)] hover:border-[var(--ink)] text-[var(--ink)] px-2.5 py-1 rounded-full transition">
                                            + Responded to name
                                        </button>
                                        <button type="button" onclick="setActivityTask('Followed a 1-step daily routine (e.g. washing hands or putting away toys)')" class="text-[11px] font-semibold bg-white border border-[var(--accent-soft)] hover:border-[var(--ink)] text-[var(--ink)] px-2.5 py-1 rounded-full transition">
                                            + 1-step daily routine
                                        </button>
                                        <button type="button" onclick="setActivityTask('Took turns rolling a ball or stacking blocks together')" class="text-[11px] font-semibold bg-white border border-[var(--accent-soft)] hover:border-[var(--ink)] text-[var(--ink)] px-2.5 py-1 rounded-full transition">
                                            + Turn-taking game
                                        </button>
                                    </div>
                                    <input
                                        type="text"
                                        id="activity_task"
                                        name="activity_task"
                                        value="{{ old('activity_task') }}"
                                        maxlength="200"
                                        placeholder="e.g. Picked the blue ball from 3 toys when asked"
                                        class="field-input !pl-3.5"
                                    >
                                </div>

                                {{-- Objective Attempt Counter -> Auto-calculates Task Success Rate --}}
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2 border-t border-[var(--accent-soft)]/70">
                                    <div>
                                        <label for="successful_attempts" class="field-label">
                                            Times Completed
                                        </label>
                                        <input
                                            type="number"
                                            id="successful_attempts"
                                            name="successful_attempts"
                                            value="{{ old('successful_attempts') }}"
                                            min="0"
                                            max="100"
                                            step="1"
                                            placeholder="e.g. 3"
                                            class="field-input !pl-3.5"
                                        >
                                        <p class="mt-1 text-[11px] text-[var(--ink-soft)]">How many times your child did it</p>
                                    </div>

                                    <div>
                                        <label for="total_attempts" class="field-label">
                                            Total Tries Given
                                        </label>
                                        <input
                                            type="number"
                                            id="total_attempts"
                                            name="total_attempts"
                                            value="{{ old('total_attempts') }}"
                                            min="1"
                                            max="100"
                                            step="1"
                                            placeholder="e.g. 5"
                                            class="field-input !pl-3.5"
                                        >
                                        <p class="mt-1 text-[11px] text-[var(--ink-soft)]">How many times you asked</p>
                                    </div>

                                    <div>
                                        <label for="success_rate" class="field-label">
                                            Task Success Rate (%) <span class="text-red-500">*</span>
                                        </label>
                                        <div class="flex items-center gap-2">
                                            <input
                                                type="number"
                                                id="success_rate"
                                                name="success_rate"
                                                value="{{ old('success_rate', $isEditing ? $record->success_rate : '') }}"
                                                min="0"
                                                max="100"
                                                step="0.1"
                                                required
                                                placeholder="e.g. 60"
                                                class="field-input !pl-3.5"
                                            >
                                            <span class="text-sm font-semibold text-[var(--ink)]">%</span>
                                        </div>
                                        <p class="mt-1 text-[11px] text-[var(--ink-soft)]">Auto-filled from tries, or enter % directly</p>
                                    </div>
                                </div>

                                {{-- Objective Prompts Needed --}}
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2 border-t border-[var(--accent-soft)]/70">
                                    <div>
                                        <label for="prompts_required" class="field-label">
                                            How Many Prompts Did It Take?
                                        </label>
                                        <input
                                            type="number"
                                            id="prompts_required"
                                            name="prompts_required"
                                            value="{{ old('prompts_required', $isEditing ? $record->prompts_required : '') }}"
                                            min="0"
                                            step="1"
                                            placeholder="e.g. 2 (enter 0 if done alone)"
                                            class="field-input !pl-3.5"
                                        >
                                        <p class="mt-1 text-[11px] text-[var(--ink-soft)]">
                                            Count each reminder you gave (repeating the request, pointing, or guiding their hand).
                                        </p>
                                    </div>

                                    <div>
                                        <label for="prompt_type" class="field-label">
                                            Main Type of Help Needed
                                            <span class="font-normal text-[var(--ink-soft)]">(optional)</span>
                                        </label>
                                        <select
                                            id="prompt_type"
                                            name="prompt_type"
                                            class="field-input !pl-3.5"
                                        >
                                            <option value="">Choose what helped most...</option>
                                            <option value="No help needed (independent)" {{ old('prompt_type') === 'No help needed (independent)' ? 'selected' : '' }}>No help needed (did it on their own)</option>
                                            <option value="Verbal reminder (saying it again)" {{ old('prompt_type') === 'Verbal reminder (saying it again)' ? 'selected' : '' }}>Verbal reminder (repeating the instruction)</option>
                                            <option value="Pointing or showing (visual/gesture cue)" {{ old('prompt_type') === 'Pointing or showing (visual/gesture cue)' ? 'selected' : '' }}>Pointing or showing (e.g. pointing to the ball)</option>
                                            <option value="Gentle hand-over-hand guidance" {{ old('prompt_type') === 'Gentle hand-over-hand guidance' ? 'selected' : '' }}>Gentle hand-over-hand guidance</option>
                                        </select>
                                        <p class="mt-1 text-[11px] text-[var(--ink-soft)]">
                                            Helps your clinician see whether your child is becoming more independent.
                                        </p>
                                    </div>
                                </div>

                            </section>


                            {{-- ----- Everyday Behaviour Check-In (Objective 1–5 Anchors) ----- --}}
                            <section
                                id="additional-metrics"
                                class="bg-white border border-[var(--line)] rounded-2xl scroll-mt-24"
                            >

                                <div class="px-5 sm:px-7 pt-5 sm:pt-6 pb-4 border-b border-[var(--line)]">

                                    <div class="flex items-center gap-2.5">

                                        <span class="w-8 h-8 rounded-lg bg-[var(--accent-tint)] border border-[var(--accent-soft)] text-[var(--accent)] flex items-center justify-center">

                                            <svg class="w-4 h-4"
                                                 fill="none"
                                                 stroke="currentColor"
                                                 stroke-width="2"
                                                 viewBox="0 0 24 24"
                                                 aria-hidden="true">
                                                <path d="M4 19V6M10 19V10M16 19V4M22 19V13"/>
                                            </svg>

                                        </span>

                                        <h2 class="text-lg font-bold tracking-tight text-[var(--ink)]">
                                            What You Observed During the Activity
                                        </h2>

                                    </div>

                                    <p class="text-[12.5px] text-[var(--ink-soft)] mt-1.5">
                                        Pick the statement that best matches what you actually saw today; no guesswork needed.
                                    </p>

                                </div>


                                <div class="p-5 sm:p-7">

                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">

                                        {{-- Communication --}}
                                        <div>
                                            <label for="communication_score" class="field-label">
                                                How clearly did your child communicate? <span class="text-red-500">*</span>
                                            </label>
                                            <select
                                                id="communication_score"
                                                name="communication_score"
                                                required
                                                class="field-input !pl-3.5"
                                            >
                                                <option value="">Choose what you observed...</option>
                                                <option value="1" {{ old('communication_score', $isEditing ? $record->communication_score : '') == 1 ? 'selected' : '' }}>1: Did not respond or show what they wanted</option>
                                                <option value="2" {{ old('communication_score', $isEditing ? $record->communication_score : '') == 2 ? 'selected' : '' }}>2: Used brief sounds/pulling or needed repeated help</option>
                                                <option value="3" {{ old('communication_score', $isEditing ? $record->communication_score : '') == 3 ? 'selected' : '' }}>3: Pointed, gestured, or used a word after 1 to 2 prompts</option>
                                                <option value="4" {{ old('communication_score', $isEditing ? $record->communication_score : '') == 4 ? 'selected' : '' }}>4: Communicated clearly with minimal reminders</option>
                                                <option value="5" {{ old('communication_score', $isEditing ? $record->communication_score : '') == 5 ? 'selected' : '' }}>5: Communicated independently throughout the task</option>
                                            </select>
                                        </div>

                                        {{-- Social Interaction --}}
                                        <div>
                                            <label for="social_interaction_score" class="field-label">
                                                How did your child interact with you? <span class="text-red-500">*</span>
                                            </label>
                                            <select
                                                id="social_interaction_score"
                                                name="social_interaction_score"
                                                required
                                                class="field-input !pl-3.5"
                                            >
                                                <option value="">Choose what you observed...</option>
                                                <option value="1" {{ old('social_interaction_score', $isEditing ? $record->social_interaction_score : '') == 1 ? 'selected' : '' }}>1: Stayed on their own and avoided joining in</option>
                                                <option value="2" {{ old('social_interaction_score', $isEditing ? $record->social_interaction_score : '') == 2 ? 'selected' : '' }}>2: Noticed you briefly, then went back to solo play</option>
                                                <option value="3" {{ old('social_interaction_score', $isEditing ? $record->social_interaction_score : '') == 3 ? 'selected' : '' }}>3: Joined in for 1 to 2 turns when invited</option>
                                                <option value="4" {{ old('social_interaction_score', $isEditing ? $record->social_interaction_score : '') == 4 ? 'selected' : '' }}>4: Shared smiles and took several turns together</option>
                                                <option value="5" {{ old('social_interaction_score', $isEditing ? $record->social_interaction_score : '') == 5 ? 'selected' : '' }}>5: Stayed warmly connected and took turns easily</option>
                                            </select>
                                        </div>

                                        {{-- Engagement Level --}}
                                        <div>
                                            <label for="engagement_level" class="field-label">
                                                How focused was your child on the activity? <span class="text-red-500">*</span>
                                            </label>
                                            <select
                                                id="engagement_level"
                                                name="engagement_level"
                                                required
                                                class="field-input !pl-3.5"
                                            >
                                                <option value="">Choose what you observed...</option>
                                                <option value="1" {{ old('engagement_level', $isEditing ? $record->engagement_level : '') == 1 ? 'selected' : '' }}>1: Walked away or could not start the activity</option>
                                                <option value="2" {{ old('engagement_level', $isEditing ? $record->engagement_level : '') == 2 ? 'selected' : '' }}>2: Focused briefly (under 1 minute) before moving on</option>
                                                <option value="3" {{ old('engagement_level', $isEditing ? $record->engagement_level : '') == 3 ? 'selected' : '' }}>3: Stayed with the task with regular encouragement</option>
                                                <option value="4" {{ old('engagement_level', $isEditing ? $record->engagement_level : '') == 4 ? 'selected' : '' }}>4: Stayed focused for most of the activity</option>
                                                <option value="5" {{ old('engagement_level', $isEditing ? $record->engagement_level : '') == 5 ? 'selected' : '' }}>5: Stayed interested and participated start to finish</option>
                                            </select>
                                        </div>

                                        {{-- Repetitive Behaviour --}}
                                        <div>
                                            <label for="repetitive_behaviour_score" class="field-label">
                                                Did repetitive habits interrupt the activity? <span class="text-red-500">*</span>
                                            </label>
                                            <select
                                                id="repetitive_behaviour_score"
                                                name="repetitive_behaviour_score"
                                                required
                                                class="field-input !pl-3.5"
                                            >
                                                <option value="">Choose what you observed...</option>
                                                <option value="1" {{ old('repetitive_behaviour_score', $isEditing ? $record->repetitive_behaviour_score : '') == 1 ? 'selected' : '' }}>1: None observed during this activity</option>
                                                <option value="2" {{ old('repetitive_behaviour_score', $isEditing ? $record->repetitive_behaviour_score : '') == 2 ? 'selected' : '' }}>2: Happened briefly once, easy to guide back</option>
                                                <option value="3" {{ old('repetitive_behaviour_score', $isEditing ? $record->repetitive_behaviour_score : '') == 3 ? 'selected' : '' }}>3: Happened a few times, needed gentle redirection</option>
                                                <option value="4" {{ old('repetitive_behaviour_score', $isEditing ? $record->repetitive_behaviour_score : '') == 4 ? 'selected' : '' }}>4: Happened often and slowed down the activity</option>
                                                <option value="5" {{ old('repetitive_behaviour_score', $isEditing ? $record->repetitive_behaviour_score : '') == 5 ? 'selected' : '' }}>5: Very frequent, made it hard to finish the task</option>
                                            </select>
                                        </div>

                                        {{-- Eye Contact Rating (optional) --}}
                                        <div class="sm:col-span-2">
                                            <label for="eye_contact_rating" class="field-label">
                                                How often did your child look toward you or the object?
                                                <span class="font-normal text-[var(--ink-soft)]">(optional)</span>
                                            </label>
                                            <select
                                                id="eye_contact_rating"
                                                name="eye_contact_rating"
                                                class="field-input !pl-3.5"
                                            >
                                                <option value="">Not recorded</option>
                                                <option value="1" {{ old('eye_contact_rating', $isEditing ? $record->eye_contact_rating : '') == 1 ? 'selected' : '' }}>1: Did not look toward you or the object</option>
                                                <option value="2" {{ old('eye_contact_rating', $isEditing ? $record->eye_contact_rating : '') == 2 ? 'selected' : '' }}>2: Glanced briefly once</option>
                                                <option value="3" {{ old('eye_contact_rating', $isEditing ? $record->eye_contact_rating : '') == 3 ? 'selected' : '' }}>3: Looked toward you or the object when prompted</option>
                                                <option value="4" {{ old('eye_contact_rating', $isEditing ? $record->eye_contact_rating : '') == 4 ? 'selected' : '' }}>4: Looked regularly during shared moments</option>
                                                <option value="5" {{ old('eye_contact_rating', $isEditing ? $record->eye_contact_rating : '') == 5 ? 'selected' : '' }}>5: Looked comfortably and naturally throughout</option>
                                            </select>
                                        </div>

                                    </div>

                                </div>

                            </section>


                            {{-- ----- Notes ----- --}}
                            <section
                                id="notes-section"
                                class="bg-white border border-[var(--line)] rounded-2xl scroll-mt-24"
                            >

                                <div class="px-5 sm:px-7 pt-5 sm:pt-6 pb-4 border-b border-[var(--line)]">

                                    <div class="flex items-center gap-2.5">

                                        <span class="w-8 h-8 rounded-lg bg-[var(--accent-tint)] border border-[var(--accent-soft)] text-[var(--accent)] flex items-center justify-center">

                                            <svg class="w-4 h-4"
                                                 fill="none"
                                                 stroke="currentColor"
                                                 stroke-width="2"
                                                 viewBox="0 0 24 24"
                                                 aria-hidden="true">
                                                <path d="M7 3h7l5 5v13a1 1 0 01-1 1H7a1 1 0 01-1-1V4a1 1 0 011-1z"/>
                                                <path d="M9 12h6M9 16h6"/>
                                            </svg>

                                        </span>

                                        <h2 class="text-lg font-bold tracking-tight text-[var(--ink)]">

                                            <label for="notes">
                                                Notes
                                                <span class="text-[13px] font-normal text-[var(--ink-soft)]">
                                                    (optional)
                                                </span>
                                            </label>

                                        </h2>

                                    </div>

                                </div>


                                <div class="p-5 sm:p-7">

                                    <textarea
                                        id="notes"
                                        name="notes"
                                        rows="5"
                                        maxlength="2000"
                                        placeholder="Add any relevant observations about the session..."
                                        class="field-input"
                                    >{{ old('notes', $isEditing ? $record->notes : '') }}</textarea>

                                </div>

                            </section>


                            {{-- Actions --}}
                            <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-between gap-3 pt-1">

                                <a
                                    href="{{ route('behavioural-records.index') }}"
                                    class="inline-flex items-center justify-center px-4 py-2.5 rounded-lg border border-[var(--accent-soft)] bg-white text-sm font-semibold text-[var(--accent)] hover:bg-[var(--accent-tint)] transition"
                                >
                                    Cancel
                                </a>

                                <button
                                    type="submit"
                                    @disabled($children->isEmpty())
                                    class="inline-flex items-center justify-center px-5 py-2.5 rounded-lg bg-[var(--ink)] text-white text-sm font-semibold hover:opacity-90 transition disabled:opacity-50 disabled:cursor-not-allowed"
                                >
                                    {{ $isEditing ? 'Update Observation' : 'Save Observation' }}
                                </button>

                            </div>

                        </form>


                        {{-- ===================== SIDE COLUMN ===================== --}}
                        <div class="space-y-5">

                            {{-- Selected child snapshot --}}
                            <div
                                id="child-snapshot"
                                class="bg-white border border-[var(--line)] rounded-2xl p-5"
                            >

                                <div class="flex items-center gap-3">

                                    <div
                                        class="w-11 h-11 rounded-full bg-[var(--accent-tint)] border border-[var(--accent-soft)] text-[var(--accent)] flex items-center justify-center text-sm font-bold"
                                        id="child-snapshot-avatar"
                                    >
                                        ?
                                    </div>

                                    <div>

                                        <p
                                            class="text-sm font-bold text-[var(--ink)]"
                                            id="child-snapshot-name"
                                        >
                                            No child selected
                                        </p>

                                        <p
                                            class="text-[12px] text-[var(--ink-soft)]"
                                            id="child-snapshot-age"
                                        >
                                            Choose a child above
                                        </p>

                                    </div>

                                </div>

                            </div>


                            {{-- Why everyday details help --}}
                            <div class="bg-white border border-[var(--accent-soft)] rounded-2xl p-5 flex gap-3">

                                <span class="w-9 h-9 shrink-0 rounded-lg bg-[var(--accent-tint)] border border-[var(--accent-soft)] text-[var(--accent)] flex items-center justify-center">

                                    <svg class="w-4 h-4"
                                         fill="none"
                                         stroke="currentColor"
                                         stroke-width="2"
                                         viewBox="0 0 24 24"
                                         aria-hidden="true">
                                        <circle cx="12" cy="12" r="9"/>
                                        <path d="M12 8h.01M11 12h1v5h1"/>
                                    </svg>

                                </span>

                                <div>

                                    <h3 class="text-[13px] font-bold text-[var(--ink)] mb-1.5">
                                        How This Helps Your Child
                                    </h3>

                                    <p class="text-[12.5px] text-[var(--ink-soft)] leading-relaxed">
                                        Sharing real everyday moments (like what task you tried, how many times your child did it, and how much help they needed) helps your child's specialist see steady progress week by week and focus on what helps most at home.
                                    </p>

                                </div>

                            </div>


                            {{-- Everyday guide (native accordion, no JS needed) --}}
                            <div class="bg-white border border-[var(--line)] rounded-2xl p-5">

                                <h3 class="flex items-center gap-2 text-[12px] font-bold uppercase tracking-wide text-[var(--ink)] mb-3">

                                    <svg class="w-4 h-4 text-[var(--accent)]"
                                         fill="none"
                                         stroke="currentColor"
                                         stroke-width="2"
                                         viewBox="0 0 24 24"
                                         aria-hidden="true">
                                        <circle cx="12" cy="12" r="9"/>
                                        <path d="M9.5 9a2.5 2.5 0 015 .5c0 1.5-2.5 2-2.5 3.5M12 17h.01"/>
                                    </svg>

                                    Simple Guide to Filling This Form

                                </h3>


                                <details class="group border-t border-[var(--line)] py-2.5" open>

                                    <summary class="flex items-center justify-between text-[13px] font-semibold text-[var(--ink)] cursor-pointer list-none">

                                        How do I count tries?

                                        <svg class="w-3.5 h-3.5 text-[var(--accent)] transition group-open:rotate-180"
                                             fill="none"
                                             stroke="currentColor"
                                             stroke-width="2"
                                             viewBox="0 0 24 24">
                                            <path d="M6 9l6 6 6-6"/>
                                        </svg>

                                    </summary>

                                    <p class="mt-2 text-[12.5px] text-[var(--ink-soft)] leading-relaxed">
                                        For example, if you asked your child to pick the red ball <strong>5 times</strong> and they picked it <strong>3 times</strong>, enter <strong>3</strong> in <em>Times Completed</em> and <strong>5</strong> in <em>Total Tries Given</em>. The form will work out <strong>60%</strong> for you automatically.
                                    </p>

                                </details>


                                <details class="group border-t border-[var(--line)] py-2.5">

                                    <summary class="flex items-center justify-between text-[13px] font-semibold text-[var(--ink)] cursor-pointer list-none">

                                        What counts as a prompt (help)?

                                        <svg class="w-3.5 h-3.5 text-[var(--accent)] transition group-open:rotate-180"
                                             fill="none"
                                             stroke="currentColor"
                                             stroke-width="2"
                                             viewBox="0 0 24 24">
                                            <path d="M6 9l6 6 6-6"/>
                                        </svg>

                                    </summary>

                                    <p class="mt-2 text-[12.5px] text-[var(--ink-soft)] leading-relaxed">
                                        A prompt is any extra reminder you gave: such as repeating the request, pointing to the ball, or gently guiding their hand. If your child did it all by themselves, simply enter <strong>0</strong>.
                                    </p>

                                </details>


                                <details class="group border-t border-[var(--line)] py-2.5">

                                    <summary class="flex items-center justify-between text-[13px] font-semibold text-[var(--ink)] cursor-pointer list-none">

                                        How do I pick from the drop-down lists?

                                        <svg class="w-3.5 h-3.5 text-[var(--accent)] transition group-open:rotate-180"
                                             fill="none"
                                             stroke="currentColor"
                                             stroke-width="2"
                                             viewBox="0 0 24 24">
                                            <path d="M6 9l6 6 6-6"/>
                                        </svg>

                                    </summary>

                                    <p class="mt-2 text-[12.5px] text-[var(--ink-soft)] leading-relaxed">
                                        Just choose the sentence that sounds closest to what you saw today. There are no "right" or "wrong" answers; honest everyday answers help most, and eye contact is optional.
                                    </p>

                                </details>


                                <details class="group border-t border-b border-[var(--line)] py-2.5">

                                    <summary class="flex items-center justify-between text-[13px] font-semibold text-[var(--ink)] cursor-pointer list-none">

                                        What should I write in the notes box?

                                        <svg class="w-3.5 h-3.5 text-[var(--accent)] transition group-open:rotate-180"
                                             fill="none"
                                             stroke="currentColor"
                                             stroke-width="2"
                                             viewBox="0 0 24 24">
                                            <path d="M6 9l6 6 6-6"/>
                                        </svg>

                                    </summary>

                                    <p class="mt-2 text-[12.5px] text-[var(--ink-soft)] leading-relaxed">
                                        Keep it short and simple; write what actually happened. For example: <em>"Picked the red ball on the 2nd try after I pointed to it"</em> or <em>"Smiled and rolled the ball back 3 times."</em>
                                    </p>

                                </details>

                            </div>

                        </div>

                    </div>

                </div>

            </main>

        </div>

    </div>


    {{-- Lightweight progressive enhancement — purely cosmetic, reads only the already-selected option's own text --}}
    <script>

        document.addEventListener('DOMContentLoaded', function () {

            const select = document.getElementById('child_id');
            const avatar = document.getElementById('child-snapshot-avatar');
            const name = document.getElementById('child-snapshot-name');
            const age = document.getElementById('child-snapshot-age');

            if (!select) return;

            function updateSnapshot() {

                const option = select.options[select.selectedIndex];

                const childName = option ? option.dataset.name : null;
                const childAge = option ? option.dataset.age : null;

                if (childName) {

                    avatar.textContent = childName.substring(0, 2).toUpperCase();
                    name.textContent = childName;
                    age.textContent = childAge ? childAge + ' months old' : '';

                } else {

                    avatar.textContent = '?';
                    name.textContent = 'No child selected';
                    age.textContent = 'Choose a child above';

                }

            }

            select.addEventListener('change', updateSnapshot);

            updateSnapshot();

            // Auto-calculate Task Success Rate (%) from successful_attempts / total_attempts
            const successInput = document.getElementById('successful_attempts');
            const totalInput = document.getElementById('total_attempts');
            const rateInput = document.getElementById('success_rate');

            function recalcSuccessRate() {
                if (!successInput || !totalInput || !rateInput) return;
                const s = parseFloat(successInput.value);
                const t = parseFloat(totalInput.value);
                if (!isNaN(s) && !isNaN(t) && t > 0 && s >= 0 && s <= t) {
                    rateInput.value = ((s / t) * 100).toFixed(1).replace(/\.0$/, '');
                }
            }

            if (successInput && totalInput) {
                successInput.addEventListener('input', recalcSuccessRate);
                totalInput.addEventListener('input', recalcSuccessRate);
            }

        });

        function setActivityTask(label) {
            const input = document.getElementById('activity_task');
            if (input) {
                input.value = label;
                input.focus();
            }
        }

    </script>

</body>
</html>