<x-app-layout>
    <x-slot name="header">
        Open New Ticket
    </x-slot>

    <div class="max-w-3xl mx-auto">
        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-8 py-6 border-b border-slate-200 bg-slate-50">
                <h2 class="text-xl font-black text-slate-900">Create Support Request</h2>
                <p class="text-sm text-slate-500 mt-1 font-medium">Our support team is ready to help you.</p>
            </div>
            
            <form action="{{ route('client.tickets.store') }}" method="POST" enctype="multipart/form-data" class="px-8 py-8 space-y-8">
                @csrf
                
                @if ($errors->any())
                <div class="bg-rose-50 text-rose-700 p-4 rounded-xl border border-rose-100 font-medium mb-6">
                    <ul>
                        @foreach ($errors->all() as $error)
                            <li>• {{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                    <div>
                        <label for="ticket-department" class="block text-sm font-bold text-slate-700 mb-2">Department</label>
                        <select id="ticket-department" name="department" required class="w-full bg-white border border-slate-300 rounded-xl px-4 py-3 text-slate-900 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm font-medium">
                            @foreach($departments as $key => $label)
                                <option value="{{ $key }}" {{ old('department', 'technical') === $key ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="ticket-priority" class="block text-sm font-bold text-slate-700 mb-2">Priority</label>
                        <select id="ticket-priority" name="priority" required class="w-full bg-white border border-slate-300 rounded-xl px-4 py-3 text-slate-900 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm font-medium">
                            @foreach($priorities as $key => $priority)
                                <option value="{{ $key }}" {{ old('priority', 'medium') === $key ? 'selected' : '' }}>{{ $priority['label'] }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div>
                    <label for="ticket-subject" class="block text-sm font-bold text-slate-700 mb-2">Subject</label>
                    <input id="ticket-subject" type="text" name="subject" required placeholder="Briefly describe your issue" class="w-full bg-white border border-slate-300 rounded-xl px-4 py-3 text-slate-900 placeholder-slate-400 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm font-medium">
                </div>

                <div>
                    <label for="ticket-message" class="block text-sm font-bold text-slate-700 mb-2">Message</label>
                    <textarea id="ticket-message" name="message" rows="6" required placeholder="Provide as much detail as possible..." class="w-full bg-white border border-slate-300 rounded-xl px-4 py-3 text-slate-900 placeholder-slate-400 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm font-medium"></textarea>
                </div>
                <div>
                    <label for="ticket-attachments" class="block text-sm font-bold text-slate-700 mb-2">Attachments (Optional)</label>
                    <input id="ticket-attachments" type="file" name="attachments[]" multiple class="block w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 transition-colors">
                    <p class="mt-2 text-xs text-slate-500">You can select multiple files. Max size per file: 10MB.</p>
                </div>
                <div class="pt-4 flex justify-end space-x-4">
                    <a href="{{ route('client.tickets.index') }}" class="px-6 py-3 border border-slate-300 text-slate-700 rounded-xl font-bold hover:bg-slate-50 transition-colors">Cancel</a>
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-3 px-8 rounded-xl shadow-md hover:shadow-lg transition-all">Submit Ticket</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
