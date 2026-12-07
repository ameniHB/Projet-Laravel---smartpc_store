<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AccountController extends Controller
{
    /**
     * Affiche l'espace « Mon compte » : profil, mot de passe, double authentification et clés d'accès.
     */
    public function show(Request $request): View
    {
        $user = $request->user();

        $isTwoFactorPending = $user->two_factor_secret !== null && $user->two_factor_confirmed_at === null;
        $isTwoFactorActive = $user->two_factor_secret !== null && $user->two_factor_confirmed_at !== null;

        return view('account.show', [
            'user' => $user,
            'isTwoFactorPending' => $isTwoFactorPending,
            'isTwoFactorActive' => $isTwoFactorActive,
            'qrCodeSvg' => $isTwoFactorPending ? $user->twoFactorQrCodeSvg() : null,
            'setupKey' => $isTwoFactorPending ? decrypt($user->two_factor_secret) : null,
            'recoveryCodes' => $isTwoFactorActive ? $user->recoveryCodes() : [],
            'passkeys' => $user->passkeys()->latest()->get(),
        ]);
    }

    /**
     * Demande la confirmation du mot de passe puis revient sur la page du compte.
     */
    public function confirmPassword(Request $request): RedirectResponse
    {
        $request->session()->put('url.intended', route('account.show'));

        return to_route('password.confirm');
    }
}
