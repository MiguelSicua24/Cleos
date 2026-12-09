<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<style>
    body { font-family: 'DejaVu Sans', sans-serif; font-size: 10px; color: #111827; }
    h1 { font-size: 16px; margin: 0 0 2px; }
    p { margin: 0 0 12px; color: #6b7280; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #4f46e5; color: #ffffff; text-align: left; padding: 6px; font-size: 10px; }
    td { padding: 5px 6px; border-bottom: 1px solid #e5e7eb; }
    tr:nth-child(even) td { background: #f9fafb; }
    .pie { margin-top: 14px; color: #9ca3af; font-size: 9px; }
</style>
</head>
<body>
    <h1>{{ $titulo }}</h1>
    <p>{{ $subtitulo }}</p>
    <table>
        <thead><tr>@foreach ($encabezados as $e)<th>{{ $e }}</th>@endforeach</tr></thead>
        <tbody>
            @forelse ($filas as $fila)
                <tr>@foreach ($fila as $celda)<td>{{ $celda }}</td>@endforeach</tr>
            @empty
                <tr><td colspan="{{ count($encabezados) }}">No hay datos para mostrar.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="pie">Cleos · Centro Comercial Digital</div>
</body>
</html>
