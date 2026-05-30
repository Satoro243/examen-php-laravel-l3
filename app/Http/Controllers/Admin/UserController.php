<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\StatusNotificationMail;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::query()
            ->when($request->search, fn ($q, $s) => $q->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%"))
            ->when($request->role, fn ($q, $r) => $q->where('role', $r))
            ->when($request->status === 'active', fn ($q) => $q->where('is_active', true))
            ->when($request->status === 'inactive', fn ($q) => $q->where('is_active', false))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function toggleActive(User $user)
    {
        if ($user->isAdmin() && auth()->id() === $user->id) {
            return back()->with('error', 'Vous ne pouvez pas désactiver votre propre compte admin.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        Mail::to($user->email)->queue(new StatusNotificationMail(
            $user->name,
            'Statut de compte modifié — Fasi-pro',
            $user->is_active
                ? 'Votre compte a été réactivé par un administrateur.'
                : 'Votre compte a été désactivé par un administrateur.'
        ));

        ActivityLog::record(auth()->id(), 'user_toggle', "Compte {$user->email} ".($user->is_active ? 'activé' : 'désactivé'), request()->ip());

        return back()->with('success', 'Statut du compte mis à jour.');
    }

    public function destroy(User $user)
    {
        if ($user->isAdmin()) {
            return back()->with('error', 'Impossible de supprimer un administrateur.');
        }

        ActivityLog::record(auth()->id(), 'user_delete', "Suppression du compte {$user->email}", request()->ip());
        $user->delete();

        return back()->with('success', 'Utilisateur supprimé.');
    }
}
