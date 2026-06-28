<x-app-layout>
<div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-9xl mx-auto">
    <div class="sm:flex sm:justify-between sm:items-center mb-8">
        <div class="mb-4 sm:mb-0">
            <h1 class="text-2xl md:text-3xl text-slate-800 font-bold">Knowledgebase Articles ✨</h1>
        </div>
        <div class="grid grid-flow-col sm:auto-cols-max justify-start sm:justify-end gap-2">
            <a href="{{ route('admin.knowledgebase.create') }}" class="btn bg-indigo-500 hover:bg-indigo-600 text-white rounded-lg px-4 py-2 font-medium flex items-center shadow-sm">
                <svg class="w-4 h-4 fill-current opacity-50 shrink-0" viewBox="0 0 16 16">
                    <path d="M15 7H9V1c0-.6-.4-1-1-1S7 .4 7 1v6H1c-.6 0-1 .4-1 1s.4 1 1 1h6v6c0 .6.4 1 1 1s1-.4 1-1V9h6c.6 0 1-.4 1-1s-.4-1-1-1z" />
                </svg>
                <span class="hidden xs:block ml-2">Add Article</span>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="bg-emerald-100 border border-emerald-400 text-emerald-700 px-4 py-3 rounded-lg relative mb-6" role="alert">
            <span class="block sm:inline">{{ session('success') }}</span>
        </div>
    @endif

    <!-- Table -->
    <div class="bg-white shadow-sm rounded-xl mb-8 border border-slate-200">
        <div class="overflow-x-auto">
            <table class="table-auto w-full">
                <thead class="text-xs font-semibold uppercase text-slate-500 bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th class="px-4 py-3 whitespace-nowrap"><div class="font-semibold text-left">Title</div></th>
                        <th class="px-4 py-3 whitespace-nowrap"><div class="font-semibold text-left">Category</div></th>
                        <th class="px-4 py-3 whitespace-nowrap"><div class="font-semibold text-left">Views</div></th>
                        <th class="px-4 py-3 whitespace-nowrap"><div class="font-semibold text-center">Status</div></th>
                        <th class="px-4 py-3 whitespace-nowrap"><div class="font-semibold text-center">Actions</div></th>
                    </tr>
                </thead>
                <tbody class="text-sm divide-y divide-slate-200">
                    @forelse($articles as $article)
                    <tr>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <div class="text-slate-800 font-medium">{{ $article->title }}</div>
                            <div class="text-slate-500 text-xs">{{ $article->slug }}</div>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <div class="text-slate-600">{{ $article->category ?? 'General' }}</div>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap">
                            <div class="text-slate-600">{{ number_format($article->views) }}</div>
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap text-center">
                            @if($article->is_published)
                                <span class="bg-emerald-100 text-emerald-600 px-2 py-1 rounded-full text-xs font-semibold">Published</span>
                            @else
                                <span class="bg-amber-100 text-amber-600 px-2 py-1 rounded-full text-xs font-semibold">Draft</span>
                            @endif
                        </td>
                        <td class="px-4 py-4 whitespace-nowrap text-center">
                            <a href="{{ route('admin.knowledgebase.edit', $article->id) }}" class="text-indigo-500 hover:text-indigo-600 inline-block mx-1">
                                <svg class="w-4 h-4 fill-current" viewBox="0 0 16 16"><path d="M11.7.3c-.4-.4-1-.4-1.4 0l-10 10c-.2.2-.3.4-.3.7v4c0 .6.4 1 1 1h4c.3 0 .5-.1.7-.3l10-10c.4-.4.4-1 0-1.4l-4-4zM4.6 14H2v-2.6l6-6L10.6 8l-6 6zM12 6.6L9.4 4 11 2.4 13.6 5 12 6.6z" /></svg>
                            </a>
                            <form action="{{ route('admin.knowledgebase.destroy', $article->id) }}" method="POST" class="inline-block mx-1" onsubmit="return confirm('Are you sure you want to delete this article?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-500 hover:text-rose-600">
                                    <svg class="w-4 h-4 fill-current" viewBox="0 0 16 16"><path d="M5 7h2v6H5V7zm4 0h2v6H9V7zm3-6v2h4v2h-1v10c0 .6-.4 1-1 1H2c-.6 0-1-.4-1-1V5H0V3h4V1c0-.6.4-1 1-1h6c.6 0 1 .4 1 1zM6 2v1h4V2H6zm7 3H3v9h10V5z" /></svg>
                                </button>
                            </form>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-slate-500">
                            No articles found.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    
    <!-- Pagination -->
    <div class="mt-8">
        {{ $articles->links() }}
    </div>

</div>
</x-app-layout>
