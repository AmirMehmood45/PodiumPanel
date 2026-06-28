<x-app-layout>
<div class="px-4 sm:px-6 lg:px-8 py-8 w-full max-w-9xl mx-auto">
    <div class="sm:flex sm:justify-between sm:items-center mb-8">
        <div class="mb-4 sm:mb-0">
            <h1 class="text-2xl md:text-3xl text-slate-800 font-bold">Edit Knowledgebase Article ✨</h1>
        </div>
        <div class="grid grid-flow-col sm:auto-cols-max justify-start sm:justify-end gap-2">
            <a href="{{ route('admin.knowledgebase.index') }}" class="btn bg-white border-slate-200 hover:border-slate-300 text-slate-500 hover:text-slate-600 rounded-lg px-4 py-2 font-medium flex items-center shadow-sm transition-colors">
                Back to Articles
            </a>
            <a href="{{ route('client.knowledgebase.show', $article->slug) }}" target="_blank" class="btn bg-emerald-500 hover:bg-emerald-600 text-white rounded-lg px-4 py-2 font-medium flex items-center shadow-sm transition-colors">
                View on Client Area
            </a>
        </div>
    </div>

    @if($errors->any())
        <div class="bg-rose-100 border border-rose-400 text-rose-700 px-4 py-3 rounded-lg relative mb-6" role="alert">
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="bg-white shadow-sm rounded-xl mb-8 border border-slate-200">
        <form action="{{ route('admin.knowledgebase.update', $article->id) }}" method="POST" class="p-6">
            @csrf
            @method('PUT')
            
            <div class="grid gap-6">
                <!-- Title -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1" for="title">Article Title <span class="text-rose-500">*</span></label>
                    <input id="title" class="form-input w-full rounded-lg border-slate-200" type="text" name="title" value="{{ old('title', $article->title) }}" required />
                </div>

                <!-- Category -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1" for="category">Category</label>
                    <input id="category" class="form-input w-full rounded-lg border-slate-200" type="text" name="category" value="{{ old('category', $article->category) }}" placeholder="e.g. Billing, Technical Support, General" />
                </div>

                <!-- Content -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1" for="content">Content (HTML/Text) <span class="text-rose-500">*</span></label>
                    <textarea id="content" class="form-textarea w-full rounded-lg border-slate-200" name="content" rows="15" required>{{ old('content', $article->content) }}</textarea>
                    <p class="text-xs text-slate-500 mt-1">You can use basic HTML tags like &lt;p&gt;, &lt;h2&gt;, &lt;strong&gt;, etc.</p>
                </div>

                <!-- Published Status -->
                <div class="flex items-center">
                    <input id="is_published" name="is_published" type="checkbox" value="1" class="w-4 h-4 text-indigo-600 border-slate-300 rounded focus:ring-indigo-500" {{ old('is_published', $article->is_published) ? 'checked' : '' }}>
                    <label for="is_published" class="ml-2 block text-sm text-slate-700">
                        Publish Article (Visible to clients immediately)
                    </label>
                </div>

                <!-- Submit -->
                <div class="pt-4 border-t border-slate-200 flex justify-end">
                    <button type="submit" class="btn bg-indigo-500 hover:bg-indigo-600 text-white rounded-lg px-6 py-2 font-medium shadow-sm transition-colors">
                        Update Article
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
</x-app-layout>
