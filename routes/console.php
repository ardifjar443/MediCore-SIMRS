<?php

use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('medicore:user:create', function (AuditLogger $auditLogger) {
    $roleNames = Role::query()->orderBy('name')->pluck('name')->all();

    if ($roleNames === []) {
        $this->error('Role belum tersedia. Jalankan php artisan db:seed terlebih dahulu.');

        return 1;
    }

    $name = $this->ask('Nama pengguna');
    $email = $this->ask('Email pengguna');
    $validator = Validator::make(
        ['name' => $name, 'email' => $email],
        ['name' => ['required', 'string', 'max:150'], 'email' => ['required', 'email', 'max:150', 'unique:users,email']],
    );

    if ($validator->fails()) {
        $this->error($validator->errors()->first());

        return 1;
    }

    $roleName = $this->choice('Pilih role pengguna', $roleNames);
    $password = $this->secret('Kata sandi');
    $passwordConfirmation = $this->secret('Konfirmasi kata sandi');

    if (! is_string($password) || $password === '' || $password !== $passwordConfirmation) {
        $this->error('Kata sandi kosong atau tidak cocok.');

        return 1;
    }

    DB::transaction(function () use ($auditLogger, $email, $name, $password, $roleName) {
        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'is_active' => true,
        ]);
        $role = Role::where('name', $roleName)->firstOrFail();
        $user->roles()->attach($role->id, ['created_at' => now()]);

        $auditLogger->recordSystemAction('identity_access', 'created', $user, [
            'name' => $user->name,
            'email' => $user->email,
            'role' => $roleName,
            'is_active' => true,
        ]);
    });

    $this->info('Akun berhasil dibuat.');

    return 0;
})->purpose('Buat akun pengguna awal secara interaktif tanpa kredensial bawaan');
