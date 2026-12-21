@props(['type'])

@if(session($type))
<div {{ $attributes->merge(['class' => 'p-4 mb-4 rounded-lg text-sm ' . ($type === 'success' ? 'bg-emerald-50 text-emerald-800 border border-emerald-200' : 'bg-rose-50 text-rose-800 border border-rose-200')]) }}>
    <div class="flex items-center">
        @if($type === 'success')
            <svg class="w-5 h-5 mr-2 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
            </svg>
        @else
            <svg class="w-5 h-5 mr-2 text-rose-600" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
        @endif
        <span class="font-medium">{{ session($type) }}</span>
    </div>
</div>
@endif
