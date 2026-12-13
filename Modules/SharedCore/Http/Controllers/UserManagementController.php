<?php

namespace Modules\SharedCore\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Modules\SharedCore\Http\Requests\DelegateAdminRequest;
use Modules\SharedCore\Http\Requests\StoreUserRequest;
use Modules\SharedCore\Http\Requests\UpdateUserRequest;
use Modules\SharedCore\Models\ProvincialBranch;
use Modules\SharedCore\Models\Role;
use Modules\SharedCore\Services\PeriodHandoverService;
use Modules\SharedCore\Services\UserManagementService;

class UserManagementController extends Controller
{
    use AuthorizesRequests;

    public function __construct(
        private readonly UserManagementService $userService,
        private readonly PeriodHandoverService $handoverService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->with(['roles', 'provincialBranch'])
            ->when($request->filled('search'), function ($query) use ($request): void {
                $term = trim((string) $request->input('search'));
                $query->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%")
                        ->orWhere('npa', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('role'), function ($query) use ($request): void {
                $roleSlug = (string) $request->input('role');
                $query->whereHas('roles', fn ($q) => $q->where('slug', $roleSlug));
            })
            ->when($request->filled('status'), function ($query) use ($request): void {
                if ($request->input('status') === 'active') {
                    $query->where('is_active', true);
                } elseif ($request->input('status') === 'inactive') {
                    $query->where('is_active', false);
                }
            })
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $roles = Role::orderBy('id')->get();
        $activeAdminCount = User::where('is_active', true)
            ->whereHas('roles', fn ($q) => $q->where('slug', 'superadmin'))
            ->count();

        $delegationCandidates = User::query()
            ->where('is_active', true)
            ->where('id', '!=', $request->user()->id)
            ->orderBy('name')
            ->get(['id', 'name', 'email', 'npa']);

        return view('shared-core::users.index', compact(
            'users',
            'roles',
            'activeAdminCount',
            'delegationCandidates',
        ));
    }

    public function create(): View
    {
        $this->authorize('create', User::class);

        return view('shared-core::users.create', [
            'roles'    => Role::orderBy('id')->get(),
            'branches' => ProvincialBranch::orderBy('name')->get(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->authorize('create', User::class);

        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active', true);

        $user = $this->userService->createUser($request->user(), $data);

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Akun {$user->name} berhasil ditambahkan.");
    }

    public function edit(User $user): View
    {
        $this->authorize('update', $user);

        $user->load('roles');

        return view('shared-core::users.edit', [
            'targetUser' => $user,
            'roles'      => Role::orderBy('id')->get(),
            'branches'   => ProvincialBranch::orderBy('name')->get(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $data = $request->validated();
        if ($request->has('is_active')) {
            $data['is_active'] = $request->boolean('is_active');
        }

        $this->userService->updateUser($request->user(), $user, $data);

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Data akun {$user->name} berhasil diperbarui.");
    }

    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        $this->authorize('toggleActive', $user);

        $updated = $this->userService->toggleActive($request->user(), $user);

        $statusText = $updated->is_active ? 'diaktifkan kembali' : 'dinonaktifkan';

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Akun {$updated->name} berhasil {$statusText}.");
    }

    public function delegateAdmin(DelegateAdminRequest $request): RedirectResponse
    {
        $currentAdmin = $request->user();
        $targetUser = User::findOrFail($request->integer('target_user_id'));
        $deactivateSelf = $request->boolean('deactivate_current_admin');

        $this->handoverService->delegateAdminAccess($currentAdmin, $targetUser, $deactivateSelf);

        if ($deactivateSelf) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->with('status', "Akses Admin telah dilimpahkan kepada {$targetUser->name} dan akun Anda dinonaktifkan.");
        }

        return redirect()
            ->route('admin.users.index')
            ->with('success', "Akses Super Admin berhasil dilimpahkan kepada {$targetUser->name}.");
    }
}
