<?php

namespace App\Http\Controllers;

use App\Models\KnowledgebaseArticle;
use Illuminate\Http\Request;

class KnowledgebaseArticleController extends Controller
{
    public function index(Request $request)
    {
        $query = KnowledgebaseArticle::where('is_published', true);

        if ($request->has('q')) {
            $search = $request->q;
            $query->where(function($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                  ->orWhere('content', 'like', "%{$search}%");
            });
        }

        if ($request->has('category') && $request->category !== 'all') {
            $query->where('category', $request->category);
        }

        $articles = $query->orderBy('title')->get();
        $categories = KnowledgebaseArticle::where('is_published', true)->distinct()->pluck('category')->filter();

        return view('client.knowledgebase.index', compact('articles', 'categories'));
    }

    public function show($slug)
    {
        $article = KnowledgebaseArticle::where('slug', $slug)->where('is_published', true)->firstOrFail();
        
        // Increment views
        $article->increment('views');

        return view('client.knowledgebase.show', compact('article'));
    }
}
