<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte de auditoría</title>
    <style>
        @page { margin: 28px 30px 40px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #263648; }
        h1 { font-size: 17px; color: #024687; margin: 0 0 6px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        th, td { border: 1px solid #d1d5db; padding: 6px; vertical-align: top; word-wrap: break-word; }
        th { background: #e8eef5; text-align: left; }
        .actividad { margin-top: 12px; }
        .muted { color: #596579; }
        footer { position: fixed; bottom: -24px; font-size: 8px; color: #596579; }
    </style>
</head>
<body>
    <h1>SIPeIP | Reporte de auditoría</h1>
    <p class="muted">Sección: {{ ucfirst($seccion) }} · Generado: {{ $fecha }} (Ecuador continental) · {{ $filas->count() }} registros</p>
    <footer>Información de solo lectura · Uso autorizado</footer>
    @forelse ($filas as $fila)
        <table class="actividad">
            <thead>
                <tr><th colspan="3">Actividad #{{ $fila[0] }} · {{ $fila[1] }} · {{ $fila[5] }} / {{ $fila[6] }}</th></tr>
            </thead>
            <tbody>
                <tr><td>Usuario: {{ $fila[2] }}<br>Rol: {{ $fila[3] }}</td><td>Entidad: {{ $fila[4] }}<br>Resultado: {{ $fila[7] }}</td><td>Recurso: {{ $fila[8] }} #{{ $fila[9] }}</td></tr>
                <tr><td colspan="3">{{ $fila[10] }}</td></tr>
                <tr><td colspan="3"><strong>Anterior:</strong> {{ $fila[11] ?: '—' }}</td></tr>
                <tr><td colspan="3"><strong>Nuevo:</strong> {{ $fila[12] ?: '—' }}</td></tr>
            </tbody>
        </table>
    @empty
        <p>No existen registros para los filtros seleccionados.</p>
    @endforelse
</body>
</html>
