<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserBootstrapCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_creates_a_role_assigned_user_and_audits_without_credentials(): void
    {
        $this->seed();

        $this->artisan('medicore:user:create')
            ->expectsQuestion('Nama pengguna', 'Administrator Demo')
            ->expectsQuestion('Email pengguna', 'admin@example.test')
            ->expectsChoice('Pilih role pengguna', 'IT Administrator', [
                'Cashier',
                'Doctor',
                'IT Administrator',
                'Nurse',
                'Pharmacist',
                'Registration Staff',
                'Super Admin',
            ])
            ->expectsQuestion('Kata sandi', 'LocalSecret123!')
            ->expectsQuestion('Konfirmasi kata sandi', 'LocalSecret123!')
            ->expectsOutput('Akun berhasil dibuat.')
            ->assertSuccessful();

        $user = User::where('email', 'admin@example.test')->firstOrFail();

        $this->assertTrue($user->hasRole('IT Administrator'));
        $this->assertTrue(password_verify('LocalSecret123!', $user->password));
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => null,
            'action' => 'created',
            'module' => 'identity_access',
        ]);
        $this->assertArrayNotHasKey('password', AuditLog::firstOrFail()->new_values);
    }
}
