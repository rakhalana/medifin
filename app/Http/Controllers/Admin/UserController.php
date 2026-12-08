<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\User;
use App\Modules\Audit\AuditLogger;
use App\Rules\UniqueIgnoreCase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Admin Master Module 1: Users & Roles (buyers, vendors, admins).
 */
class UserController extends Controller
{
    public function __construct(
        private readonly AuditLogger $audit,
    ) {}

    /**
     * List platform users with role and search filters.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $role = trim((string) $request->query('role', ''));

        $query = User::query()
            ->with(['city:id,name', 'shop:id,owner_user_id,name,status'])
            ->withCount('orders');

        if ($search !== '') {
            $op = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where(function ($q) use ($op, $search): void {
                $q->where('name', $op, '%'.$search.'%')
                    ->orWhere('username', $op, '%'.$search.'%')
                    ->orWhere('email', $op, '%'.$search.'%')
                    ->orWhere('user_code', $op, '%'.$search.'%');
            });
        }

        if (in_array($role, [User::ROLE_BUYER, User::ROLE_VENDOR, User::ROLE_ADMIN], true)) {
            $query->where('role', $role);
        }

        return view('admin.users.index', [
            'users' => $query->orderByDesc('created_at')->paginate(15)->withQueryString(),
            'filters' => ['q' => $search, 'role' => $role],
        ]);
    }

    /**
     * Render the user creation form.
     */
    public function create(): View
    {
        return view('admin.users.form', [
            'record' => new User(['role' => User::ROLE_BUYER, 'preferred_locale' => 'id', 'is_active' => true]),
            'cities' => City::query()->where('is_active', true)->with('province:id,name')->orderBy('name')->get(),
            'isEdit' => false,
        ]);
    }

    /**
     * Validate and create a new platform user.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:64', 'regex:/^[a-zA-Z0-9._-]+$/', new UniqueIgnoreCase('users', 'username')],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:160', new UniqueIgnoreCase('users', 'email')],
            'password' => ['required', 'string', 'min:8', 'max:255'],
            'role' => ['required', Rule::in([User::ROLE_BUYER, User::ROLE_VENDOR, User::ROLE_ADMIN])],
            'city_id' => ['nullable', 'integer', Rule::exists('cities', 'id')],
            'address' => ['nullable', 'string', 'max:500'],
            'contact_no' => ['nullable', 'string', 'max:32'],
            'paypal_id' => ['nullable', 'string', 'max:160'],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'gender' => ['nullable', Rule::in(['male', 'female'])],
            'preferred_locale' => ['required', Rule::in(['id', 'en'])],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $prefix = match ($validated['role']) {
            User::ROLE_ADMIN => 'ADM',
            User::ROLE_VENDOR => 'VND',
            default => 'USR',
        };

        do {
            $code = $prefix.'-'.strtoupper(Str::random(6));
        } while (User::withTrashed()->where('user_code', $code)->exists());

        $created = User::query()->create([
            'user_code' => $code,
            'username' => trim($validated['username']),
            'name' => trim($validated['name']),
            'email' => Str::lower(trim($validated['email'])),
            'password' => $validated['password'],
            'role' => $validated['role'],
            'city_id' => filled($validated['city_id'] ?? null) ? (int) $validated['city_id'] : null,
            'address' => filled($validated['address'] ?? null) ? trim((string) $validated['address']) : null,
            'contact_no' => filled($validated['contact_no'] ?? null) ? trim((string) $validated['contact_no']) : null,
            'paypal_id' => filled($validated['paypal_id'] ?? null) ? trim((string) $validated['paypal_id']) : null,
            'date_of_birth' => $validated['date_of_birth'] ?: null,
            'gender' => $validated['gender'] ?: null,
            'preferred_locale' => $validated['preferred_locale'],
            'is_active' => (bool) ($validated['is_active'] ?? false),
        ]);

        $this->audit->record(
            action: 'admin_user_created',
            actorUserId: $request->user()->id,
            entityType: 'user',
            entityId: $created->id,
            newValues: ['username' => $created->username, 'role' => $created->role, 'is_active' => $created->is_active],
            request: $request,
        );

        return redirect()->route('admin.users.index')
            ->with('success', __('portal.messages.saved'));
    }

    /**
     * Render the edit form for an existing user.
     */
    public function edit(User $user): View
    {
        return view('admin.users.form', [
            'record' => $user,
            'cities' => City::query()->where('is_active', true)->orWhere('id', $user->city_id)->with('province:id,name')->orderBy('name')->get(),
            'isEdit' => true,
        ]);
    }

