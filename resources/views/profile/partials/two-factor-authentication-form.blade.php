<section>
    <header>
        <h2 class="text-lg font-medium text-slate-900">
            {{ __('Two Factor Authentication') }}
        </h2>

        <p class="mt-1 text-sm text-slate-600">
            {{ __('Add additional security to your account using two factor authentication.') }}
        </p>
    </header>

    <div class="mt-6">
        @if(! auth()->user()->two_factor_confirmed_at)
            @if(session('twoFactorEnable'))
                <div class="mt-4 max-w-xl text-sm text-slate-600">
                    <p class="font-semibold text-slate-900">
                        {{ __('To finish enabling two factor authentication, scan the following QR code using your phone\'s authenticator application or enter the setup key and provide the generated OTP code.') }}
                    </p>
                </div>

                <div class="mt-4 p-2 inline-block bg-white border rounded">
                    {!! session('twoFactorEnable')['qrCodeSvg'] !!}
                </div>

                <div class="mt-4 max-w-xl text-sm text-slate-600">
                    <p class="font-semibold">
                        {{ __('Setup Key') }}: {{ session('twoFactorEnable')['secret'] }}
                    </p>
                </div>

                <div class="mt-4">
                    <form method="POST" action="{{ route('client.two-factor.confirm') }}">
                        @csrf
                        <div>
                            <x-input-label for="code" value="{{ __('Code') }}" />
                            <x-text-input id="code" type="text" name="code" class="mt-1 block w-1/2" inputmode="numeric" autofocus autocomplete="one-time-code" />
                            <x-input-error :messages="$errors->get('code')" class="mt-2" />
                        </div>

                        <div class="mt-4">
                            <x-primary-button>
                                {{ __('Confirm') }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            @else
                <form method="POST" action="{{ route('client.two-factor.enable') }}">
                    @csrf
                    <x-primary-button>
                        {{ __('Enable') }}
                    </x-primary-button>
                </form>
            @endif
        @else
            <div class="mt-4 max-w-xl text-sm text-slate-600">
                <p class="font-semibold text-emerald-600 mb-4 flex items-center gap-2">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                    {{ __('Two factor authentication is enabled.') }}
                </p>
                
                @if(session('status') == 'two-factor-authentication-enabled')
                    <p class="font-semibold text-slate-900 mb-2">
                        {{ __('Store these recovery codes in a secure password manager. They can be used to recover access to your account if your two factor authentication device is lost.') }}
                    </p>
                    <div class="mt-4 bg-slate-100 rounded-lg p-4 font-mono text-sm">
                        @foreach(json_decode(auth()->user()->two_factor_recovery_codes) as $code)
                            <div>{{ $code }}</div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="mt-6">
                <form method="POST" action="{{ route('client.two-factor.disable') }}">
                    @csrf
                    @method('DELETE')
                    <x-danger-button>
                        {{ __('Disable') }}
                    </x-danger-button>
                </form>
            </div>
        @endif
    </div>
</section>
