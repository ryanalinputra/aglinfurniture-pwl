<?php

namespace App\Http\Controllers\Owner;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\ResetUserPasswordRequest;
use App\Http\Requests\Owner\StoreUserRequest;
use App\Http\Requests\Owner\UpdateUserRequest;
use App\Models\User;
use App\Services\Master\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        private readonly UserService $userService
    ) {}

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $roleFilter = (string) $request->query('role', '');
        $statusFilter = (string) $request->query('status', '');

        $users = User::query()
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nama_lengkap', 'like', "%{$q}%")
                        ->orWhere('username', 'like', "%{$q}%")
                        ->orWhere('no_hp', 'like', "%{$q}%");
                });
            })
            ->when(in_array($roleFilter, Role::values(), true), function ($query) use ($roleFilter) {
                $query->where('role', $roleFilter);
            })
            ->when($statusFilter === 'aktif' || $statusFilter === 'nonaktif', function ($query) use ($statusFilter) {
                $query->where('status_aktif', $statusFilter === 'aktif');
            })
            ->orderByDesc('status_aktif')
            ->orderBy('role')
            ->orderBy('nama_lengkap')
            ->paginate(15)
            ->withQueryString();

        $activeOwnerCount = User::query()
            ->where('role', Role::Owner->value)
            ->where('status_aktif', true)
            ->count();

        return view('owner.users.index', [
            'users' => $users,
            'activeOwnerCount' => $activeOwnerCount,
            'roles' => Role::cases(),
            'filters' => [
                'q' => $q,
                'role' => $roleFilter,
                'status' => $statusFilter,
            ],
        ]);
    }

    public function create(): View
    {
        return view('owner.users.form', [
            'user' => new User(['role' => Role::Kasir, 'status_aktif' => true]),
            'roles' => Role::cases(),
            'isEdit' => false,
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $user = $this->userService->create($request->user(), $request->validated());

        return redirect()
            ->route('owner.users.index')
            ->with('success', "Pengguna {$user->nama_lengkap} berhasil ditambahkan.");
    }

    public function edit(User $user): View
    {
        return view('owner.users.form', [
            'user' => $user,
            'roles' => Role::cases(),
            'isEdit' => true,
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $updated = $this->userService->update($request->user(), $user, $request->validated());

        return redirect()
            ->route('owner.users.index')
            ->with('success', "Data pengguna {$updated->nama_lengkap} berhasil diperbarui.");
    }

    public function toggleAktif(Request $request, User $user): RedirectResponse
    {
        try {
            $updated = $this->userService->toggleAktif($request->user(), $user);
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first()
                ?? 'Status pengguna tidak dapat diubah.';

            return redirect()
                ->route('owner.users.index')
                ->with('error', $message);
        }

        $statusLabel = $updated->status_aktif ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()
            ->route('owner.users.index')
            ->with('success', "Akun {$updated->nama_lengkap} berhasil {$statusLabel}.");
    }

    public function resetPassword(ResetUserPasswordRequest $request, User $user): RedirectResponse
    {
        $updated = $this->userService->resetPassword(
            $request->user(),
            $user,
            $request->validated('password'),
        );

        return redirect()
            ->route('owner.users.index')
            ->with('success', "Kata sandi {$updated->nama_lengkap} berhasil diatur ulang.");
    }
}
