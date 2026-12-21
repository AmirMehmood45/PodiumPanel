<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @php
            $companyName = \App\Models\Setting::getValue('company_name', config('app.name', 'WHMCS Enterprise'));
            $companyLogo = \App\Models\Setting::getValue('company_logo');
        @endphp

        <title>{{ $companyName }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        @php
            $brandColor = \App\Models\Setting::getValue('brand_color');
            $palette = $brandColor ? \App\Helpers\ColorHelper::generatePalette($brandColor) : null;
        @endphp

        @if($palette)
        <style>
            :root {
                --color-brand-50: {{ $palette[50] }};
                --color-brand-100: {{ $palette[100] }};
                --color-brand-200: {{ $palette[200] }};
                --color-brand-300: {{ $palette[300] }};
                --color-brand-400: {{ $palette[400] }};
                --color-brand-500: {{ $palette[500] }};
                --color-brand-600: {{ $palette[600] }};
                --color-brand-700: {{ $palette[700] }};
                --color-brand-800: {{ $palette[800] }};
                --color-brand-900: {{ $palette[900] }};
            }
        </style>
        @endif
    </head>
    <body class="font-sans antialiased bg-slate-50 text-slate-800 selection:bg-indigo-500/30">
        <div class="min-h-screen flex" data-mobile-sidebar data-brand-shell>

            <!-- Mobile Sidebar Overlay -->
            <div data-mobile-sidebar-overlay data-mobile-sidebar-close aria-hidden="true" class="hidden fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-40 md:hidden opacity-0 transition-opacity ease-linear duration-300"></div>

            <!-- Mobile Sidebar -->
            <aside id="mobile-sidebar" data-mobile-sidebar-panel aria-hidden="true" class="hidden fixed inset-y-0 left-0 w-72 flex flex-col bg-white border-r border-slate-200 shadow-xl z-50 md:hidden transform -translate-x-full transition-transform duration-300 ease-in-out">
                <div class="h-20 flex items-center justify-between px-8 border-b border-slate-200">
                    <div class="flex items-center min-w-0">
                        @if($companyLogo)
                            <img src="{{ filter_var($companyLogo, FILTER_VALIDATE_URL) ? $companyLogo : asset('storage/' . $companyLogo) }}" alt="HostingPodium" class="h-12 w-12 shrink-0 object-contain">
                            <span class="ml-3 max-w-[155px] text-sm font-extrabold leading-tight tracking-tight text-slate-900">PodiumPanel<br><span class="text-[10px] font-bold uppercase tracking-[0.14em] text-indigo-600">Community Edition</span></span>
                        @else
                            <div class="w-10 h-10 rounded-xl flex items-center justify-center shadow-md" style="background: linear-gradient(135deg, var(--color-brand-500, #4f46e5), var(--color-brand-700, #3730a3)); box-shadow: 0 10px 18px color-mix(in srgb, var(--color-brand-500, #4f46e5) 22%, transparent);">
                                <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                            </div>
                            <span class="ml-4 max-w-[155px] whitespace-normal font-bold text-base leading-tight tracking-tight text-slate-900">{{ $companyName }}</span>
                        @endif
                    </div>
                    <button type="button" data-mobile-sidebar-close aria-label="Close navigation menu" aria-controls="mobile-sidebar" class="text-slate-500 hover:text-slate-800">
                        <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" /></svg>
                    </button>
                </div>

                <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto">
                    @include('layouts.sidebar-links')
                </nav>

                <div class="p-4 border-t border-slate-200">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex items-center w-full font-medium px-4 py-3 rounded-xl transition-all duration-300 text-slate-500 hover:text-rose-600 hover:bg-rose-50">
                            <svg class="w-5 h-5 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
                            Log Out
                        </button>
                    </form>
                </div>
            </aside>

            <!-- Premium Sidebar (Desktop) -->
            <aside class="w-72 hidden md:flex flex-col bg-white border-r border-slate-200 backdrop-blur-xl shadow-sm z-40 shrink-0">
                <div class="h-20 flex items-center px-8 border-b border-slate-200">
                    <div class="flex items-center min-w-0">
                    @if($companyLogo)
                        <img src="{{ filter_var($companyLogo, FILTER_VALIDATE_URL) ? $companyLogo : asset('storage/' . $companyLogo) }}" alt="HostingPodium" class="h-12 w-12 shrink-0 object-contain">
                        <span class="ml-3 max-w-[155px] text-sm font-extrabold leading-tight tracking-tight text-slate-900">PodiumPanel<br><span class="text-[10px] font-bold uppercase tracking-[0.14em] text-indigo-600">Community Edition</span></span>
                    @else
                        <div class="w-10 h-10 rounded-xl flex items-center justify-center shadow-md shrink-0" style="background: linear-gradient(135deg, var(--color-brand-500, #4f46e5), var(--color-brand-700, #3730a3)); box-shadow: 0 10px 18px color-mix(in srgb, var(--color-brand-500, #4f46e5) 22%, transparent);">
                            <svg class="w-6 h-6 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                        </div>
                        <span class="ml-4 max-w-[155px] whitespace-normal font-bold text-base leading-tight tracking-tight text-slate-900">{{ $companyName }}</span>
                    @endif
                    </div>
                </div>

                <nav class="flex-1 px-4 py-6 space-y-2 overflow-y-auto">
                    @include('layouts.sidebar-links')
                </nav>

                <div class="p-4 border-t border-slate-200">
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="flex items-center w-full font-medium px-4 py-3 rounded-xl transition-all duration-300 text-slate-500 hover:text-rose-600 hover:bg-rose-50">
                            <svg class="w-5 h-5 mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
                            Log Out
                        </button>
                    </form>
                </div>
            </aside>

            <!-- Main Content Area -->
            <div class="flex-1 flex flex-col min-w-0 bg-slate-50 w-full">
                <!-- Top Header -->
                <header class="h-20 flex items-center justify-between px-4 sm:px-8 border-b border-slate-200 bg-white/80 backdrop-blur-md sticky top-0 z-30 shadow-sm">
                    <div class="flex items-center gap-3 min-w-0 flex-1">
                        <button type="button" data-mobile-sidebar-open aria-label="Open navigation menu" aria-controls="mobile-sidebar" aria-expanded="false" class="md:hidden p-2 -ml-2 text-slate-500 hover:text-indigo-600 rounded-lg hover:bg-slate-100">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" /></svg>
                        </button>
                        @if (isset($header))
                            <h1 class="text-xl sm:text-2xl font-bold text-slate-800 truncate">
                                {{ $header }}
                            </h1>
                        @endif
                    </div>

                    <div class="flex items-center space-x-2 sm:space-x-6 shrink-0">
                        @php
                            $currencies = \Illuminate\Support\Facades\Cache::rememberForever('currencies.all', function() {
                                return \App\Models\Currency::all()->toArray();
                            });
                            $currentCurrency = \App\Helpers\CurrencyHelper::current();
                        @endphp
                        @if(count($currencies) > 1)
                        <form action="{{ route('currency.switch') }}" method="POST" class="flex items-center">
                            @csrf
                            <select name="currency_code" data-submit-on-change class="bg-slate-50 border border-slate-200 text-slate-700 text-xs sm:text-sm rounded-lg focus:ring-indigo-500 focus:border-indigo-500 block w-full p-2">
                                @foreach($currencies as $curr)
                                    <option value="{{ $curr['code'] }}" {{ $currentCurrency && $currentCurrency['code'] === $curr['code'] ? 'selected' : '' }}>
                                        {{ $curr['code'] }} ({{ $curr['prefix'] }})
                                    </option>
                                @endforeach
                            </select>
                        </form>
                        @endif

                        <button type="button" aria-label="View notifications" class="relative p-2 text-slate-400 hover:text-indigo-600 transition-colors hidden sm:block">
                            <span class="absolute top-1 right-1 w-2 h-2 bg-rose-500 rounded-full animate-pulse"></span>
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" /></svg>
                        </button>

                        <div class="flex items-center gap-3 sm:pl-6 sm:border-l border-slate-200">
                            <div class="w-8 h-8 sm:w-10 sm:h-10 rounded-full bg-gradient-to-tr from-indigo-500 to-purple-500 p-0.5 shadow-sm shrink-0">
                                <div class="w-full h-full rounded-full bg-white flex items-center justify-center font-bold text-xs sm:text-sm text-indigo-700">
                                    {{ substr(Auth::user()->name, 0, 1) }}
                                </div>
                            </div>
                            <div class="hidden md:block max-w-[190px]">
                                <div class="text-sm font-bold leading-tight text-slate-800">{{ Auth::user()->name }}</div>
                                <div class="text-xs font-medium text-slate-500 truncate">{{ Auth::user()->email }}</div>
                            </div>
                        </div>
                    </div>
                </header>

                <!-- Page Content -->
                <main class="flex-1 p-4 sm:p-8 overflow-y-auto print:p-0 print:overflow-visible print:bg-white">
                    {{ $slot }}
                </main>
            </div>
        </div>
        @stack('scripts')
    </body>
</html>
