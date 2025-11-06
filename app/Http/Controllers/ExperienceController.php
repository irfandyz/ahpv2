<?php

namespace App\Http\Controllers;

use App\Models\Experience;
use App\Models\ExperienceFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;

class ExperienceController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $query = Experience::with(['files']);

        // Filter by year if provided
        if ($request->has('year') && $request->year) {
            $query->byYear($request->year);
        }

        // Filter by month if provided
        if ($request->has('month') && $request->month) {
            $query->byMonth($request->month);
        }

        $experiences = $query->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->paginate(12);

        // Get available years for filter
        $availableYears = Experience::selectRaw('DISTINCT year')
            ->orderBy('year', 'desc')
            ->pluck('year');

        return Inertia::render('Gallery/Experiences/Index', [
            'experiences' => $experiences,
            'availableYears' => $availableYears,
            'filters' => $request->only(['year', 'month']),
            'meta' => [
                'from' => $experiences->firstItem(),
                'to' => $experiences->lastItem(),
                'total' => $experiences->total()
            ]
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return Inertia::render('Gallery/Experiences/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer|min:2000|max:2100',
            'date_start' => 'required|date',
            'date_end' => 'required|date',
            'title' => 'required|string',
            'description' => 'nullable|string',
            'files' => 'nullable|array',
            'files.*' => 'file|mimes:jpeg,png,jpg,gif,mp4,avi,mov,wmv'
        ]);

        $experience = Experience::create([
            'month' => $request->month,
            'year' => $request->year,
            'date_start' => $request->date_start,
            'date_end' => $request->date_end,
            'title' => $request->title,
            'description' => $request->description,
        ]);

        // Handle file uploads
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                $filePath = $file->store('experiences', 'public');
                
                // Determine file type
                $fileType = $this->getFileType($file);
                
                ExperienceFile::create([
                    'experience_id' => $experience->id,
                    'file' => $filePath,
                    'type' => $fileType,
                ]);
            }
        }

        return redirect()->route('experiences.index')
            ->with('success', 'Experience created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Experience $experience)
    {
        $experience->load(['files']);
        
        return Inertia::render('Gallery/Experiences/Show', [
            'experience' => $experience
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Experience $experience)
    {
        $experience->load(['files']);
        
        // Ensure date fields have default values if they're empty
        $experienceData = $experience->toArray();
        
        // Set default values for empty date fields and ensure proper formatting
        if (empty($experienceData['date_start'])) {
            $experienceData['date_start'] = now()->format('Y-m-d');
        } else {
            // Ensure the date is in YYYY-MM-DD format for HTML date inputs
            $experienceData['date_start'] = $experience->date_start->format('Y-m-d');
        }
        
        if (empty($experienceData['date_end'])) {
            $experienceData['date_end'] = now()->format('Y-m-d');
        } else {
            // Ensure the date is in YYYY-MM-DD format for HTML date inputs
            $experienceData['date_end'] = $experience->date_end->format('Y-m-d');
        }
        
        // Set default values for empty month/year
        if (empty($experienceData['month'])) {
            $experienceData['month'] = now()->month;
        }
        
        if (empty($experienceData['year'])) {
            $experienceData['year'] = now()->year;
        }
        
        return Inertia::render('Gallery/Experiences/Edit', [
            'experience' => $experienceData
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Experience $experience)
    {
        $request->validate([
            'month' => 'required|integer|min:1|max:12',
            'year' => 'required|integer|min:2000|max:2100',
            'date_start' => 'required|date',
            'date_end' => 'required|date',
            'title' => 'required|string',
            'description' => 'nullable|string',
            'files' => 'nullable|array',
            'files.*' => 'file|mimes:jpeg,png,jpg,gif,mp4,avi,mov,wmv',
            'existing_files' => 'nullable|array',
            'existing_files.*' => 'integer|exists:experience_files,id'
        ]);

        $experience->update([
            'month' => $request->month,
            'year' => $request->year,
            'date_start' => $request->date_start,
            'date_end' => $request->date_end,
            'title' => $request->title,
            'description' => $request->description,
        ]);

        // Handle existing files FIRST (keep selected ones, delete others)
        if ($request->has('existing_files')) {
            // Delete from storage as well
            $filesToDelete = $experience->files()
                ->whereNotIn('id', $request->existing_files)
                ->get();
            foreach ($filesToDelete as $file) {
                Storage::disk('public')->delete($file->file);
            }
            $experience->files()
                ->whereNotIn('id', $request->existing_files)
                ->delete();
        } else {
            // If no existing files selected, delete all
            foreach ($experience->files as $file) {
                Storage::disk('public')->delete($file->file);
            }
            $experience->files()->delete();
        }

        // Then handle new file uploads
        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                $filePath = $file->store('experiences', 'public');
                // Determine file type
                $fileType = $this->getFileType($file);
                ExperienceFile::create([
                    'experience_id' => $experience->id,
                    'file' => $filePath,
                    'type' => $fileType,
                ]);
            }
        }

        return redirect()->route('experiences.index')
            ->with('success', 'Experience updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Experience $experience)
    {
        // Delete associated files from storage and database
        foreach ($experience->files as $file) {
            Storage::disk('public')->delete($file->file);
        }
        // Remove child records first to satisfy FK constraints
        $experience->files()->delete();

        $experience->delete();

        return redirect()->route('experiences.index')
            ->with('success', 'Experience deleted successfully.');
    }

    /**
     * Delete a specific image
     */
    public function deleteFile(ExperienceFile $file)
    {
        Storage::disk('public')->delete($file->file);
        $file->delete();

        return response()->noContent();
    }

    /**
     * Determine file type based on MIME type
     */
    private function getFileType($file): string
    {
        $mimeType = $file->getMimeType();
        
        if (str_starts_with($mimeType, 'image/')) {
            return 'image';
        } elseif (str_starts_with($mimeType, 'video/')) {
            return 'video';
        }
        
        // Default to image if type cannot be determined
        return 'image';
    }
}
