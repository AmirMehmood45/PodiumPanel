<x-app-layout>
    <x-slot name="header">
        Global Settings
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-6">
        @if(session('status'))
        <div class="bg-emerald-50 text-emerald-700 p-4 rounded-xl border border-emerald-100 font-medium">
            {{ session('status') }}
        </div>
        @endif

        <form action="{{ route('admin.settings.update') }}" method="POST" enctype="multipart/form-data" class="space-y-8">
            @csrf
            
            <!-- General Settings -->
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6">
                <h2 class="text-lg font-bold text-slate-900 mb-6">General Details</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="company-name" class="block text-sm font-bold text-slate-700 mb-2">Company Name</label>
                        <input id="company-name" type="text" name="company_name" value="{{ $settings->get('company_name')->value ?? 'My Company' }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
                    </div>
                    <div>
                        <label for="company-email" class="block text-sm font-bold text-slate-700 mb-2">Company Email</label>
                        <input id="company-email" type="email" name="company_email" value="{{ $settings->get('company_email')->value ?? 'admin@example.com' }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
                    </div>
                    <div class="md:col-span-2">
                        <label for="company-logo" class="block text-sm font-bold text-slate-700 mb-2">Company Logo</label>
                        @if(isset($settings['company_logo']) && $settings['company_logo']->value)
                            <div class="mb-3">
                                <img src="{{ filter_var($settings['company_logo']->value, FILTER_VALIDATE_URL) ? $settings['company_logo']->value : asset('storage/' . $settings['company_logo']->value) }}" alt="Company Logo" class="h-24 rounded shadow-sm border border-slate-200 p-1 bg-white object-contain">
                            </div>
                        @endif
                        <input id="company-logo" type="file" name="company_logo" accept="image/*" class="w-full rounded-lg border border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm p-2 bg-white text-sm cursor-pointer">
                    </div>
                </div>
            </div>

            <!-- Billing & Currency -->
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6">
                <h2 class="text-lg font-bold text-slate-900 mb-6">Billing & Currency</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="currency-code" class="block text-sm font-bold text-slate-700 mb-2">Default Currency Code</label>
                        <input id="currency-code" type="text" name="currency_code" value="{{ $settings->get('currency_code')->value ?? 'USD' }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
                    </div>
                    <div>
                        <label for="currency-symbol" class="block text-sm font-bold text-slate-700 mb-2">Currency Symbol</label>
                        <input id="currency-symbol" type="text" name="currency_symbol" value="{{ $settings->get('currency_symbol')->value ?? '$' }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
                    </div>
                    <div>
                        <label for="invoice-generation-days" class="block text-sm font-bold text-slate-700 mb-2">Invoice Generation</label>
                        <select id="invoice-generation-days" name="invoice_generation_days" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
                            <option value="7" {{ ($settings->get('invoice_generation_days')->value ?? '7') == '7' ? 'selected' : '' }}>7 days before due</option>
                            <option value="14" {{ ($settings->get('invoice_generation_days')->value ?? '7') == '14' ? 'selected' : '' }}>14 days before due</option>
                            <option value="30" {{ ($settings->get('invoice_generation_days')->value ?? '7') == '30' ? 'selected' : '' }}>30 days before due</option>
                        </select>
                    </div>
                    <div>
                        <label for="late-fee-percentage" class="block text-sm font-bold text-slate-700 mb-2">Late Fee Percentage (%)</label>
                        <input id="late-fee-percentage" type="number" step="0.01" name="late_fee_percentage" value="{{ $settings->get('late_fee_percentage')->value ?? '10.00' }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
                    </div>
                </div>
            </div>

            <!-- Brand & UI Customization -->
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6">
                <h2 class="text-lg font-bold text-slate-900 mb-6">Brand & UI Customization</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label id="brand-color-label" class="block text-sm font-bold text-slate-700 mb-2">Primary Brand Color (Hex)</label>
                        <div class="flex items-center space-x-3">
                            <input id="brandColorPicker" aria-labelledby="brand-color-label" type="color" name="brand_color" value="{{ $settings->get('brand_color')->value ?? '#4f46e5' }}" class="h-10 w-10 rounded border-slate-300 cursor-pointer shadow-sm" data-sync-value-target="#brandColorText">
                            <input id="brandColorText" aria-labelledby="brand-color-label" type="text" name="brand_color_text" value="{{ $settings->get('brand_color')->value ?? '#4f46e5' }}" class="flex-1 rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" data-sync-value-target="#brandColorPicker">
                        </div>
                        <p class="mt-2 text-xs text-slate-500">This changes the main accent color (default is Indigo #4f46e5) across the entire platform.</p>
                    </div>
                </div>
            </div>

            <!-- Automation -->
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6">
                <h2 class="text-lg font-bold text-slate-900 mb-6">Automation</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="suspension-days" class="block text-sm font-bold text-slate-700 mb-2">Suspend Services</label>
                        <select id="suspension-days" name="suspension_days" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
                            <option value="0" {{ ($settings->get('suspension_days')->value ?? '3') == '0' ? 'selected' : '' }}>Disable Auto-Suspend</option>
                            <option value="1" {{ ($settings->get('suspension_days')->value ?? '3') == '1' ? 'selected' : '' }}>1 day overdue</option>
                            <option value="3" {{ ($settings->get('suspension_days')->value ?? '3') == '3' ? 'selected' : '' }}>3 days overdue</option>
                            <option value="7" {{ ($settings->get('suspension_days')->value ?? '3') == '7' ? 'selected' : '' }}>7 days overdue</option>
                        </select>
                    </div>
                    <div>
                        <label for="termination-days" class="block text-sm font-bold text-slate-700 mb-2">Terminate Services</label>
                        <select id="termination-days" name="termination_days" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
                            <option value="0" {{ ($settings->get('termination_days')->value ?? '14') == '0' ? 'selected' : '' }}>Disable Auto-Terminate</option>
                            <option value="14" {{ ($settings->get('termination_days')->value ?? '14') == '14' ? 'selected' : '' }}>14 days overdue</option>
                            <option value="30" {{ ($settings->get('termination_days')->value ?? '14') == '30' ? 'selected' : '' }}>30 days overdue</option>
                        </select>
                    </div>
                </div>
            </div>
            <!-- Server & Integrations -->
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6">
                <h2 class="text-lg font-bold text-slate-900 mb-6">WHM / cPanel Server Connection</h2>
                
                <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl">
                    <p class="text-sm text-slate-600 font-medium flex items-center">
                        <svg class="w-5 h-5 text-indigo-500 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                        For security reasons, WHM Host, Username, and API Token are strictly managed in the <code>.env</code> file.
                    </p>
                </div>
            </div>

            <!-- Modules -->
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6">
                <h2 class="text-lg font-bold text-slate-900 mb-6">Modules</h2>

                <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between gap-4">
                    <div>
                        <h3 class="font-bold text-slate-800">Module Marketplace</h3>
                        <p class="text-sm text-slate-500 mt-1">
                            Signed packages and installed module states. Package verification uses
                            <code>MODULE_MARKETPLACE_SIGNING_KEY</code> from the environment.
                        </p>
                    </div>
                    <a href="{{ route('admin.module-marketplace.index') }}" class="px-4 py-2 bg-indigo-600 text-white rounded-lg text-sm font-bold hover:bg-indigo-500">Open</a>
                </div>
            </div>

            <!-- Fraud Protection -->
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6">
                <h2 class="text-lg font-bold text-slate-900 mb-6">Fraud Protection</h2>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label for="fraud-failure-policy" class="block text-sm font-bold text-slate-700 mb-2">MaxMind Failure Policy</label>
                        <select id="fraud-failure-policy" name="fraud_failure_policy" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
                            @php($fraudPolicy = $settings->get('fraud_failure_policy')->value ?? 'fail_open')
                            <option value="fail_open" {{ $fraudPolicy === 'fail_open' ? 'selected' : '' }}>Fail Open</option>
                            <option value="fail_closed" {{ $fraudPolicy === 'fail_closed' ? 'selected' : '' }}>Fail Closed</option>
                            <option value="manual_review" {{ $fraudPolicy === 'manual_review' ? 'selected' : '' }}>Manual Review</option>
                        </select>
                    </div>
                    <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl">
                        <p class="text-sm text-slate-600 font-medium">
                            MaxMind credentials stay in settings or <code>.env</code>. This policy controls missing credentials and API failures.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Payment Gateways -->
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6">
                <h2 class="text-lg font-bold text-slate-900 mb-6">Payment Gateways</h2>
                
                <div class="space-y-6">
                    <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between">
                        <div>
                            <h3 class="font-bold text-slate-800">Stripe Configuration</h3>
                            <p class="text-sm text-slate-500 mt-1">Stripe keys are securely managed in the <code>.env</code> file.</p>
                        </div>
                        <span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-xs font-bold">Configured via .env</span>
                    </div>

                    <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between">
                        <div>
                            <h3 class="font-bold text-slate-800">PayPal Configuration</h3>
                            <p class="text-sm text-slate-500 mt-1">PayPal credentials are securely managed in the <code>.env</code> file.</p>
                        </div>
                        <span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-xs font-bold">Configured via .env</span>
                    </div>

                    <div class="p-4 bg-slate-50 border border-slate-200 rounded-xl flex items-center justify-between">
                        <div>
                            <h3 class="font-bold text-slate-800">JazzCash Configuration</h3>
                            <p class="text-sm text-slate-500 mt-1">JazzCash merchant ID, password, and salt are securely managed in the <code>.env</code> file.</p>
                        </div>
                        <span class="px-3 py-1 bg-green-100 text-green-700 rounded-full text-xs font-bold">Configured via .env</span>
                    </div>
                </div>
            </div>
            <div class="flex justify-end space-x-4">
                <button type="submit" class="px-8 py-3 bg-indigo-600 text-white rounded-xl font-bold shadow-md hover:bg-indigo-500 hover:shadow-lg transition-all">Save All Settings</button>
            </div>
        </form>
    </div>
</x-app-layout>
