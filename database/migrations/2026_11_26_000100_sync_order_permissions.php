<?php

use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\PermissionRegistrar;

/**
 * Existing installs were seeded before on-site orders existed, so their role
 * definitions can be missing orders.view / orders.manage. Re-sync the global
 * policy matrix without touching per-user role assignments or hotel scoping.
 */
return new class extends Migration
{
    public function up(): void
    {
        Role::seedPolicies();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        // Policy grants are not schema: keep them so rolling back a later
        // migration never silently revokes access from live users.
    }
};
