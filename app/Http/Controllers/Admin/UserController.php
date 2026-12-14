<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountAnonymizer;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->can('kelola-pengguna'), 403);

        $users = User::query()
            ->with('roles')
            ->when($request->query('q'), fn ($q, $term) => $q->where(fn ($w) => $w->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.users', ['users' => $users]);
    }

    /** Admin dapat menganonimkan akun non-admin atas permintaan UU PDP. */
    public function destroy(Request $request, User $user, AccountAnonymizer $anonymizer): RedirectResponse
    {
        abort_unless($request->user()->can('kelola-pengguna'), 403);

        if ($user->isAdmin()) {
            return back()->with('error', 'Akun Admin tidak dapat dihapus dari panel.');
        }
        if ($anonymizer->hasOpenOrders($user)) {
            return back()->with('error', 'Pengguna masih memiliki pesanan berjalan.');
        }

        $anonymizer->anonymize($user);

        return back()->with('status', 'Akun dianonimkan sesuai UU PDP.');
    }
}
