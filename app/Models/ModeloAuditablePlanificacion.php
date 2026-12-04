<?php

namespace App\Models;

use App\Services\AuditoriaPlanificacionService;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Modelo base para las operaciones auditadas de la etapa 4. */
abstract class ModeloAuditablePlanificacion extends Model
{
    public function save(array $options = [])
    {
        $actor = auth()->user();

        // No atribuir al usuario de prueba los datos de migraciones o seeders
        // ejecutados sin sesión autenticada.
        if (!$actor instanceof User) {
            return parent::save($options);
        }

        return $this->getConnection()->transaction(function () use ($options, $actor) {
            $anterior = $this->exists
                ? $this->newQuery()->whereKey($this->getKey())->lockForUpdate()->firstOrFail()
                : null;

            $guardado = parent::save($options);

            if ($guardado) {
                $nuevo = $this->newQuery()->whereKey($this->getKey())->firstOrFail();
                app(AuditoriaPlanificacionService::class)->registrarCambio($actor, $anterior, $nuevo);
            }

            return $guardado;
        });
    }

    public function delete()
    {
        $actor = auth()->user();

        if (!$actor instanceof User || !$this->exists) {
            return parent::delete();
        }

        return $this->getConnection()->transaction(function () use ($actor) {
            $anterior = $this->newQuery()->whereKey($this->getKey())->lockForUpdate()->firstOrFail();
            // Registrar antes de borrar para conservar las relaciones históricas.
            app(AuditoriaPlanificacionService::class)->registrarEliminacion($actor, $anterior);
            $eliminado = parent::delete();
            if (!$eliminado) {
                throw new LogicException('No se pudo eliminar el registro auditado.');
            }
            return $eliminado;
        });
    }
}
