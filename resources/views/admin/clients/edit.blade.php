<x-app-layout>
    <x-slot name="header">
        Edit Client: {{ $client->name }}
    </x-slot>

    <div class="max-w-4xl mx-auto">
        <form action="{{ route('admin.clients.update', $client) }}" method="POST" class="space-y-8">
            @method('PUT')
            @include('admin.clients._form', [
                'mode' => 'edit',
                'submitLabel' => 'Save Client',
            ])
        </form>
    </div>
</x-app-layout>
