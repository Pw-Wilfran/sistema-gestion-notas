<?php

namespace App\Traits;

use Illuminate\Support\Facades\DB;

/**
 * Trait LogsAudit
 *
 * Centraliza el registro de auditoría para los controladores.
 * Usar: $this->logAudit('ACTION', 'table_name', $oldData, $newData)
 *
 * Campos sensibles que NUNCA se deben registrar:
 *   password, password_hash, remember_token, api_token
 */
trait LogsAudit
{
    /**
     * Campos sensibles que se eliminan antes de persistir en auditoría.
     */
    protected array $auditSensitiveFields = [
        'password',
        'password_hash',
        'remember_token',
        'api_token',
    ];

    /**
     * Registra un evento de auditoría en la tabla `audits`.
     *
     * @param  string       $action     Nombre de la acción: CREATE_USER, UPDATE_GRADE, etc.
     * @param  string       $table      Nombre de la tabla afectada: 'users', 'grades', etc.
     * @param  array|null   $oldData    Estado anterior del registro (null en CREATE).
     * @param  array|null   $newData    Estado nuevo del registro (null en DELETE).
     */
    protected function logAudit(string $action, string $table, ?array $oldData, ?array $newData): void
    {
        $actorId = auth('sanctum')->check() ? auth('sanctum')->id() : null;

        DB::table('audits')->insert([
            'user_id'        => $actorId,
            'affected_table' => $table,
            'action'         => $action,
            'old_data'       => $oldData ? json_encode($this->sanitizeAuditData($oldData)) : null,
            'new_data'       => $newData ? json_encode($this->sanitizeAuditData($newData)) : null,
            'ip_address'     => request()->ip(),
            'created_at'     => now(),
        ]);
    }

    /**
     * Elimina campos sensibles de los datos antes de guardarlos en auditoría.
     */
    protected function sanitizeAuditData(array $data): array
    {
        return array_diff_key($data, array_flip($this->auditSensitiveFields));
    }
}
