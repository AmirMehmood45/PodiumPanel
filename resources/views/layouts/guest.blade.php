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
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />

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
    <body class="font-sans antialiased bg-slate-50 text-slate-700 relative selection:bg-indigo-500/30">
        <!-- Abstract Background Effects -->
        <div class="fixed top-0 left-0 w-full h-full overflow-hidden -z-10 pointer-events-none">
            <div class="absolute -top-[20%] -left-[10%] w-[50%] h-[50%] bg-indigo-500/10 blur-[120px] rounded-full mix-blend-multiply"></div>
            <div class="absolute top-[20%] -right-[10%] w-[40%] h-[60%] bg-purple-500/10 blur-[120px] rounded-full mix-blend-multiply"></div>
            <div class="absolute -bottom-[20%] left-[20%] w-[60%] h-[50%] bg-blue-500/10 blur-[120px] rounded-full mix-blend-multiply"></div>
        </div>

        <div class="min-h-screen flex flex-col sm:justify-center items-center pt-6 sm:pt-0" data-brand-shell>
            <div class="mb-8 transform transition-all hover:scale-105 duration-500">
                <a href="/" class="flex items-center space-x-3 group">
                    @if($companyLogo)
                        <img src="{{ filter_var($companyLogo, FILTER_VALIDATE_URL) ? $companyLogo : asset('storage/' . $companyLogo) }}" alt="{{ $companyName }}" class="h-24 max-w-full object-contain">
                    @else
                        <div class="w-14 h-14 rounded-2xl flex items-center justify-center shadow-lg transition-all" style="background: linear-gradient(135deg, var(--color-brand-500, #4f46e5), var(--color-brand-700, #3730a3)); box-shadow: 0 18px 28px color-mix(in srgb, var(--color-brand-500, #4f46e5) 28%, transparent);">
                            <svg class="w-8 h-8 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z" /></svg>
                        </div>
                        <span class="text-3xl font-black tracking-tight" style="color: var(--color-brand-700, #3730a3);">{{ $companyName }}</span>
                    @endif
                </a>
            </div>

            <div class="w-full sm:max-w-md px-8 py-10 bg-white/80 border border-slate-200/50 backdrop-blur-2xl shadow-xl sm:rounded-3xl relative overflow-hidden">
                <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-indigo-500 via-purple-500 to-indigo-500"></div>
                {{ $slot }}
            </div>
        </div>
    </body>
</html>
