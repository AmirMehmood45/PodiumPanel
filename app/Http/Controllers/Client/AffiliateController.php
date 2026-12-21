<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Models\User;

class AffiliateController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        // Generate referral code if they don't have one
        if (!$user->referral_code) {
            $user->referral_code = strtoupper(Str::random(10));
            $user->save();
        }

        $referralLink = route('register', ['ref' => $user->referral_code]);
        $referredUsers = User::where('referred_by', $user->id)->get();
        $totalEarned = \App\Models\Transaction::where('user_id', $user->id)
            ->where('gateway', 'affiliate_commission')
            ->sum('amount');

        return view('client.affiliate.index', compact('user', 'referralLink', 'referredUsers', 'totalEarned'));
    }
}
