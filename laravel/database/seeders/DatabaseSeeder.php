<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Roles + permissions
        if (class_exists(Role::class)) {
            $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
            $analyst = Role::firstOrCreate(['name' => 'analyst', 'guard_name' => 'web']);
            $viewer = Role::firstOrCreate(['name' => 'viewer', 'guard_name' => 'web']);

            foreach ([
                'shards.read', 'shards.manage',
                'documents.read', 'documents.upload', 'documents.delete',
                'ach.read', 'ach.write',
                'export.read', 'export.write',
                'admin.access',
            ] as $name) {
                Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
            }
            $admin->syncPermissions(Permission::all());
            $analyst->syncPermissions(Permission::whereNotIn('name', ['admin.access'])->get());
            $viewer->syncPermissions(Permission::query()->where('name', 'like', '%.read')->get());
        }

        // Default admin user (idempotent)
        $email = (string) env('SEED_ADMIN_EMAIL', 'admin@shattered.local');
        $password = (string) env('SEED_ADMIN_PASSWORD', 'shattered-admin');
        $user = User::query()->firstOrCreate(
            ['email' => $email],
            ['name' => 'Admin', 'password' => Hash::make($password), 'email_verified_at' => now()],
        );
        if (method_exists($user, 'assignRole') && ! $user->hasRole('admin')) {
            $user->assignRole('admin');
        }
    }
}
