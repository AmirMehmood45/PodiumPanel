<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\KnowledgebaseArticle;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class KnowledgebaseController extends Controller
{
    public function index()
    {
        $articles = KnowledgebaseArticle::latest()->paginate(20);
        return view('admin.knowledgebase.index', compact('articles'));
    }

    public function create()
    {
        return view('admin.knowledgebase.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'nullable|string|max:255',
            'content' => 'required|string',
            'is_published' => 'boolean',
        ]);

        $validated['slug'] = Str::slug($validated['title']);
        $validated['is_published'] = $request->has('is_published');

        // Ensure unique slug
        $originalSlug = $validated['slug'];
        $count = 1;
        while (KnowledgebaseArticle::where('slug', $validated['slug'])->exists()) {
            $validated['slug'] = $originalSlug . '-' . $count++;
        }

        KnowledgebaseArticle::create($validated);

        return redirect()->route('admin.knowledgebase.index')->with('success', 'Article created successfully.');
    }

    public function edit(KnowledgebaseArticle $knowledgebase)
    {
        return view('admin.knowledgebase.edit', ['article' => $knowledgebase]);
    }

    public function update(Request $request, KnowledgebaseArticle $knowledgebase)
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'category' => 'nullable|string|max:255',
            'content' => 'required|string',
            'is_published' => 'boolean',
        ]);

        if ($knowledgebase->title !== $validated['title']) {
            $validated['slug'] = Str::slug($validated['title']);
            $originalSlug = $validated['slug'];
            $count = 1;
            while (KnowledgebaseArticle::where('slug', $validated['slug'])->where('id', '!=', $knowledgebase->id)->exists()) {
                $validated['slug'] = $originalSlug . '-' . $count++;
            }
        }

        $validated['is_published'] = $request->has('is_published');

        $knowledgebase->update($validated);

        return redirect()->route('admin.knowledgebase.index')->with('success', 'Article updated successfully.');
    }

    public function destroy(KnowledgebaseArticle $knowledgebase)
    {
        $knowledgebase->delete();
        return redirect()->route('admin.knowledgebase.index')->with('success', 'Article deleted successfully.');
    }

    public function show($knowledgebase)
    {
        abort(501, 'Not implemented');
    }
}
