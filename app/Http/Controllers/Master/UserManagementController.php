<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\Divisi;
use App\Models\Role;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('manage-users');

        $search = trim((string) $request->string('q'));
        $roleId = $request->integer('role_id');

        $users = User::query()
            ->with(['role', 'divisi'])
            ->when($search !== '', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('kode_pegawai', 'like', "%{$search}%");
                });
            })
            ->when($roleId > 0, fn ($q) => $q->where('role_id', $roleId))
            ->orderBy('role_id')
            ->orderBy('name')
            ->paginate(12)
            ->withQueryString();

        return view('master.users.index', [
            'users' => $users,
            'roles' => Role::query()->where('is_active', true)->orderBy('urutan')->get(),
            'divisiList' => Divisi::query()->where('is_active', true)->orderBy('nama')->get(),
            'search' => $search,
            'roleId' => $roleId,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->authorize('manage-users');

        $validated = $request->validate([
            'kode_pegawai' => ['required', 'string', 'max:30', 'unique:users,kode_pegawai'],
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'divisi_id' => ['required', 'exists:divisi,id'],
            'role_id' => ['required', 'exists:roles,id'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        $user = User::create([
            'kode_pegawai' => strtoupper(trim($validated['kode_pegawai'])),
            'name' => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
            'phone' => $validated['phone'] ?? null,
            'divisi_id' => $validated['divisi_id'],
            'role_id' => $validated['role_id'],
            'password' => Hash::make($validated['password']),
            'email_verified_at' => now(),
            'is_active' => true,
        ]);

        AuditLogger::record('create_user', $request->user(), $user, $user->kode_pegawai, null, [
            'email' => $user->email,
            'role_id' => $user->role_id,
        ], $request);

        return back()->with('status', "Akun pegawai {$user->name} berhasil dibuat.");
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorize('manage-users');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:30'],
            'divisi_id' => ['required', 'exists:divisi,id'],
            'role_id' => ['required', 'exists:roles,id'],
            'is_active' => ['required', 'boolean'],
            'password' => ['nullable', 'string', 'min:8'],
        ]);

        if ($user->id === $request->user()->id && ! (bool) $validated['is_active']) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $old = $user->only(['name', 'email', 'divisi_id', 'role_id', 'is_active']);

        $payload = [
            'name' => $validated['name'],
            'email' => strtolower(trim($validated['email'])),
            'phone' => $validated['phone'] ?? null,
            'divisi_id' => $validated['divisi_id'],
            'role_id' => $validated['role_id'],
            'is_active' => (bool) $validated['is_active'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        AuditLogger::record('update_user', $request->user(), $user, $user->kode_pegawai, $old, $user->only(['name', 'email', 'divisi_id', 'role_id', 'is_active']), $request);

        return back()->with('status', "Data akun {$user->name} berhasil diperbarui.");
    }
}
