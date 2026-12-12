<?php

namespace App\Http\Middleware;

use App\Models\Appointment;
use App\Models\Encounter;
use App\Models\Medication;
use App\Models\Patient;
use App\Models\Prescription;
use App\Models\Queue;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();

        return array_merge(parent::share($request), [
            'auth' => [
                'user' => $user?->only('name', 'email'),
            ],
            'navigation' => $this->navigation($user),
            'quickActions' => $this->quickActions($user),
        ]);
    }

    private function navigation(?User $user): array
    {
        $items = [['label' => 'Beranda', 'href' => '/']];

        if ($user?->can('viewAny', Patient::class)) {
            $items[] = ['label' => 'Pasien', 'href' => '/patients'];
        }
        if ($user?->can('viewAny', Appointment::class)) {
            $items[] = ['label' => 'Appointment', 'href' => '/appointments'];
        }
        if ($user?->can('viewAny', Registration::class)) {
            $items[] = ['label' => 'Registrasi', 'href' => '/registrations'];
        }
        if ($user?->can('viewAny', Queue::class)) {
            $items[] = ['label' => 'Antrean', 'href' => '/queues'];
        }
        if ($user?->can('viewAny', Encounter::class)) {
            $items[] = ['label' => 'Pelayanan klinis', 'href' => '/encounters'];
        }
        if ($user?->can('viewAny', Medication::class)) {
            $items[] = ['label' => 'Obat', 'href' => '/medications'];
        }
        if ($user?->can('viewInventory', Medication::class)) {
            $items[] = ['label' => 'Inventaris', 'href' => '/inventory'];
        }
        if ($user?->can('viewAny', Prescription::class)) {
            $items[] = ['label' => 'Resep', 'href' => '/prescriptions'];
        }

        return $items;
    }

    private function quickActions(?User $user): array
    {
        if (! $user) {
            return [];
        }

        $actions = [];
        if ($user->can('create', Patient::class)) {
            $actions[] = ['label' => 'Daftarkan pasien', 'href' => '/patients/create', 'description' => 'Buat data pasien baru'];
        }
        if ($user->can('create', Appointment::class)) {
            $actions[] = ['label' => 'Buat appointment', 'href' => '/appointments/create', 'description' => 'Atur jadwal kunjungan'];
        }
        if ($user->can('create', Registration::class)) {
            $actions[] = ['label' => 'Registrasi walk-in', 'href' => '/registrations/create', 'description' => 'Daftarkan kunjungan hari ini'];
        }
        if ($user->can('create', Medication::class)) {
            $actions[] = ['label' => 'Tambah obat', 'href' => '/medications/create', 'description' => 'Tambahkan obat ke katalog'];
        }

        return $actions;
    }
}
