<x-app-layout>
    <x-slot name="header">
        Ticket #{{ $ticket->id }}
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        @if(session('status'))
        <div class="bg-emerald-50 text-emerald-700 p-4 rounded-xl border border-emerald-100 font-medium">
            {{ session('status') }}
        </div>
        @endif

        <!-- Ticket Header -->
        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 flex flex-col md:flex-row md:items-center justify-between gap-4 relative overflow-hidden">
            <div class="absolute top-0 left-0 w-1 h-full @if($ticket->status === 'open') bg-indigo-500 @elseif($ticket->status === 'answered') bg-amber-500 @else bg-slate-400 @endif"></div>
            
            <div class="pl-4">
                <h2 class="text-2xl font-black text-slate-900 mb-1">{{ $ticket->subject }}</h2>
                <div class="flex items-center space-x-4 text-sm text-slate-500 font-medium">
                    <span>Department: <strong class="text-slate-700">{{ ucfirst($ticket->department) }}</strong></span>
                    <span>Priority: <strong class="text-slate-700">{{ ucfirst($ticket->priority) }}</strong></span>
                    <span>Created: <strong class="text-slate-700">{{ $ticket->created_at->format('M j, Y, g:i a') }}</strong></span>
                    @if($ticket->first_response_due_at && !$ticket->first_responded_at && $ticket->status !== 'closed')
                    <span>First Response: <strong class="text-slate-700">{{ $ticket->first_response_due_at->diffForHumans() }}</strong></span>
                    @endif
                </div>
            </div>
            <div class="pl-4 md:pl-0">
                @if($ticket->status === 'open')
                <span class="inline-flex items-center px-4 py-1.5 rounded-full text-sm font-bold bg-indigo-100 text-indigo-700 border border-indigo-200">Open</span>
                @elseif($ticket->status === 'answered')
                <span class="inline-flex items-center px-4 py-1.5 rounded-full text-sm font-bold bg-amber-100 text-amber-700 border border-amber-200">Answered</span>
                @elseif($ticket->status === 'closed')
                <span class="inline-flex items-center px-4 py-1.5 rounded-full text-sm font-bold bg-slate-100 text-slate-700 border border-slate-200">Closed</span>
                @endif
            </div>
        </div>

        <!-- Replies Thread -->
        <div class="space-y-6">
            @foreach($ticket->replies as $reply)
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden {{ $reply->user->hasRole(['admin', 'super-admin']) ? 'border-l-4 border-l-amber-400' : '' }}">
                <div class="px-6 py-4 border-b border-slate-100 bg-slate-50 flex justify-between items-center">
                    <div class="flex items-center space-x-3">
                        <div class="w-8 h-8 rounded-full flex items-center justify-center font-bold text-sm {{ $reply->user->hasRole(['admin', 'super-admin']) ? 'bg-amber-100 text-amber-700' : 'bg-indigo-100 text-indigo-700' }}">
                            {{ substr($reply->user->name, 0, 1) }}
                        </div>
                        <div>
                            <span class="font-bold text-slate-900">{{ $reply->user->name }}</span>
                            @if($reply->user->hasRole(['admin', 'super-admin']))
                            <span class="ml-2 text-xs font-bold text-amber-600 uppercase tracking-wider">Staff</span>
                            @endif
                        </div>
                    </div>
                    <span class="text-sm text-slate-500 font-medium">{{ $reply->created_at->diffForHumans() }}</span>
                </div>
                <div class="px-6 py-6 text-slate-700 font-medium whitespace-pre-wrap leading-relaxed">{{ $reply->message }}</div>
                @if($reply->attachments->count() > 0)
                <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex flex-wrap gap-3">
                    @foreach($reply->attachments as $attachment)
                        <a href="{{ route('client.tickets.attachment.download', $attachment) }}" class="inline-flex items-center space-x-2 px-3 py-2 bg-white border border-slate-200 rounded-lg text-sm font-medium text-slate-700 hover:text-indigo-600 hover:border-indigo-300 transition-colors shadow-sm">
                            <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" /></svg>
                            <span>{{ $attachment->filename }}</span>
                        </a>
                    @endforeach
                </div>
                @endif
            </div>
            @endforeach
        </div>

        <!-- Reply Form -->
        @if($ticket->status !== 'closed')
        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden mt-8">
            <div class="px-6 py-4 border-b border-slate-200 bg-slate-50">
                <h3 class="font-bold text-slate-900">Post a Reply</h3>
            </div>
            <form action="{{ route('client.tickets.reply', $ticket) }}" method="POST" enctype="multipart/form-data" class="p-6">
                @csrf
                <label for="ticket-reply-message" class="sr-only">Reply message</label>
                <textarea id="ticket-reply-message" name="message" rows="5" required placeholder="Type your message here..." class="w-full bg-white border border-slate-300 rounded-xl px-4 py-3 text-slate-900 placeholder-slate-400 focus:ring-indigo-500 focus:border-indigo-500 shadow-sm font-medium mb-4"></textarea>
                
                <div class="mb-6">
                    <label for="ticket-reply-attachments" class="block text-sm font-bold text-slate-700 mb-2">Attachments (Optional)</label>
                    <input id="ticket-reply-attachments" type="file" name="attachments[]" multiple class="block w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100 transition-colors">
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-3 px-8 rounded-xl shadow-md hover:shadow-lg transition-all">Send Reply</button>
                </div>
            </form>
        </div>
        @else
        <div class="bg-slate-100 border border-slate-200 rounded-2xl p-6 text-center text-slate-500 font-medium mt-8">
            This ticket has been closed. You cannot reply to a closed ticket.
        </div>
        @endif

    </div>
</x-app-layout>
