<?php

namespace App\Http\Controllers;

use App\Mail\StatusNotificationMail;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class ProfileController extends Controller
{
    public function edit()
    {
        $user = auth()->user();

        return view('profile.edit', [
            'user' => $user,
            'notifications' => $user->notifications()->latest()->take(8)->get(),
        ]);
    }

    public function update(Request $request)
    {
        $user = auth()->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'two_factor_enabled' => ['nullable', 'boolean'],
        ]);

        $was2fa = $user->two_factor_enabled;
        $user->update([
            'name' => $validated['name'],
            'two_factor_enabled' => $request->boolean('two_factor_enabled'),
        ]);

        if ($was2fa !== $user->two_factor_enabled) {
            Mail::to($user->email)->queue(new StatusNotificationMail(
                $user->name,
                'Changement de sécurité — Fasi-pro',
                $user->two_factor_enabled
                    ? 'La double authentification a été activée.'
                    : 'La double authentification a été désactivée.'
            ));
        }

        return back()->with('success', 'Profil mis à jour.');
    }

    public function markNotificationRead(string $id)
    {
        auth()->user()->notifications()->findOrFail($id)->markAsRead();

        return back();
    }
}
