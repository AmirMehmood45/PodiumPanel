<section>
    <header>
        <h2 class="text-lg font-medium text-gray-900">
            {{ __('Notification Preferences') }}
        </h2>

        <p class="mt-1 text-sm text-gray-600">
            {{ __('Manage your email notification settings.') }}
        </p>
    </header>

    <form method="post" action="{{ route('profile.notifications.update') }}" class="mt-6 space-y-6">
        @csrf
        @method('patch')

        @php
            $prefs = $user->notification_preferences ?? [];
        @endphp

        <div>
            <label class="inline-flex items-center">
                <input type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="notifications[marketing]" value="1" {{ ($prefs['marketing'] ?? true) ? 'checked' : '' }}>
                <span class="ml-2 text-sm text-gray-600">{{ __('Marketing & Promotional Emails') }}</span>
            </label>
        </div>

        <div>
            <label class="inline-flex items-center">
                <input type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="notifications[invoices]" value="1" {{ ($prefs['invoices'] ?? true) ? 'checked' : '' }}>
                <span class="ml-2 text-sm text-gray-600">{{ __('Invoice & Billing Notifications') }}</span>
            </label>
        </div>

        <div>
            <label class="inline-flex items-center">
                <input type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" name="notifications[tickets]" value="1" {{ ($prefs['tickets'] ?? true) ? 'checked' : '' }}>
                <span class="ml-2 text-sm text-gray-600">{{ __('Support Ticket Updates') }}</span>
            </label>
        </div>
        
        <div>
            <label class="inline-flex items-center">
                <input type="checkbox" class="rounded border-gray-300 text-indigo-600 shadow-sm focus:ring-indigo-500" disabled checked>
                <span class="ml-2 text-sm text-gray-400">{{ __('Account Security & Suspension Notices (Mandatory)') }}</span>
            </label>
        </div>

        <div class="flex items-center gap-4">
            <x-primary-button>{{ __('Save Preferences') }}</x-primary-button>

            @if (session('status') === 'notifications-updated')
                <p
                    x-data="{ show: true }"
                    x-show="show"
                    x-transition
                    x-init="setTimeout(() => show = false, 2000)"
                    class="text-sm text-gray-600"
                >{{ __('Saved.') }}</p>
            @endif
        </div>
    </form>
</section>
