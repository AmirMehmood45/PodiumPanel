<x-app-layout>
    <x-slot name="header">
        Order New Service
    </x-slot>

    <div class="max-w-4xl mx-auto space-y-8">

        @if(session('status'))
        <div class="bg-emerald-50 text-emerald-700 p-4 rounded-xl border border-emerald-100 font-medium">
            {{ session('status') }}
        </div>
        @endif

        @if(session('error'))
        <div class="bg-rose-50 text-rose-700 p-4 rounded-xl border border-rose-100 font-medium">
            {{ session('error') }}
        </div>
        @endif

        <div class="text-center space-y-4 mb-12">
            <h2 class="text-3xl font-black text-slate-900 tracking-tight">Choose Your Plan</h2>
            <p class="text-lg text-slate-500">Premium hosting and domains to power your business.</p>
        </div>

        @if ($errors->any())
        <div class="bg-rose-50 text-rose-700 p-4 rounded-xl border border-rose-100 font-medium">
            <ul>
                @foreach ($errors->all() as $error)
                    <li>• {{ $error }}</li>
                @endforeach
            </ul>
        </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
            @forelse($products as $product)
            @php
                $pricing = $product->pricings->first();
                $hasPricing = $pricing !== null;
            @endphp
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm hover:shadow-md transition-shadow overflow-hidden flex flex-col">
                <div class="p-8 flex-1">
                    <div class="flex justify-between items-start mb-4">
                        <h3 class="text-xl font-bold text-slate-900">{{ $product->name }}</h3>
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-100">{{ ucfirst($product->type) }}</span>
                    </div>
                    <p class="text-slate-500 text-sm mb-6 min-h-[40px]">{{ $product->description }}</p>

                    <div class="mb-6">
                        @if($product->pricing_type === 'free')
                            <div class="text-3xl font-black text-slate-900">Free</div>
                        @elseif($product->pricing_type === 'one-time' && $hasPricing)
                            <div class="text-3xl font-black text-slate-900">{{ \App\Helpers\CurrencyHelper::format($pricing->monthly) }}</div>
                            <div class="text-sm font-medium text-slate-500">One Time</div>
                        @elseif($product->pricing_type === 'recurring' && $hasPricing)
                            <div class="text-3xl font-black text-slate-900">
                                @if($pricing->monthly)
                                    {{ \App\Helpers\CurrencyHelper::format($pricing->monthly) }}<span class="text-lg font-medium text-slate-500">/mo</span>
                                @elseif($pricing->annually)
                                    {{ \App\Helpers\CurrencyHelper::format($pricing->annually) }}<span class="text-lg font-medium text-slate-500">/yr</span>
                                @endif
                            </div>
                        @else
                            <div class="text-lg font-bold text-rose-600">Pricing Not Configured</div>
                        @endif

                        @if($hasPricing && $pricing->setup_fee > 0)
                            <div class="text-xs font-bold text-slate-400 mt-1">+ {{ \App\Helpers\CurrencyHelper::format($pricing->setup_fee) }} Setup Fee</div>
                        @endif
                    </div>
                </div>

                <div class="p-6 bg-slate-50/50 border-t border-slate-100">
                    <form action="{{ route('client.services.store') }}" method="POST" class="space-y-4">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">

                        @if($product->require_domain)
                        <div>
                            <label for="domain-{{ $product->id }}" class="block text-xs font-bold text-slate-700 mb-1">Domain Name Required</label>
                            <input id="domain-{{ $product->id }}" type="text" name="domain" placeholder="example.com" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm" required>
                        </div>
                        @endif

                        <div>
                            <label for="billing-cycle-{{ $product->id }}" class="block text-xs font-bold text-slate-700 mb-1">Billing Cycle</label>
                            <select id="billing-cycle-{{ $product->id }}" name="billing_cycle" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm font-medium" required>
                                @if($product->pricing_type === 'free')
                                    <option value="free">Free Account</option>
                                @elseif($product->pricing_type === 'one-time')
                                    <option value="one-time">One Time Payment</option>
                                @elseif($product->pricing_type === 'recurring' && $hasPricing)
                                    @if($pricing->monthly)<option value="monthly">Monthly ({{ \App\Helpers\CurrencyHelper::format($pricing->monthly) }})</option>@endif
                                    @if($pricing->quarterly)<option value="quarterly">Quarterly ({{ \App\Helpers\CurrencyHelper::format($pricing->quarterly) }})</option>@endif
                                    @if($pricing->semi_annually)<option value="semi_annually">Semi-Annually ({{ \App\Helpers\CurrencyHelper::format($pricing->semi_annually) }})</option>@endif
                                    @if($pricing->annually)<option value="annually">Annually ({{ \App\Helpers\CurrencyHelper::format($pricing->annually) }})</option>@endif
                                    @if($pricing->biennially)<option value="biennially">Biennially ({{ \App\Helpers\CurrencyHelper::format($pricing->biennially) }})</option>@endif
                                    @if($pricing->triennially)<option value="triennially">Triennially ({{ \App\Helpers\CurrencyHelper::format($pricing->triennially) }})</option>@endif
                                @endif
                            </select>
                        </div>

                        @if($product->addons->isNotEmpty())
                        <div class="space-y-2">
                            <div class="text-xs font-bold text-slate-700">Available Addons</div>
                            @foreach($product->addons as $addon)
                                <label class="flex items-start gap-3 text-sm text-slate-700">
                                    <input type="checkbox" name="addons[]" value="{{ $addon->id }}" class="mt-1 rounded text-indigo-600">
                                    <span>
                                        <span class="font-semibold">{{ $addon->name }}</span>
                                        <span class="block text-xs text-slate-500">
                                            {{ \App\Helpers\CurrencyHelper::format($addon->pricing_monthly) }}/mo or {{ \App\Helpers\CurrencyHelper::format($addon->pricing_annually) }}/yr
                                            @if((float) $addon->setup_fee > 0)
                                                + {{ \App\Helpers\CurrencyHelper::format($addon->setup_fee) }} setup
                                            @endif
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                        @endif

                        @foreach($product->configurableOptionGroups as $group)
                            @foreach($group->options as $option)
                                <div>
                                    <label for="configurable-option-{{ $product->id }}-{{ $option->id }}" class="block text-xs font-bold text-slate-700 mb-1">{{ $option->name }}</label>
                                    <select id="configurable-option-{{ $product->id }}-{{ $option->id }}" name="configurable_options[{{ $option->id }}]" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm font-medium">
                                        @foreach($option->values as $value)
                                            <option value="{{ $value->id }}">
                                                {{ $value->name }}
                                                @if((float) $value->pricing_monthly > 0 || (float) $value->pricing_annually > 0)
                                                    (+{{ \App\Helpers\CurrencyHelper::format($value->pricing_monthly) }}/mo, {{ \App\Helpers\CurrencyHelper::format($value->pricing_annually) }}/yr)
                                                @endif
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @endforeach
                        @endforeach

                        @if($product->pricing_type !== 'free')
                        <div>
                            <label for="coupon-code-{{ $product->id }}" class="block text-xs font-bold text-slate-700 mb-1">Coupon Code</label>
                            <input id="coupon-code-{{ $product->id }}" type="text" name="coupon_code" value="{{ old('coupon_code') }}" class="w-full rounded-lg border-slate-300 focus:border-indigo-500 focus:ring-indigo-500 shadow-sm text-sm uppercase" autocomplete="off">
                        </div>
                        @endif

                        <button type="submit" class="w-full bg-indigo-600 hover:bg-indigo-500 text-white font-bold py-3 px-4 rounded-xl shadow-sm transition-colors" {{ (!$hasPricing && $product->pricing_type !== 'free') ? 'disabled' : '' }}>
                            Order Now
                        </button>
                    </form>
                </div>
            </div>
            @empty
            <div class="col-span-2 text-center py-12 bg-white rounded-2xl border border-slate-200">
                <p class="text-slate-500 text-lg">No products available for purchase at this time.</p>
            </div>
            @endforelse
        </div>
    </div>
</x-app-layout>
