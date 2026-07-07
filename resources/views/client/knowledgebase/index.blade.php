<x-app-layout>
    <x-slot name="header">
        Knowledgebase
    </x-slot>

    <div class="max-w-5xl mx-auto">
        <!-- Search and Filter -->
        <div class="bg-white p-6 rounded-2xl shadow-sm border border-slate-200 mb-8">
            <form action="{{ route('client.knowledgebase.index') }}" method="GET" class="flex flex-col md:flex-row gap-4">
                <div class="flex-1">
                    <label for="knowledgebase-search" class="sr-only">Search knowledgebase</label>
                    <input id="knowledgebase-search" type="text" name="q" value="{{ request('q') }}" placeholder="Search for answers..." class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                </div>
                <div class="md:w-64">
                    <label for="knowledgebase-category" class="sr-only">Knowledgebase category</label>
                    <select id="knowledgebase-category" name="category" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-3 text-slate-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                        <option value="all">All Categories</option>
                        @foreach($categories as $category)
                            <option value="{{ $category }}" {{ request('category') === $category ? 'selected' : '' }}>{{ $category }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-semibold py-3 px-6 rounded-xl shadow-sm transition-colors">
                    Search
                </button>
            </form>
        </div>

        @if($articles->isEmpty())
            <div class="text-center py-12 bg-white rounded-2xl shadow-sm border border-slate-200">
                <svg class="w-16 h-16 text-slate-300 mx-auto mb-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                </svg>
                <h3 class="text-lg font-medium text-slate-900 mb-1">No articles found</h3>
                <p class="text-slate-500">Try adjusting your search terms or category.</p>
            </div>
        @else
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                @foreach($articles as $article)
                    <a href="{{ route('client.knowledgebase.show', $article->slug) }}" class="block bg-white p-6 rounded-2xl shadow-sm border border-slate-200 hover:shadow-md hover:border-indigo-300 transition-all duration-300 group">
                        @if($article->category)
                            <span class="inline-block px-3 py-1 bg-slate-100 text-slate-600 text-xs font-medium rounded-full mb-3">{{ $article->category }}</span>
                        @endif
                        <h3 class="text-lg font-bold text-slate-900 group-hover:text-indigo-600 transition-colors mb-2">{{ $article->title }}</h3>
                        <p class="text-slate-500 text-sm line-clamp-2 mb-4">{{ strip_tags($article->content) }}</p>
                        
                        <div class="flex items-center text-xs text-slate-400 font-medium">
                            <svg class="w-4 h-4 mr-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                            </svg>
                            {{ number_format($article->views) }} views
                        </div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</x-app-layout>
