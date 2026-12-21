<x-app-layout>
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <div class="mb-6 flex justify-between items-center">
            <div>
                <a href="{{ route('admin.email_templates.index') }}" class="text-sm font-bold text-indigo-600 hover:text-indigo-800 mb-2 inline-flex items-center">
                    <svg class="w-4 h-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    Back to Templates
                </a>
                <h1 class="text-2xl font-bold text-slate-900">Edit Template: {{ $email_template->name }}</h1>
                <p class="mt-1 text-sm text-slate-500">{{ $email_template->description }}</p>
            </div>
        </div>

        <form action="{{ route('admin.email_templates.update', $email_template) }}" method="POST">
            @csrf

            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden mb-6 p-6">

                <div class="mb-6">
                    <label class="block text-sm font-bold text-slate-700 uppercase tracking-wide mb-2">Subject Line</label>
                    <input type="text" name="subject" value="{{ old('subject', $email_template->subject) }}" class="w-full rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    @error('subject')
                        <p class="text-rose-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div class="mb-6">
                    <label class="block text-sm font-bold text-slate-700 uppercase tracking-wide mb-2 flex justify-between items-end">
                        <span>Email Body</span>
                    </label>
                    <textarea name="body" rows="15" class="w-full rounded-xl border-slate-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 font-mono text-sm leading-relaxed p-4">{{ old('body', $email_template->body) }}</textarea>
                    <p class="text-xs text-slate-500 mt-2">Available variables depend on the event: <code>@{{ client.name }}</code>, <code>@{{ invoice.number }}</code>, <code>@{{ invoice.total }}</code>, <code>@{{ ticket.subject }}</code>, <code>@{{ service.product }}</code>.</p>
                    @error('body')
                        <p class="text-rose-500 text-sm mt-1">{{ $message }}</p>
                    @enderror
                </div>

            </div>

            <div class="flex justify-end">
                <button type="submit" class="bg-indigo-600 hover:bg-indigo-700 text-white font-bold py-3 px-8 rounded-xl shadow-sm transition-colors">
                    Save Changes
                </button>
            </div>
        </form>
    </div>
</x-app-layout>
