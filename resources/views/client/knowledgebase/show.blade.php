<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center gap-4">
            <a href="{{ route('client.knowledgebase.index') }}" class="text-slate-400 hover:text-slate-600 transition-colors">
                <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
                </svg>
            </a>
            Knowledgebase Article
        </div>
    </x-slot>

    <div class="max-w-4xl mx-auto">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 overflow-hidden">
            <div class="p-8 md:p-10 border-b border-slate-100">
                @if($article->category)
                    <span class="inline-block px-3 py-1 bg-indigo-50 text-indigo-700 text-sm font-semibold rounded-full mb-4">{{ $article->category }}</span>
                @endif
                <h1 class="text-3xl font-extrabold text-slate-900 leading-tight mb-4">{{ $article->title }}</h1>
                <div class="flex items-center text-sm text-slate-500 font-medium space-x-4">
                    <div class="flex items-center">
                        <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        Last updated {{ $article->updated_at->format('M d, Y') }}
                    </div>
                    <div class="flex items-center">
                        <svg class="w-4 h-4 mr-1.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                        {{ number_format($article->views) }} views
                    </div>
                </div>
            </div>
            
            <div class="p-8 md:p-10 prose prose-slate prose-indigo max-w-none">
                {!! $article->content !!}
            </div>
            
            <div class="bg-slate-50 p-6 md:p-8 border-t border-slate-100 flex flex-col md:flex-row items-center justify-between gap-4">
                <div>
                    <h4 class="font-semibold text-slate-900">Was this article helpful?</h4>
                    <p class="text-sm text-slate-500">Let us know if you found what you were looking for.</p>
                </div>
                <div class="flex items-center gap-3">
                    <button class="px-6 py-2 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 hover:text-slate-900 rounded-xl shadow-sm transition-colors font-medium text-sm flex items-center gap-2">
                        <svg class="w-5 h-5 text-emerald-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 10h4.764a2 2 0 011.789 2.894l-3.5 7A2 2 0 0115.263 21h-4.017c-.163 0-.326-.02-.485-.06L7 20m7-10V5a2 2 0 00-2-2h-.095c-.5 0-.905.405-.905.905 0 .714-.211 1.412-.608 2.006L7 11v9m7-10h-2M7 20H5a2 2 0 01-2-2v-6a2 2 0 012-2h2.5" /></svg>
                        Yes
                    </button>
                    <button class="px-6 py-2 bg-white border border-slate-300 text-slate-700 hover:bg-slate-50 hover:text-slate-900 rounded-xl shadow-sm transition-colors font-medium text-sm flex items-center gap-2">
                        <svg class="w-5 h-5 text-rose-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14H5.236a2 2 0 01-1.789-2.894l3.5-7A2 2 0 018.736 3h4.018a2 2 0 01.485.06l3.76.94m-7 10v5a2 2 0 002 2h.096c.5 0 .905-.405.905-.904 0-.715.211-1.413.608-2.008L17 13V4m-7 10h2m5-10h2a2 2 0 012 2v6a2 2 0 01-2 2h-2.5" /></svg>
                        No
                    </button>
                </div>
            </div>
        </div>
        
        <div class="mt-8 text-center">
            <p class="text-slate-500">Still need help?</p>
            <a href="{{ route('client.tickets.create') }}" class="inline-block mt-2 text-indigo-600 font-semibold hover:text-indigo-800 transition-colors">
                Open a Support Ticket &rarr;
            </a>
        </div>
    </div>
</x-app-layout>
