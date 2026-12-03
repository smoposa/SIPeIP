<?php

namespace Database\Seeders;

use App\Models\Permiso;
use App\Models\Rol;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AuditoriaPermisosSeeder extends Seeder
{
    /**
     * Registrar los permisos iniciales del módulo de auditoría.
     */
    public function run(): void
    {
        DB::transaction(function () {

            $permisos = [

                'ver' => [
                    'ADMIN_GLOBAL',
                    'ADMIN_SISTEMA',
                    'AUDITOR_INSTITUCIONAL',
                ],

                'ver_global' => [
                    'ADMIN_GLOBAL',
                ],

                'exportar' => [
                    'ADMIN_GLOBAL',
                    'AUDITOR_INSTITUCIONAL',
                ],

            ];

            foreach ($permisos as $accion => $codigosRoles) {

                $permiso = Permiso::firstOrCreate(
                    [
                        'modulo' => 'auditoria',
                        'accion' => $accion,
                    ],
                    [
                        'nombre' => ucfirst(
                            str_replace('_', ' ', $accion)
                        ) . ' auditoria',
                    ]
                );

                foreach ($codigosRoles as $codigo) {

                    $rol = Rol::where('codigo', $codigo)
                        ->firstOrFail();

                    $rol->permisos()->syncWithoutDetaching([
                        $permiso->id,
                    ]);
                }
            }
        });
    }
}
