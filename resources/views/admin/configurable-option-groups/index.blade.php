<x-app-layout>
    <x-slot name="header">Configurable Options</x-slot>

    <div class="max-w-7xl mx-auto space-y-6">
        @if(session('status'))
            <div class="bg-emerald-50 text-emerald-700 p-4 rounded border border-emerald-100 font-medium">{{ session('status') }}</div>
        @endif
        @if($errors->any())
            <div class="bg-rose-50 text-rose-700 p-4 rounded border border-rose-100 font-medium">{{ $errors->first() }}</div>
        @endif

        <div class="bg-white border border-slate-200 shadow-sm p-6">
            <h2 class="text-lg font-bold text-slate-900 mb-4">Create Option Group</h2>
            <form method="POST" action="{{ route('admin.configurable-option-groups.store') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <input type="text" name="name" placeholder="Group name" class="rounded-md border-slate-300 text-sm" required>
                    <input type="text" name="description" placeholder="Description" class="rounded-md border-slate-300 text-sm">
                </div>
                <div class="border border-slate-200 rounded p-4 space-y-3">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <input type="text" name="options[0][name]" placeholder="Option name, e.g. RAM" class="rounded-md border-slate-300 text-sm" required>
                        <select name="options[0][type]" class="rounded-md border-slate-300 text-sm">
                            <option value="dropdown">Dropdown</option>
                            <option value="radio">Radio</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                        <input type="text" name="options[0][values][0][name]" placeholder="Value, e.g. 4 GB" class="rounded-md border-slate-300 text-sm" required>
                        <input type="number" step="0.01" min="0" name="options[0][values][0][pricing_monthly]" placeholder="Monthly" class="rounded-md border-slate-300 text-sm">
                        <input type="number" step="0.01" min="0" name="options[0][values][0][pricing_annually]" placeholder="Annually" class="rounded-md border-slate-300 text-sm">
                    </div>
                </div>
                <button type="submit" class="rounded bg-indigo-600 text-white text-sm font-semibold px-4 py-2">Create Group</button>
            </form>
        </div>

        <div class="space-y-4">
            @forelse($groups as $group)
                <div class="bg-white border border-slate-200 shadow-sm p-6">
                    <form id="group-{{ $group->id }}" method="POST" action="{{ route('admin.configurable-option-groups.update', $group) }}" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <input type="text" name="name" value="{{ $group->name }}" class="rounded-md border-slate-300 text-sm font-semibold" required>
                            <input type="text" name="description" value="{{ $group->description }}" class="rounded-md border-slate-300 text-sm">
                        </div>
                        @foreach($group->options as $optionIndex => $option)
                            <div class="border border-slate-200 rounded p-4 space-y-3">
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                    <input type="text" name="options[{{ $optionIndex }}][name]" value="{{ $option->name }}" class="rounded-md border-slate-300 text-sm" required>
                                    <select name="options[{{ $optionIndex }}][type]" class="rounded-md border-slate-300 text-sm">
                                        <option value="dropdown" @selected($option->type === 'dropdown')>Dropdown</option>
                                        <option value="radio" @selected($option->type === 'radio')>Radio</option>
                                    </select>
                                </div>
                                @foreach($option->values as $valueIndex => $value)
                                    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
                                        <input type="text" name="options[{{ $optionIndex }}][values][{{ $valueIndex }}][name]" value="{{ $value->name }}" class="rounded-md border-slate-300 text-sm" required>
                                        <input type="number" step="0.01" min="0" name="options[{{ $optionIndex }}][values][{{ $valueIndex }}][pricing_monthly]" value="{{ $value->pricing_monthly }}" class="rounded-md border-slate-300 text-sm">
                                        <input type="number" step="0.01" min="0" name="options[{{ $optionIndex }}][values][{{ $valueIndex }}][pricing_annually]" value="{{ $value->pricing_annually }}" class="rounded-md border-slate-300 text-sm">
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </form>
                    <div class="mt-4 flex justify-between items-center">
                        <div class="text-xs text-slate-500">{{ $group->products_count }} assigned product(s)</div>
                        <div class="space-x-3">
                            <button form="group-{{ $group->id }}" type="submit" class="text-indigo-600 text-xs font-bold uppercase">Save</button>
                            <form method="POST" action="{{ route('admin.configurable-option-groups.destroy', $group) }}" class="inline" data-confirm="Delete this option group?">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="text-rose-600 text-xs font-bold uppercase">Delete</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="bg-white border border-slate-200 shadow-sm p-8 text-center text-slate-500">No configurable option groups configured.</div>
            @endforelse
        </div>

        {{ $groups->links() }}
    </div>
</x-app-layout>
