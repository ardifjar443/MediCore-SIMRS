<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    private const ROLE_DESCRIPTIONS = [
        'Super Admin' => 'Administrasi global tanpa akses klinis atau finansial otomatis.',
        'IT Administrator' => 'Administrasi teknis, pengguna, dan log teknis.',
        'Registration Staff' => 'Pendaftaran pasien, appointment, kunjungan, dan antrean.',
        'Doctor' => 'Pelayanan dan dokumentasi klinis pada encounter yang ditugaskan.',
        'Nurse' => 'Screening dan dokumentasi keperawatan pada encounter aktif yang ditugaskan.',
        'Pharmacist' => 'Pengelolaan obat, stok, dan dispensing resep.',
        'Cashier' => 'Penagihan dan pembayaran sesuai penugasan yang disetujui.',
    ];

    private const ROLE_PERMISSIONS = [
        'Super Admin' => [
            ['users', 'read'],
            ['users', 'update'],
        ],
        'IT Administrator' => [
            ['users', 'create'],
            ['users', 'read'],
            ['users', 'update'],
            ['technical_logs', 'read'],
            ['integration_logs', 'read'],
        ],
        'Registration Staff' => [
            ['patient_data', 'create'],
            ['patient_data', 'read'],
            ['patient_data', 'update'],
            ['appointments', 'create'],
            ['appointments', 'read'],
            ['appointments', 'update'],
            ['queue', 'create'],
            ['queue', 'read'],
            ['queue', 'update'],
            ['encounter', 'create'],
            ['encounter', 'read'],
            ['encounter', 'update'],
        ],
        'Doctor' => [
            ['patient_data', 'read'],
            ['queue', 'read'],
            ['encounter', 'read'],
            ['encounter', 'update'],
            ['diagnosis', 'create'],
            ['diagnosis', 'read'],
            ['diagnosis', 'update'],
            ['vital_signs', 'read'],
            ['nursing_notes', 'read'],
            ['prescription', 'create'],
            ['prescription', 'read'],
            ['prescription', 'update'],
            ['medication', 'read'],
            ['medical_notes', 'create'],
            ['medical_notes', 'read'],
            ['medical_notes', 'update'],
            ['medical_procedures', 'create'],
            ['medical_procedures', 'read'],
            ['medical_procedures', 'update'],
        ],
        'Nurse' => [
            ['patient_data', 'read'],
            ['queue', 'read'],
            ['encounter', 'read'],
            ['encounter', 'update'],
            ['vital_signs', 'create'],
            ['vital_signs', 'read'],
            ['vital_signs', 'update'],
            ['nursing_notes', 'create'],
            ['nursing_notes', 'read'],
            ['nursing_notes', 'update'],
        ],
        'Pharmacist' => [
            ['prescription', 'read'],
            ['medication', 'create'],
            ['medication', 'read'],
            ['medication', 'update'],
            ['inventory', 'read'],
            ['inventory', 'update'],
        ],
        'Cashier' => [
            ['billing', 'read'],
            ['payment', 'create'],
            ['payment', 'read'],
        ],
    ];

    public function run(): void
    {
        $roles = [];

        foreach (self::ROLE_DESCRIPTIONS as $name => $description) {
            $roles[$name] = Role::updateOrCreate(
                ['name' => $name],
                ['description' => $description],
            );
        }

        $permissionKeys = collect(self::ROLE_PERMISSIONS)
            ->flatMap(fn ($permissions) => $permissions)
            ->unique(fn ($permission) => implode(':', $permission));

        $permissions = $permissionKeys->mapWithKeys(function (array $permission) {
            [$resource, $action] = $permission;
            $description = ucfirst(str_replace('_', ' ', $action)).' '.str_replace('_', ' ', $resource);

            $model = Permission::updateOrCreate(
                ['resource' => $resource, 'action' => $action],
                ['description' => $description],
            );

            return ["{$resource}:{$action}" => $model];
        });

        foreach (self::ROLE_PERMISSIONS as $roleName => $grants) {
            $pivot = [];

            foreach ($grants as [$resource, $action]) {
                $permission = $permissions->get("{$resource}:{$action}");
                $pivot[$permission->id] = ['created_at' => now()];
            }

            $roles[$roleName]->permissions()->sync($pivot);
        }
    }
}
