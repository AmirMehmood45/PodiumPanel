<x-exampleplugin::layouts.master>
    <main>
        <h1>{{ $module['name'] }} Module</h1>

        <dl>
            <dt>Alias</dt>
            <dd>{{ $module['alias'] }}</dd>
            <dt>Version</dt>
            <dd>{{ $module['version'] }}</dd>
        </dl>
    </main>
</x-exampleplugin::layouts.master>
