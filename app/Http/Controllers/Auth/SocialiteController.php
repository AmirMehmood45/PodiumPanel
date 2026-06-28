<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Laravel\Socialite\Facades\Socialite;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class SocialiteController extends Controller
{
    public function redirect($provider)
    {
        return Socialite::driver($provider)->redirect();
    }

    public function callback($provider)
    {
        try {
            $socialUser = Socialite::driver($provider)->user();
            
            // Check if user exists with this provider ID
            $user = User::where($provider . '_id', $socialUser->getId())->first();
            
            if (!$user) {
                // If not, see if email exists
                $user = User::where('email', $socialUser->getEmail())->first();
                
                if ($user) {
                    // Update existing user with provider ID
                    $user->update([$provider . '_id' => $socialUser->getId()]);
                } else {
                    // Create new user
                    $user = User::create([
                        'name' => $socialUser->getName() ?? $socialUser->getNickname(),
                        'email' => $socialUser->getEmail(),
                        'password' => bcrypt(\Illuminate\Support\Str::random(24)), // Random password
                        $provider . '_id' => $socialUser->getId(),
                    ]);
                }
            }
            
            Auth::login($user);
            return redirect('/dashboard');
            
        } catch (\Exception $e) {
            return redirect('/login')->withErrors(['email' => 'Unable to authenticate with ' . ucfirst($provider) . '. Please try again.']);
        }
    }
}
