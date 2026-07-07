<x-app-layout>
    <x-slot name="header">
        Edit Product: {{ $product->name }}
    </x-slot>

    <div class="max-w-4xl mx-auto">
        <form action="{{ route('admin.products.update', $product) }}" method="POST" class="space-y-8">
            @csrf
            @method('PUT')
            
            @if ($errors->any())
            <div class="bg-rose-50 text-rose-700 p-4 rounded-xl border border-rose-100 font-medium">
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>• {{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            @endif

            <!-- Basic Details -->
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6">
                <h2 class="text-lg font-bold text-slate-900 mb-6">Basic Details</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Product Name</label>
                        <input type="text" name="name" value="{{ old('name', $product->name) }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">WHM Package (Auto-Synced from Server)</label>
                        @if(empty($whmPackages))
                            <select name="whm_package" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm bg-slate-50 text-slate-500">
                                <option value="">No Active Server or Packages Found</option>
                            </select>
                            <p class="text-xs text-rose-500 mt-1">Please add an active server in the Servers menu to sync packages automatically.</p>
                        @else
                            <select name="whm_package" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                                <option value="">Custom / No Package</option>
                                @foreach($whmPackages as $pkg)
                                    <option value="{{ $pkg }}" {{ old('whm_package', $product->whm_package) == $pkg ? 'selected' : '' }}>{{ $pkg }}</option>
                                @endforeach
                            </select>
                        @endif
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 mt-6">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Product Type</label>
                        <select name="type" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" required>
                            <option value="hosting" {{ old('type', $product->type) == 'hosting' ? 'selected' : '' }}>Hosting Account</option>
                            <option value="domain" {{ old('type', $product->type) == 'domain' ? 'selected' : '' }}>Domain Registration</option>
                            <option value="addon" {{ old('type', $product->type) == 'addon' ? 'selected' : '' }}>Product Addon</option>
                        </select>
                    </div>
                    <div class="md:col-span-2">
                        <label class="block text-sm font-bold text-slate-700 mb-2">Description</label>
                        <textarea name="description" rows="3" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">{{ old('description', $product->description) }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Provisioning & Automation -->
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6">
                <h2 class="text-lg font-bold text-slate-900 mb-6">Automation Rules</h2>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-sm font-bold text-slate-700 mb-2">Auto Setup Configuration</label>
                        <select name="auto_setup" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                            <option value="payment" {{ old('auto_setup', $product->auto_setup) == 'payment' ? 'selected' : '' }}>Automatically setup the product as soon as the first payment is received</option>
                            <option value="accept" {{ old('auto_setup', $product->auto_setup) == 'accept' ? 'selected' : '' }}>Automatically setup the product when you manually accept the pending order</option>
                            <option value="manual" {{ old('auto_setup', $product->auto_setup) == 'manual' ? 'selected' : '' }}>Do not automatically setup this product</option>
                        </select>
                    </div>
                    <div class="space-y-4">
                        <label class="flex items-center space-x-3 mt-8">
                            <input type="checkbox" name="require_domain" value="1" {{ old('require_domain', $product->require_domain) ? 'checked' : '' }} class="rounded text-indigo-600 focus:ring-indigo-500 w-5 h-5 border-slate-300">
                            <span class="text-sm font-bold text-slate-700">Require Domain Registration</span>
                        </label>
                        <label class="flex items-center space-x-3">
                            <input type="checkbox" name="is_active" value="1" {{ old('is_active', $product->is_active) ? 'checked' : '' }} class="rounded text-indigo-600 focus:ring-indigo-500 w-5 h-5 border-slate-300">
                            <span class="text-sm font-bold text-slate-700">Product is Active (Hidden if unchecked)</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Pricing Configuration -->
            @php
                $pricing = $product->pricings->first();
                $selectedPricingType = old('pricing_type', $product->pricing_type);
            @endphp
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6" data-pricing-config>
                <h2 class="text-lg font-bold text-slate-900 mb-6">Pricing Configuration</h2>
                
                <div class="mb-6">
                    <label class="block text-sm font-bold text-slate-700 mb-2">Payment Type</label>
                    <select name="pricing_type" data-pricing-type class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                        <option value="free" {{ $selectedPricingType === 'free' ? 'selected' : '' }}>Free</option>
                        <option value="one-time" {{ $selectedPricingType === 'one-time' ? 'selected' : '' }}>One Time</option>
                        <option value="recurring" {{ $selectedPricingType === 'recurring' ? 'selected' : '' }}>Recurring</option>
                    </select>
                </div>

                <div data-pricing-visible="paid" aria-hidden="{{ $selectedPricingType === 'free' ? 'true' : 'false' }}" class="{{ $selectedPricingType === 'free' ? 'hidden ' : '' }}space-y-6">
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">Currency</label>
                            <select name="currency_code" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                                @foreach(\App\Models\Currency::all() as $currency)
                                    <option value="{{ $currency->code }}" {{ old('currency_code', $pricing->currency_code ?? 'USD') == $currency->code ? 'selected' : '' }}>{{ $currency->code }} - {{ $currency->prefix }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">Setup Fee</label>
                            <input type="number" step="0.01" name="setup_fee" value="{{ old('setup_fee', $pricing->setup_fee ?? '0.00') }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                        </div>
                    </div>

                    <div data-pricing-visible="recurring" aria-hidden="{{ $selectedPricingType === 'recurring' ? 'false' : 'true' }}" class="{{ $selectedPricingType === 'recurring' ? '' : 'hidden ' }}grid grid-cols-2 md:grid-cols-3 gap-4 border-t border-slate-100 pt-6">
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">Monthly</label>
                            <input type="number" step="0.01" name="monthly" value="{{ old('monthly', $pricing->monthly ?? '') }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" placeholder="-1.00 for disable">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">Quarterly</label>
                            <input type="number" step="0.01" name="quarterly" value="{{ old('quarterly', $pricing->quarterly ?? '') }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">Semi-Annually</label>
                            <input type="number" step="0.01" name="semi_annually" value="{{ old('semi_annually', $pricing->semi_annually ?? '') }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">Annually</label>
                            <input type="number" step="0.01" name="annually" value="{{ old('annually', $pricing->annually ?? '') }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">Biennially</label>
                            <input type="number" step="0.01" name="biennially" value="{{ old('biennially', $pricing->biennially ?? '') }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">Triennially</label>
                            <input type="number" step="0.01" name="triennially" value="{{ old('triennially', $pricing->triennially ?? '') }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm">
                        </div>
                    </div>
                    
                    <div data-pricing-visible="one-time" aria-hidden="{{ $selectedPricingType === 'one-time' ? 'false' : 'true' }}" class="{{ $selectedPricingType === 'one-time' ? '' : 'hidden ' }}grid grid-cols-2 md:grid-cols-4 gap-4 border-t border-slate-100 pt-6">
                        <div>
                            <label class="block text-xs font-bold text-slate-500 mb-1">One Time Price</label>
                            <input type="number" step="0.01" name="monthly" value="{{ old('monthly', $pricing->monthly ?? '') }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm" placeholder="Amount">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Addons & Configurable Options -->
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-lg font-bold text-slate-900">Addons & Configurable Options</h2>
                    <div class="text-xs text-slate-500 space-x-3">
                        <a href="{{ route('admin.product-addons.index') }}" class="text-indigo-600 font-semibold">Manage addons</a>
                        <a href="{{ route('admin.configurable-option-groups.index') }}" class="text-indigo-600 font-semibold">Manage options</a>
                    </div>
                </div>

                @php
                    $selectedAddons = old('product_addons', $product->addons->pluck('id')->all());
                    $selectedGroups = old('configurable_option_groups', $product->configurableOptionGroups->pluck('id')->all());
                @endphp

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <h3 class="text-sm font-bold text-slate-700 mb-3">Product Addons</h3>
                        <div class="space-y-2">
                            @forelse($addons as $addon)
                                <label class="flex items-start gap-3 text-sm">
                                    <input type="checkbox" name="product_addons[]" value="{{ $addon->id }}" @checked(in_array($addon->id, $selectedAddons)) class="mt-1 rounded text-indigo-600">
                                    <span>
                                        <span class="font-semibold text-slate-800">{{ $addon->name }}</span>
                                        <span class="block text-xs text-slate-500">{{ \App\Helpers\CurrencyHelper::format($addon->pricing_monthly) }}/mo, {{ \App\Helpers\CurrencyHelper::format($addon->pricing_annually) }}/yr</span>
                                    </span>
                                </label>
                            @empty
                                <p class="text-sm text-slate-500">No addons configured.</p>
                            @endforelse
                        </div>
                    </div>

                    <div>
                        <h3 class="text-sm font-bold text-slate-700 mb-3">Configurable Option Groups</h3>
                        <div class="space-y-2">
                            @forelse($optionGroups as $group)
                                <label class="flex items-start gap-3 text-sm">
                                    <input type="checkbox" name="configurable_option_groups[]" value="{{ $group->id }}" @checked(in_array($group->id, $selectedGroups)) class="mt-1 rounded text-indigo-600">
                                    <span>
                                        <span class="font-semibold text-slate-800">{{ $group->name }}</span>
                                        <span class="block text-xs text-slate-500">{{ $group->options->count() }} option(s)</span>
                                    </span>
                                </label>
                            @empty
                                <p class="text-sm text-slate-500">No option groups configured.</p>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-end space-x-4">
                <a href="{{ route('admin.products.index') }}" class="px-6 py-3 border border-slate-300 text-slate-700 rounded-xl font-bold hover:bg-slate-50 transition-colors">Cancel</a>
                <button type="submit" class="px-6 py-3 bg-indigo-600 text-white rounded-xl font-bold shadow-md hover:bg-indigo-500 hover:shadow-lg transition-all">Save Changes</button>
            </div>
        </form>
    </div>
</x-app-layout>
