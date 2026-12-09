<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    /**
     * Permissions grouped by functional area, matching the sidebar's menu sections, in display
     * order. A permission that no screen or policy actually checks (e.g. "Manage Settings") is
     * left out on purpose, so the picker doesn't list permissions that do nothing.
     *
     * @var array<string, list<string>>
     */
    private const PERMISSION_GROUPS = [
        'Dashboard' => ['View Advanced Dashboard'],
        'Partnership' => ['View Partnership', 'Manage Partnership', 'Reverse payouts'],
        'Sales' => ['View Sales Management', 'Point of Sales', 'View Sales History', 'Edit Sales', 'Delete Sales'],
        'Inventory' => ['View Inventory Management', 'View Current Stock', 'View Adjustment History', 'Adjust Stock', 'Stock Transfer'],
        'Purchases' => ['View Purchase Management', 'Receive Goods', 'Purchase History', 'Edit Purchase'],
        'Expenses' => ['View Expense Management', 'View Expenses', 'Add Expenses', 'Edit Expenses'],
        'Reports' => ['View Reports'],
        'Customers' => ['Manage Customers'],
        'User Management' => ['View User Management', 'View Users', 'Manage Users', 'View Roles', 'Manage Roles'],
        'Masters' => [
            'View Masters', 'View Products', 'Manage Products', 'View Products Categories', 'Manage Products Categories',
            'View Expense Categories', 'Manage Expense Categories', 'View Suppliers', 'Manage Suppliers',
            'View Reminders', 'Add Reminders', 'Edit Reminders', 'Delete Reminders',
        ],
        'Settings' => ['View Settings'],
    ];

    public function index()
    {
        $roles = Role::get();
        $permissions = Permission::get();

        return view('roles.index', compact('roles', 'permissions'));
    }

    public function create()
    {
        $permissionGroups = $this->groupedPermissions();

        return view('roles.create', compact('permissionGroups'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'unique:roles|required|string|min:2|max:50',
            'description' => 'required|string|min:5|max:50',
            'permissions' => 'required|array',
            'permissions.*' => 'integer|exists:permissions,id',
        ]);

        $role = Role::create([
            'name' => $request->name,
            'description' => $request->description,
        ]);

        // The form sends permission IDs; laravel-permission v6 treats plain strings
        // as permission NAMES, so pass the Permission models instead.
        $role->syncPermissions($this->selectedPermissions($request));

        session()->flash('alert-success', 'Role created successfully!');

        return redirect()->route('roles.index');
    }

    public function edit($id)
    {
        $role = Role::findOrFail($id);

        // Cast to int: pluck('id') can come back as strings depending on the DB driver's
        // PDO attributes, which broke the view's in_array() ticking check on some servers.
        $rolePermissions = $role->permissions()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $permissionGroups = $this->groupedPermissions();

        return view('roles.edit', compact('role', 'permissionGroups', 'rolePermissions'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'id' => 'required|exists:roles,id',
            'name' => ['required', 'string', 'min:2', 'max:50', Rule::unique('roles', 'name')->ignore($request->id)],
            'description' => 'required|string|min:5|max:50',
            'permissions' => 'required|array',
            'permissions.*' => 'integer|exists:permissions,id',
        ]);

        $role = Role::findOrFail($request->id);
        $role->name = $request->name;
        $role->description = $request->description;
        $role->save();

        $role->syncPermissions($this->selectedPermissions($request));

        session()->flash('alert-success', 'Role updated successfully!');

        return redirect()->route('roles.index');
    }

    public function destroy(Request $request)
    {
        $role = Role::find($request->role_id);

        if ($role) {
            $role->syncPermissions([]);
            $role->delete();
        }

        session()->flash('alert-success', 'Role deleted successfully!');

        return back();
    }

    /** The ticked permission IDs from the form, as Permission models. */
    private function selectedPermissions(Request $request)
    {
        $ids = array_map('intval', (array) $request->input('permissions', []));

        return Permission::whereIn('id', $ids)->get();
    }

    /**
     * All permissions, grouped and ordered per PERMISSION_GROUPS, with empty groups dropped.
     *
     * @return Collection<string, Collection<int, Permission>>
     */
    private function groupedPermissions()
    {
        $permissions = Permission::get()->keyBy('name');

        return collect(self::PERMISSION_GROUPS)
            ->map(fn (array $names) => collect($names)->map(fn ($name) => $permissions->get($name))->filter()->values())
            ->filter(fn ($group) => $group->isNotEmpty());
    }
}