    /**
     * Validate and update an existing user (prevents self-demotion or self-deactivation).
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:64', 'regex:/^[a-zA-Z0-9._-]+$/', new UniqueIgnoreCase('users', 'username', $user->id)],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'email' => ['required', 'string', 'email', 'max:160', new UniqueIgnoreCase('users', 'email', $user->id)],
            'password' => ['nullable', 'string', 'min:8', 'max:255'],
            'role' => ['required', Rule::in([User::ROLE_BUYER, User::ROLE_VENDOR, User::ROLE_ADMIN])],
            'city_id' => ['nullable', 'integer', Rule::exists('cities', 'id')],
            'address' => ['nullable', 'string', 'max:500'],
            'contact_no' => ['nullable', 'string', 'max:32'],
            'paypal_id' => ['nullable', 'string', 'max:160'],
            'date_of_birth' => ['nullable', 'date', 'before_or_equal:today'],
            'gender' => ['nullable', Rule::in(['male', 'female'])],
            'preferred_locale' => ['required', Rule::in(['id', 'en'])],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $isSelf = $user->id === $request->user()->id;
        $nextActive = (bool) ($validated['is_active'] ?? false);
        if ($isSelf && (! $nextActive || $validated['role'] !== User::ROLE_ADMIN)) {
            return back()->withInput()->with('danger', __('portal.errors.cannot_demote_self'));
        }

        $old = $user->only(['username', 'name', 'email', 'role', 'city_id', 'is_active']);

        $updates = [
            'username' => trim($validated['username']),
            'name' => trim($validated['name']),
            'email' => Str::lower(trim($validated['email'])),
            'role' => $validated['role'],
            'city_id' => filled($validated['city_id'] ?? null) ? (int) $validated['city_id'] : null,
            'address' => filled($validated['address'] ?? null) ? trim((string) $validated['address']) : null,
            'contact_no' => filled($validated['contact_no'] ?? null) ? trim((string) $validated['contact_no']) : null,
            'paypal_id' => filled($validated['paypal_id'] ?? null) ? trim((string) $validated['paypal_id']) : null,
            'date_of_birth' => $validated['date_of_birth'] ?: null,
            'gender' => $validated['gender'] ?: null,
            'preferred_locale' => $validated['preferred_locale'],
            'is_active' => $nextActive,
        ];

        if (filled($validated['password'] ?? null)) {
            $updates['password'] = $validated['password'];
        }

        $user->forceFill($updates)->save();

        $this->audit->record(
            action: 'admin_user_updated',
            actorUserId: $request->user()->id,
            entityType: 'user',
            entityId: $user->id,
            oldValues: $old,
            newValues: $user->only(['username', 'name', 'email', 'role', 'city_id', 'is_active']),
            request: $request,
        );

        return redirect()->route('admin.users.index')
            ->with('success', __('portal.messages.saved'));
    }

    /**
     * Toggle active status for a non-self user account.
     */
    public function toggleActive(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('danger', __('portal.errors.cannot_demote_self'));
        }

        $old = $user->is_active;
        $user->forceFill(['is_active' => ! $old])->save();

        $this->audit->record(
            action: 'admin_user_toggled',
            actorUserId: $request->user()->id,
            entityType: 'user',
            entityId: $user->id,
            oldValues: ['is_active' => $old],
            newValues: ['is_active' => $user->is_active],
            request: $request,
        );

        return back()->with('success', __('portal.messages.saved'));
    }

    /**
     * Deactivate and soft-delete a non-self user account.
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('danger', __('portal.errors.cannot_delete_self'));
        }

        $user->forceFill(['is_active' => false])->save();
        $user->delete();

        $this->audit->record(
            action: 'admin_user_deleted',
            actorUserId: $request->user()->id,
            entityType: 'user',
            entityId: $user->id,
            oldValues: ['username' => $user->username, 'role' => $user->role],
            request: $request,
        );

        return redirect()->route('admin.users.index')
            ->with('info', __('portal.messages.deleted'));
    }
}
