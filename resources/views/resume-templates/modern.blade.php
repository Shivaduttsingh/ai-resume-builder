<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $resume->title }} — Resume</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        @page {
            size: A4;
            margin: 0;
        }

        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        body {
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            margin: 0;
            padding: 0;
            background: white;
            color: #1e293b;
        }

        .page {
            width: 210mm;
            min-height: 297mm;
            padding: 40px 48px;
            box-sizing: border-box;
        }
    </style>
</head>

<body>
    <div class="page">

        {{-- ═══════════════════════════════════════ --}}
        {{-- Header: Name & Contact --}}
        {{-- ═══════════════════════════════════════ --}}
        <header class="border-b-2 border-slate-800 pb-5 mb-6">
            <h1 class="text-4xl font-bold text-slate-900 tracking-tight">
                {{ $personal['fullName'] ?? 'Your Name' }}
            </h1>
            <div class="mt-2 flex flex-wrap gap-x-5 gap-y-1 text-sm text-slate-600">
                @if(!empty($personal['email']))
                <span class="flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                    </svg>
                    {{ $personal['email'] }}
                </span>
                @endif
                @if(!empty($personal['phone']))
                <span class="flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                    </svg>
                    {{ $personal['phone'] }}
                </span>
                @endif
                @if(!empty($personal['location']))
                <span class="flex items-center gap-1">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    {{ $personal['location'] }}
                </span>
                @endif
            </div>
        </header>

        {{-- ═══════════════════════════════════════ --}}
        {{-- Professional Summary --}}
        {{-- ═══════════════════════════════════════ --}}
        @if(!empty($personal['summary']))
        <section class="mb-6">
            <p class="text-sm text-slate-700 leading-relaxed">
                {{ $personal['summary'] }}
            </p>
        </section>
        @endif

        {{-- ═══════════════════════════════════════ --}}
        {{-- Experience --}}
        {{-- ═══════════════════════════════════════ --}}
        @if($resume->experiences->isNotEmpty())
        <section class="mb-6">
            <h2 class="text-lg font-bold text-slate-900 uppercase tracking-widest border-b border-slate-300 pb-1 mb-4">
                Experience
            </h2>
            <div class="space-y-4">
                @foreach($resume->experiences->sortBy('sort_order') as $exp)
                <div>
                    <div class="flex justify-between items-baseline">
                        <h3 class="font-bold text-slate-900 text-sm">{{ $exp->position }}</h3>
                        <span class="text-xs text-slate-500 whitespace-nowrap ml-4">
                            {{ $exp->start_date?->format('M Y') ?? '' }}
                            —
                            {{ $exp->is_current ? 'Present' : ($exp->end_date?->format('M Y') ?? '') }}
                        </span>
                    </div>
                    <div class="text-sm text-slate-600">
                        {{ $exp->company }}
                        @if($exp->location)
                        <span class="text-slate-400"> · {{ $exp->location }}</span>
                        @endif
                    </div>
                    @if($exp->description)
                    <p class="text-sm text-slate-600 leading-relaxed mt-1">
                        {{ $exp->description }}
                    </p>
                    @endif
                </div>
                @endforeach
            </div>
        </section>
        @endif

        {{-- ═══════════════════════════════════════ --}}
        {{-- Education --}}
        {{-- ═══════════════════════════════════════ --}}
        @if($resume->educations->isNotEmpty())
        <section class="mb-6">
            <h2 class="text-lg font-bold text-slate-900 uppercase tracking-widest border-b border-slate-300 pb-1 mb-4">
                Education
            </h2>
            <div class="space-y-4">
                @foreach($resume->educations->sortBy('sort_order') as $edu)
                <div>
                    <div class="flex justify-between items-baseline">
                        <h3 class="font-bold text-slate-900 text-sm">{{ $edu->institution }}</h3>
                        <span class="text-xs text-slate-500 whitespace-nowrap ml-4">
                            {{ $edu->start_date?->format('M Y') ?? '' }}
                            —
                            {{ $edu->end_date?->format('M Y') ?? '' }}
                        </span>
                    </div>
                    <div class="text-sm text-slate-600">
                        {{ $edu->degree }}
                        @if($edu->field_of_study)
                        in {{ $edu->field_of_study }}
                        @endif
                        @if($edu->gpa)
                        <span class="text-slate-400"> · GPA: {{ number_format($edu->gpa, 2) }}</span>
                        @endif
                    </div>
                    @if($edu->description)
                    <p class="text-sm text-slate-600 leading-relaxed mt-1">
                        {{ $edu->description }}
                    </p>
                    @endif
                </div>
                @endforeach
            </div>
        </section>
        @endif

        {{-- ═══════════════════════════════════════ --}}
        {{-- Skills --}}
        {{-- ═══════════════════════════════════════ --}}
        @if($resume->skills->isNotEmpty())
        <section>
            <h2 class="text-lg font-bold text-slate-900 uppercase tracking-widest border-b border-slate-300 pb-1 mb-4">
                Skills
            </h2>
            @php
            $grouped = $resume->skills->sortBy('sort_order')->groupBy(fn($s) => $s->category ?: 'Other');
            @endphp
            <div class="space-y-2">
                @foreach($grouped as $category => $skills)
                <div>
                    <h3 class="text-xs font-bold text-slate-800 uppercase tracking-wide">{{ $category }}</h3>
                    <div class="flex flex-wrap gap-2 mt-1">
                        @foreach($skills as $skill)
                        <span class="px-3 py-1 bg-slate-100 text-slate-700 text-xs font-medium rounded-full">
                            {{ $skill->name }}
                        </span>
                        @endforeach
                    </div>
                </div>
                @endforeach
            </div>
        </section>
        @endif

    </div>
</body>

</html>