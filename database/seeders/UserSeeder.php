<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed demo accounts for every role (password: "password").
     */
    public function run(): void
    {
        /** @var array<int, array{email: string, name: string, role: UserRole, is_active: bool, last_login_hours_ago: int|null}> $users */
        $users = [
            ['email' => 'admin@autoinventory.local', 'name' => 'Administrator Sistem', 'role' => UserRole::Administrator, 'is_active' => true, 'last_login_hours_ago' => 2],
            ['email' => 'it.admin@autoinventory.local', 'name' => 'Rizky Pratama', 'role' => UserRole::Administrator, 'is_active' => true, 'last_login_hours_ago' => 30],
            ['email' => 'supervisor@autoinventory.local', 'name' => 'Supervisor Gudang Utama', 'role' => UserRole::Supervisor, 'is_active' => true, 'last_login_hours_ago' => 1],
            ['email' => 'manager.purchasing@autoinventory.local', 'name' => 'Dewi Lestari', 'role' => UserRole::Supervisor, 'is_active' => true, 'last_login_hours_ago' => 5],
            ['email' => 'kepala.gudang@autoinventory.local', 'name' => 'Hendra Gunawan', 'role' => UserRole::Supervisor, 'is_active' => true, 'last_login_hours_ago' => 26],
            ['email' => 'gudang@autoinventory.local', 'name' => 'Staff Operasional Gudang', 'role' => UserRole::WarehouseStaff, 'is_active' => true, 'last_login_hours_ago' => 3],
            ['email' => 'budi.santoso@autoinventory.local', 'name' => 'Budi Santoso', 'role' => UserRole::WarehouseStaff, 'is_active' => true, 'last_login_hours_ago' => 4],
            ['email' => 'siti.rahmawati@autoinventory.local', 'name' => 'Siti Rahmawati', 'role' => UserRole::WarehouseStaff, 'is_active' => true, 'last_login_hours_ago' => 8],
            ['email' => 'agus.wijaya@autoinventory.local', 'name' => 'Agus Wijaya', 'role' => UserRole::WarehouseStaff, 'is_active' => true, 'last_login_hours_ago' => 20],
            ['email' => 'fajar.nugroho@autoinventory.local', 'name' => 'Fajar Nugroho', 'role' => UserRole::WarehouseStaff, 'is_active' => true, 'last_login_hours_ago' => null],
            ['email' => 'eko.prasetyo@autoinventory.local', 'name' => 'Eko Prasetyo', 'role' => UserRole::WarehouseStaff, 'is_active' => false, 'last_login_hours_ago' => 720],
        ];

        foreach ($users as $user) {
            User::query()->updateOrCreate(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'password' => 'password',
                    'role' => $user['role'],
                    'is_active' => $user['is_active'],
                    'email_verified_at' => now(),
                    'last_login_at' => $user['last_login_hours_ago'] !== null ? now()->subHours($user['last_login_hours_ago']) : null,
                ]
            );
        }
    }
}
