<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AuditLogger
{
    private const SENSITIVE_KEYS = [
        'password',
        'token',
        'secret',
        'credential',
        'api_key',
        'national_id',
    ];

    public function record(
        Request $request,
        string $module,
        string $action,
        ?Model $entity = null,
        ?array $oldValues = null,
        ?array $newValues = null,
    ): AuditLog {
        return $this->write(
            $request->user()?->getAuthIdentifier(),
            $request->ip(),
            $request->userAgent(),
            $module,
            $action,
            $entity,
            $oldValues,
            $newValues,
        );
    }

    public function recordSystemAction(
        string $module,
        string $action,
        Model $entity,
        array $newValues,
    ): AuditLog {
        return $this->write(null, null, null, $module, $action, $entity, null, $newValues);
    }

    private function write(
        mixed $userId,
        ?string $ipAddress,
        ?string $userAgent,
        string $module,
        string $action,
        ?Model $entity,
        ?array $oldValues,
        ?array $newValues,
    ): AuditLog {
        return AuditLog::create([
            'user_id' => $userId,
            'action' => $action,
            'module' => $module,
            'entity_type' => $entity?->getMorphClass(),
            'entity_id' => $entity?->getKey(),
            'old_values' => $this->sanitize($oldValues),
            'new_values' => $this->sanitize($newValues),
            'ip_address' => $ipAddress,
            'user_agent' => $userAgent,
            'created_at' => now(),
        ]);
    }

    private function sanitize(?array $values): ?array
    {
        if ($values === null) {
            return null;
        }

        $sanitized = [];

        foreach ($values as $key => $value) {
            $normalizedKey = strtolower((string) $key);
            $sensitive = collect(self::SENSITIVE_KEYS)
                ->contains(fn (string $sensitiveKey) => Str::contains($normalizedKey, $sensitiveKey));

            if ($sensitive) {
                continue;
            }

            $sanitized[$key] = is_array($value) ? $this->sanitize($value) : $value;
        }

        return $sanitized;
    }
}
