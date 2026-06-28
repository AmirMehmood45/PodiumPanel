<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use PragmaRX\Google2FA\Google2FA;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use App\Models\ActivityLog;

class TwoFactorAuthController extends Controller
{
    public function enable(Request $request)
    {
        $user = $request->user();
        $google2fa = new Google2FA();
        
        // Generate new secret if not already set
        if (!$user->two_factor_secret) {
            $user->two_factor_secret = $google2fa->generateSecretKey();
            $user->save();
        }

        $qrCodeUrl = $google2fa->getQRCodeUrl(
            config('app.name'),
            $user->email,
            $user->two_factor_secret
        );

        $renderer = new ImageRenderer(
            new RendererStyle(200),
            new SvgImageBackEnd()
        );
        $writer = new Writer($renderer);
        $qrCodeSvg = $writer->writeString($qrCodeUrl);

        return back()->with('twoFactorEnable', [
            'qrCodeSvg' => $qrCodeSvg,
            'secret' => $user->two_factor_secret
        ]);
    }

    public function confirm(Request $request)
    {
        $request->validate([
            'code' => ['required', 'string'],
        ]);

        $user = $request->user();
        $google2fa = new Google2FA();
        
        $valid = $google2fa->verifyKey($user->two_factor_secret, $request->code);

        if ($valid) {
            $user->two_factor_confirmed_at = now();
            // Generate recovery codes
            $recoveryCodes = [];
            for ($i = 0; $i < 8; $i++) {
                $recoveryCodes[] = \Illuminate\Support\Str::random(10) . '-' . \Illuminate\Support\Str::random(10);
            }
            $user->two_factor_recovery_codes = json_encode($recoveryCodes);
            $user->save();

            ActivityLog::create([
                'user_id' => $user->id,
                'action' => '2FA Enabled',
                'description' => 'Two-factor authentication was enabled successfully.',
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent()
            ]);

            return back()->with('status', 'two-factor-authentication-enabled');
        }

        return back()->withErrors(['code' => 'The provided two factor authentication code was invalid.']);
    }

    public function disable(Request $request)
    {
        $user = $request->user();
        $user->two_factor_secret = null;
        $user->two_factor_confirmed_at = null;
        $user->two_factor_recovery_codes = null;
        $user->save();

        ActivityLog::create([
            'user_id' => $user->id,
            'action' => '2FA Disabled',
            'description' => 'Two-factor authentication was disabled.',
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent()
        ]);

        return back()->with('status', 'two-factor-authentication-disabled');
    }

    public function challenge(Request $request)
    {
        return view('client.two-factor.challenge');
    }

    public function verify(Request $request)
    {
        $request->validate([
            'code' => ['required', 'string'],
        ]);

        $user = $request->user();
        $google2fa = new Google2FA();
        
        $valid = $google2fa->verifyKey($user->two_factor_secret, $request->code);

        if ($valid) {
            $request->session()->put('two_factor_authenticated', true);
            return redirect()->intended(route('dashboard'));
        }

        return back()->withErrors(['code' => 'The provided two factor authentication code was invalid.']);
    }
}
