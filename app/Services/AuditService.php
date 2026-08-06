<?php

namespace App\Services;

use App\Models\Audit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class AuditService
{
    /**
     * Registra un evento en la tabla de auditoría.
     */
    public function log(string $table, string $action, ?array $oldData = null, ?array $newData = null): void
    {
        try {
            Audit::create([
                'user_id'        => Auth::id(),
                'affected_table' => $table,
                'action'         => $action,
                'old_data'       => $oldData,
                'new_data'       => $newData,
                'ip_address'     => request()->ip(),
                'created_at'     => now(),
            ]);
        } catch (\Exception $e) {
            // Log de emergencia en caso de que la tabla de auditoría falle, no debería detener el sistema.
            Log::error('Fallo al guardar auditoría: ' . $e->getMessage());
        }
    }
}
