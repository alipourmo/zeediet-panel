<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('admin.roles.index', ['roles' => Role::withCount('users')->with('permissions')->orderBy('display_name')->get()]);
    }

    public function create(): View
    {
        return view('admin.roles.form', ['role' => new Role(), 'permissions' => Permission::orderBy('module')->orderBy('display_name')->get()->groupBy('module'), 'editing' => false]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $data = $this->validated($request);
        $role = DB::transaction(function () use ($data, $audit): Role {
            $role = Role::create([
                'name' => Str::slug($data['name'], '_'),
                'display_name' => $data['display_name'],
                'description' => $data['description'] ?? null,
                'is_system' => false,
            ]);
            $role->permissions()->sync($data['permissions'] ?? []);
            $audit->record('roles.created', $role, [], ['name' => $role->name, 'permissions' => $data['permissions'] ?? []]);
            return $role;
        });

        return redirect()->route('admin.roles.index')->with('status', 'نقش ساخته شد.');
    }

    public function edit(Role $role): View
    {
        return view('admin.roles.form', ['role' => $role->load('permissions'), 'permissions' => Permission::orderBy('module')->orderBy('display_name')->get()->groupBy('module'), 'editing' => true]);
    }

    public function update(Request $request, Role $role, AuditLogger $audit): RedirectResponse
    {
        abort_if($role->name === 'admin', 422, 'نقش مدیر سیستم غیرقابل ویرایش است.');
        $data = $this->validated($request, $role);
        DB::transaction(function () use ($role, $data, $audit): void {
            $before = ['display_name' => $role->display_name, 'description' => $role->description, 'permission_ids' => $role->permissions()->pluck('permissions.id')->all()];
            $role->update(['display_name' => $data['display_name'], 'description' => $data['description'] ?? null]);
            $role->permissions()->sync($data['permissions'] ?? []);
            $audit->record('roles.updated', $role, $before, ['display_name' => $role->display_name, 'description' => $role->description, 'permission_ids' => $data['permissions'] ?? []]);
        });

        return redirect()->route('admin.roles.index')->with('status', 'مجوزهای نقش به‌روزرسانی شد.');
    }

    public function destroy(Role $role, AuditLogger $audit): RedirectResponse
    {
        abort_if($role->is_system, 422, 'نقش‌های سیستمی حذف نمی‌شوند.');
        abort_if($role->users()->exists(), 422, 'ابتدا این نقش را از کاربران بردارید.');
        DB::transaction(function () use ($role, $audit): void {
            $snapshot = ['name' => $role->name, 'display_name' => $role->display_name];
            $role->delete();
            $audit->record('roles.deleted', $role, $snapshot, []);
        });

        return back()->with('status', 'نقش حذف شد.');
    }

    private function validated(Request $request, ?Role $role = null): array
    {
        return $request->validate([
            'name' => [$role ? 'sometimes' : 'required', 'string', 'min:2', 'max:100', 'regex:/^[a-z0-9_-]+$/', Rule::unique('roles', 'name')->ignore($role?->id)],
            'display_name' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['integer', 'distinct', 'exists:permissions,id'],
        ]);
    }
}
