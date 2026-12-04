<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\Response;

class AuditoriaReporteService
{
    public function descargar(Collection $registros, string $formato, string $seccion): Response
    {
        $encabezados = [
            'ID', 'Fecha y hora', 'Usuario', 'Rol', 'Entidad', 'Módulo',
            'Acción', 'Resultado', 'Tipo de recurso', 'ID del recurso',
            'Descripción', 'Valores anteriores', 'Valores nuevos',
        ];

        $filas = $registros->map(fn ($registro) => [
            (string) $registro->id,
            $registro->created_at?->copy()->timezone('America/Guayaquil')->format('d/m/Y H:i:s'),
            $registro->usuario_nombre ?? 'Sin usuario identificado',
            $registro->rol_nombre ?? $registro->rol_codigo,
            $registro->entidad_nombre ?? ($registro->entidad_id ? 'Entidad '.$registro->entidad_id : 'Global'),
            $registro->modulo,
            $registro->accion,
            $registro->resultado,
            $registro->recurso_tipo,
            $registro->recurso_id,
            $registro->descripcion,
            $this->valores($registro->valores_anteriores),
            $this->valores($registro->valores_nuevos),
        ]);

        $fecha = now('America/Guayaquil');
        $nombre = 'auditoria-'.$seccion.'-'.$fecha->format('Ymd-His');

        if ($formato === 'pdf') {
            $documento = Pdf::loadView('auditoria.reporte-pdf', [
                'filas' => $filas,
                'seccion' => $seccion,
                'fecha' => $fecha->format('d/m/Y H:i:s'),
            ])->setPaper('a4', 'landscape');

            $documento->render();
            $canvas = $documento->getDomPDF()->getCanvas();
            $canvas->page_text(700, 565, 'Página {PAGE_NUM} de {PAGE_COUNT}', null, 8, [0.3, 0.3, 0.3]);

            return $documento->download($nombre.'.pdf')
                ->header('Cache-Control', 'no-store, private');
        }

        return response()->streamDownload(function () use ($encabezados, $filas): void {
            $libro = new Spreadsheet();

            try {
                $hoja = $libro->getActiveSheet();
                $hoja->setTitle('Auditoría');
                $hoja->fromArray($encabezados, null, 'A1');
                $hoja->getStyle('A1:M1')->getFont()->setBold(true);
                $hoja->freezePane('A2');

                foreach ($filas as $indice => $fila) {
                    foreach ($fila as $columna => $valor) {
                        // Escribir como texto para evitar la ejecución de fórmulas.
                        $hoja->setCellValueExplicit(
                            chr(65 + $columna).($indice + 2),
                            (string) ($valor ?? ''),
                            DataType::TYPE_STRING
                        );
                    }
                }

                foreach (range('A', 'M') as $columna) {
                    $hoja->getColumnDimension($columna)->setWidth(in_array($columna, ['K', 'L', 'M'], true) ? 55 : 22);
                }

                $hoja->setAutoFilter('A1:M'.($filas->count() + 1));
                (new Xlsx($libro))->save('php://output');
            } finally {
                $libro->disconnectWorksheets();
            }
        }, $nombre.'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, private',
        ]);
    }

    private function valores(?array $valores): string
    {
        return $valores === null ? '' : (string) json_encode($valores, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
