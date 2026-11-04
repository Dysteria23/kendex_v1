<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Inalterable (RN-10): no admite update ni delete, ni desde el modelo ni desde PostgreSQL. */
class AuditLog extends Model
{
    public $timestamps = false;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['details' => 'array', 'created_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $log) => $log->created_at ??= now('UTC'));
        static::updating(fn () => throw new LogicException('El registro de auditoría es inalterable.'));
        static::deleting(fn () => throw new LogicException('El registro de auditoría es inalterable.'));
    }

    /** Descripción en español de la acción (para pantallas). */
    public function getLabelAttribute(): string
    {
        $entities = ['User' => 'un usuario', 'Expense' => 'una solicitud', 'Department' => 'un departamento',
            'Category' => 'una categoría', 'Budget' => 'un presupuesto', 'Project' => 'un proyecto', 'Setting' => 'una regla'];
        $what = $entities[$this->entity] ?? mb_strtolower($this->entity);

        return match ($this->action) {
            'login' => 'Inició sesión',
            'logout' => 'Cerró sesión',
            'login.failed' => 'Intento de inicio de sesión fallido',
            'login.blocked' => 'Intento de acceso con la cuenta bloqueada',
            'session.revoked' => 'Sesión cerrada por inicio en otro dispositivo',
            'session.deactivated' => 'Sesión cerrada: cuenta desactivada',
            'password.reset' => 'Restableció su contraseña',
            'created' => "Creó {$what}",
            'updated' => "Actualizó {$what}",
            'deleted' => "Eliminó {$what}",
            'expense.approve' => 'Aprobó una solicitud',
            'expense.approve_first' => 'Dio la primera aprobación a una solicitud',
            'expense.reject' => 'Rechazó una solicitud',
            'expense.modify' => 'Pidió modificar una solicitud',
            'expense.cancel' => 'Anuló una solicitud',
            'expense.comment' => 'Comentó una solicitud',
            'expense.resubmit' => 'Reenvió una solicitud corregida',
            'expense.pay' => 'Registró un pago',
            'settings.update' => 'Cambió las reglas del sistema',
            default => $this->action,
        };
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
