<?php

namespace App\Http\Controllers;

use App\Models\News;
use App\Models\NewsFile;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Support\Str;

class NewsController extends Controller
{
    /**
     * Sanitize HTML content from rich text editor
     */
    private function sanitizeContent($content)
    {
        // Allow safe HTML tags for rich text editor
        $allowedTags = '<p><br><strong><b><em><i><u><s><strike><del><ins><mark><small><sub><sup><h1><h2><h3><h4><h5><h6><ul><ol><li><blockquote><pre><code><a><img><div><span><table><thead><tbody><tr><th><td>';
        
        // Strip dangerous tags and attributes
        $content = strip_tags($content, $allowedTags);
        
        // Remove dangerous attributes
        $content = preg_replace('/on\w+="[^"]*"/i', '', $content);
        $content = preg_replace('/javascript:/i', '', $content);
        $content = preg_replace('/vbscript:/i', '', $content);
        $content = preg_replace('/data:/i', '', $content);
        
        return trim($content);
    }
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): Response
    {
        $query = News::with('files');

        // Filter by status
        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        // Filter by featured
        if ($request->has('featured') && $request->featured === 'true') {
            $query->where('is_featured', true);
        }

        // Search
        if ($request->has('search') && $request->search) {
            $query->where(function ($q) use ($request) {
                $q->where('title', 'like', '%' . $request->search . '%')
                  ->orWhere('content', 'like', '%' . $request->search . '%')
                  ->orWhere('author', 'like', '%' . $request->search . '%');
            });
        }

        // Date range filter
        if ($request->has('date_from') && $request->date_from) {
            $query->where('date', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to) {
            $query->where('date', '<=', $request->date_to);
        }

        $news = $query->latest('date')->paginate(12);

        return Inertia::render('News/Index', [
            'news' => $news,
            'filters' => $request->only(['search', 'status', 'featured', 'date_from', 'date_to'])
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): Response
    {
        return Inertia::render('News/Create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'date' => 'required|date',
            'author' => 'nullable|string|max:255',
            'status' => 'required|in:draft,published',
            'is_featured' => 'boolean',
            'files' => 'nullable|array',
            'files.*.file' => 'nullable|file|max:10240', // 10MB max
            'files.*.type' => 'nullable|in:image,video,document',
            'files.*.alt_text' => 'nullable|string|max:255',
            'files.*.sort_order' => 'nullable|integer|min:0'
        ]);

        $news = News::create([
            'title' => $request->title,
            'content' => $this->sanitizeContent($request->content),
            'date' => $request->date,
            'author' => $request->author,
            'status' => $request->status,
            'is_featured' => $request->is_featured ?? false,
        ]);

        // Handle file uploads
        if ($request->has('files')) {
            $files = $request->input('files', []);
            $uploadedFiles = $request->file('files', []);
            
            // Debug: Log the structure
            \Log::info('Files input:', $files);
            \Log::info('Uploaded files:', array_keys($uploadedFiles));
            
            foreach ($files as $index => $fileData) {
                if (isset($uploadedFiles[$index]['file']) && $uploadedFiles[$index]['file']) {
                    $file = $uploadedFiles[$index]['file'];
                    $type = $fileData['type'] ?? 'image';
                    $altText = $fileData['alt_text'] ?? '';
                    $sortOrder = $fileData['sort_order'] ?? 0;

                    $path = $file->store('news/' . $type . 's', 'public');

                    $news->files()->create([
                        'file' => $path,
                        'original_name' => basename($path),
                        'alt_text' => $altText,
                        'type' => $type,
                        'sort_order' => $sortOrder,
                    ]);
                }
            }
        }

        return redirect()->route('news.index')->with('success', 'News created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(News $news): Response
    {
        $news->load('files');
        
        // Ensure content is safe for display
        $news->content = $this->sanitizeContent($news->content);
        
        // Add accessors to files for frontend
        $news->files->each(function ($file) {
            $file->full_path = $file->full_path;
            $file->formatted_file_size = $file->formatted_file_size;
        });
        
        return Inertia::render('News/Show', [
            'news' => $news
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(News $news): Response
    {
        $news->load('files');
        
        return Inertia::render('News/Edit', [
            'news' => $news
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, News $news)
    {
        $request->validate([
            'title' => 'required|string|max:255',
            'content' => 'required|string',
            'date' => 'required|date',
            'author' => 'nullable|string|max:255',
            'status' => 'required|in:draft,published',
            'is_featured' => 'boolean',
            'files' => 'nullable|array',
            'files.*.file' => 'nullable|file|max:10240',
            'files.*.type' => 'nullable|in:image,video,document',
            'files.*.alt_text' => 'nullable|string|max:255',
            'files.*.sort_order' => 'nullable|integer|min:0'
        ]);

        $news->update([
            'title' => $request->title,
            'content' => $this->sanitizeContent($request->content),
            'date' => $request->date,
            'author' => $request->author,
            'status' => $request->status,
            'is_featured' => $request->is_featured ?? false,
        ]);

        // Handle new file uploads
        if ($request->has('files')) {
            $files = $request->input('files', []);
            $uploadedFiles = $request->file('files', []);
            
            foreach ($files as $index => $fileData) {
                if (isset($uploadedFiles[$index]['file']) && $uploadedFiles[$index]['file']) {
                    $file = $uploadedFiles[$index]['file'];
                    $type = $fileData['type'] ?? 'image';
                    $altText = $fileData['alt_text'] ?? '';
                    $sortOrder = $fileData['sort_order'] ?? 0;

                    $path = $file->store('news/' . $type . 's', 'public');

                    $news->files()->create([
                        'file' => $path,
                        'original_name' => basename($path),
                        'alt_text' => $altText,
                        'type' => $type,
                        'sort_order' => $sortOrder,
                    ]);
                }
            }
        }

        return redirect()->route('news.index')->with('success', 'News updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(News $news)
    {
        // Delete associated files from storage
        foreach ($news->files as $file) {
            Storage::disk('public')->delete($file->file);
        }

        $news->delete();

        return redirect()->route('news.index')->with('success', 'News deleted successfully.');
    }

    /**
     * Delete a specific file from news.
     */
    public function deleteFile(NewsFile $file)
    {
        Storage::disk('public')->delete($file->file);
        $file->delete();

        return back()->with('success', 'File deleted successfully.');
    }

    /**
     * Toggle featured status.
     */
    public function toggleFeatured(News $news)
    {
        $news->update(['is_featured' => !$news->is_featured]);

        return back()->with('success', 'Featured status updated.');
    }

    /**
     * Toggle publish status.
     */
    public function toggleStatus(News $news)
    {
        $newStatus = $news->status === 'published' ? 'draft' : 'published';
        $news->update(['status' => $newStatus]);

        return back()->with('success', 'Status updated to ' . $newStatus . '.');
    }

    /**
     * Download a specific file from news.
     */
    public function downloadFile(NewsFile $file)
    {
        $filePath = storage_path('app/public/' . $file->file);
        
        if (!file_exists($filePath)) {
            abort(404, 'File not found');
        }

        return response()->download($filePath, $file->original_name);
    }
}
