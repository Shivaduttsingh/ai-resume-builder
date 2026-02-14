<?php

namespace App\Http\Controllers;

use App\Models\Resume;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Browsershot\Browsershot;

class ResumeController extends Controller
{
    /**
     * Display a listing of the user's resumes.
     */
    public function index(Request $request): Response
    {
        $resumes = $request->user()
            ->resumes()
            ->withCount(['experiences', 'educations', 'skills'])
            ->latest()
            ->get();

        return Inertia::render('Dashboard', [
            'resumes' => $resumes,
        ]);
    }

    /**
     * Show the form for creating a new resume.
     */
    public function create(): Response
    {
        return Inertia::render('Resumes/Create');
    }

    /**
     * Store a newly created resume.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'    => 'required|string|max:255',
            'summary'  => 'nullable|string|max:2000',
            'template' => 'nullable|string|max:50',
            'personal' => 'nullable|array',
            'experiences' => 'nullable|array',
            'educations'  => 'nullable|array',
            'skills'      => 'nullable|array',
        ]);

        $validated['slug'] = Str::slug($validated['title']) . '-' . Str::random(6);

        // Add personal details to metadata
        if (isset($validated['personal'])) {
            $validated['metadata'] = ['personal' => $validated['personal']];
        }

        $resume = $request->user()->resumes()->create([
            'title' => $validated['title'],
            'summary' => $validated['summary'] ?? null,
            'template' => $validated['template'] ?? 'default',
            'slug' => $validated['slug'],
            'metadata' => $validated['metadata'] ?? null,
        ]);

        // Add initial experiences
        if (isset($validated['experiences'])) {
            foreach ($validated['experiences'] as $exp) {
                $resume->experiences()->create($exp);
            }
        }

        // Add initial educations
        if (isset($validated['educations'])) {
            foreach ($validated['educations'] as $edu) {
                $resume->educations()->create($edu);
            }
        }

        // Add initial skills
        if (isset($validated['skills'])) {
            foreach ($validated['skills'] as $skill) {
                $resume->skills()->create($skill);
            }
        }

        return redirect()
            ->route('resumes.edit', $resume)
            ->with('success', 'Resume created successfully.');
    }

    /**
     * Show the form for editing the specified resume.
     */
    public function edit(Request $request, Resume $resume): Response
    {
        // Ensure the authenticated user owns this resume
        if ($resume->user_id !== $request->user()->id) {
            abort(403, 'Unauthorized access.');
        }

        $resume->load([
            'experiences' => fn($q) => $q->orderBy('sort_order'),
            'educations'  => fn($q) => $q->orderBy('sort_order'),
            'skills'      => fn($q) => $q->orderBy('sort_order'),
        ]);

        return Inertia::render('Resumes/Editor', [
            'resume' => $resume,
        ]);
    }

    /**
     * Update the specified resume.
     */
    public function update(Request $request, Resume $resume)
    {
        // Ensure the authenticated user owns this resume
        if ($resume->user_id !== $request->user()->id) {
            abort(403, 'Unauthorized access.');
        }

        $validated = $request->validate([
            'title'    => 'required|string|max:255',
            'summary'  => 'nullable|string|max:2000',
            'template' => 'nullable|string|max:50',
            'status'   => 'nullable|in:draft,published,archived',
            'personal' => 'nullable|array',
            'experiences' => 'nullable|array',
            'educations'  => 'nullable|array',
            'skills'      => 'nullable|array',
        ]);

        // Regenerate slug if title changed
        if ($resume->title !== $validated['title']) {
            $validated['slug'] = Str::slug($validated['title']) . '-' . Str::random(6);
        }

        // Save personal details to metadata
        if (isset($validated['personal'])) {
            $resume->metadata = array_merge($resume->metadata ?? [], [
                'personal' => $validated['personal']
            ]);
        }

        // Update basic resume fields
        $resume->update([
            'title' => $validated['title'],
            'summary' => $validated['summary'] ?? null,
            'template' => $validated['template'] ?? 'default',
            'status' => $validated['status'] ?? 'draft',
            'metadata' => $resume->metadata,
            'slug' => $validated['slug'] ?? $resume->slug,
        ]);

        // Sync experiences
        if (isset($validated['experiences'])) {
            $resume->experiences()->delete();
            foreach ($validated['experiences'] as $exp) {
                $resume->experiences()->create($exp);
            }
        }

        // Sync educations
        if (isset($validated['educations'])) {
            $resume->educations()->delete();
            foreach ($validated['educations'] as $edu) {
                $resume->educations()->create($edu);
            }
        }

        // Sync skills
        if (isset($validated['skills'])) {
            $resume->skills()->delete();
            foreach ($validated['skills'] as $skill) {
                $resume->skills()->create($skill);
            }
        }

        return redirect()
            ->route('resumes.edit', $resume)
            ->with('success', 'Resume updated successfully.');
    }

    /**
     * Remove the specified resume (soft delete).
     */
    public function destroy(Request $request, Resume $resume)
    {
        // Ensure the authenticated user owns this resume
        if ($resume->user_id !== $request->user()->id) {
            abort(403, 'Unauthorized access.');
        }

        $resume->delete();

        return redirect()
            ->route('dashboard')
            ->with('success', 'Resume deleted successfully.');
    }

    /**
     * Download the resume as a PDF.
     */
    public function downloadPdf(Request $request, Resume $resume)
    {
        // Ensure the authenticated user owns this resume
        if ($resume->user_id !== $request->user()->id) {
            abort(403, 'Unauthorized access.');
        }

        $resume->load([
            'experiences' => fn($q) => $q->orderBy('sort_order'),
            'educations'  => fn($q) => $q->orderBy('sort_order'),
            'skills'      => fn($q) => $q->orderBy('sort_order'),
        ]);

        $personal = $resume->metadata['personal'] ?? [];

        $html = view('resume-templates.modern', [
            'resume'   => $resume,
            'personal' => $personal,
        ])->render();

        $pdfContent = Browsershot::html($html)
            ->format('A4')
            ->margins(0, 0, 0, 0)
            ->showBackground()
            ->waitUntilNetworkIdle()
            ->pdf();

        $filename = Str::slug($resume->title) . '-resume.pdf';

        return response($pdfContent)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }
}
