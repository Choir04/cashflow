<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\ActivityLog;
use App\Models\Anggota;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::query()->with('anggota');

        if ($search = trim((string) $request->string('search'))) {
            $query->where(function ($builder) use ($search): void {
                $builder->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($role = $request->string('role')->toString()) {
            $query->where('role', $role);
        }

        $users = $query->orderBy('role')->orderBy('name')->paginate(12)->withQueryString();

        $summary = [
            'total' => User::query()->count(),
            'admin' => User::query()->where('role', UserRole::Admin->value)->count(),
            'bendahara' => User::query()->where('role', UserRole::Bendahara->value)->count(),
            'anggota' => User::query()->where('role', UserRole::Anggota->value)->count(),
        ];

        return view('users.index', [
            'users' => $users,
            'roles' => UserRole::cases(),
            'summary' => $summary,
        ]);
    }

    public function create(): View
    {
        return view('users.create', [
            'roles' => UserRole::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::enum(UserRole::class)],
            'password' => ['required', 'confirmed', Password::min(8)],
            'is_active' => ['nullable', 'boolean'],
            'buat_anggota' => ['nullable', 'boolean'],
            'no_hp' => ['nullable', 'string', 'max:25'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.unique' => 'Email sudah terdaftar.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        DB::transaction(function () use ($validated, $request): void {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'role' => $validated['role'],
                'password' => $validated['password'],
                'is_active' => $request->boolean('is_active', true),
            ]);

            if ($request->boolean('buat_anggota') || $validated['role'] === UserRole::Anggota->value) {
                Anggota::query()->create([
                    'user_id' => $user->id,
                    'kode_anggota' => Anggota::generateKode(),
                    'nama' => $validated['name'],
                    'email' => $validated['email'],
                    'no_hp' => $validated['no_hp'] ?? null,
                    'tanggal_gabung' => now()->toDateString(),
                    'status' => 'aktif',
                ]);
            }

            ActivityLog::record('create_user', "Menambahkan pengguna {$user->name} dengan role {$user->role->label()}.");
        });

        return redirect()->route('users.index')->with('success', 'Pengguna berhasil ditambahkan.');
    }

    public function edit(User $user): View
    {
        return view('users.edit', [
            'user' => $user->load('anggota'),
            'roles' => UserRole::cases(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'role' => ['required', Rule::enum(UserRole::class)],
            'is_active' => ['nullable', 'boolean'],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        $newRole = $validated['role'];
        $newActive = $request->boolean('is_active', true);

        if ($user->id === $request->user()->id) {
            if (! $newActive) {
                return back()->withErrors(['is_active' => 'Anda tidak dapat menonaktifkan akun sendiri.']);
            }

            if ($newRole !== UserRole::Admin->value) {
                return back()->withErrors(['role' => 'Anda tidak dapat menurunkan role akun Anda sendiri.']);
            }
        }

        if ($user->isAdmin() && ($newRole !== UserRole::Admin->value || ! $newActive)) {
            $otherActiveAdmins = User::query()
                ->where('role', UserRole::Admin->value)
                ->where('is_active', true)
                ->where('id', '!=', $user->id)
                ->count();

            if ($otherActiveAdmins === 0) {
                return back()->withErrors(['role' => 'Sistem harus memiliki minimal satu Admin aktif.']);
            }
        }

        $oldRole = $user->role->label();
        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $newRole,
            'is_active' => $newActive,
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = $validated['password'];
        }

        $user->update($payload);

        ActivityLog::record(
            'update_user',
            "Memperbarui pengguna {$user->name} (role: {$oldRole} → {$user->fresh()->role->label()}, aktif: ".($newActive ? 'Ya' : 'Tidak').').'
        );

        return redirect()->route('users.index')->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri.');
        }

        if ($user->isAdmin()) {
            $otherAdmins = User::query()
                ->where('role', UserRole::Admin->value)
                ->where('id', '!=', $user->id)
                ->count();

            if ($otherAdmins === 0) {
                return back()->with('error', 'Admin terakhir tidak dapat dihapus.');
            }
        }

        if ($user->transaksiDibuat()->exists()) {
            $user->update(['is_active' => false]);
            ActivityLog::record('deactivate_user', "Menonaktifkan pengguna {$user->name} karena masih memiliki riwayat transaksi.");

            return back()->with('success', 'Pengguna memiliki riwayat transaksi sehingga akun dinonaktifkan (bukan dihapus).');
        }

        $name = $user->name;
        $user->delete();
        ActivityLog::record('delete_user', "Menghapus pengguna {$name}.");

        return back()->with('success', 'Pengguna berhasil dihapus.');
    }
}
