<x-app-layout>
    <x-slot name="header">
        Add Client
    </x-slot>

    <div class="max-w-4xl mx-auto">
        <form action="{{ route('admin.clients.store') }}" method="POST" class="space-y-8">
            @include('admin.clients._form', [
                'mode' => 'create',
                'submitLabel' => 'Create Client',
            ])
        </form>
    </div>
</x-app-layout>
