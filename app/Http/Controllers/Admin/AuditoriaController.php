<?php
#auditoria Controller
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\AuditoriaService;
use App\Services\ExportadorCsv;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class AuditoriaController extends Controller
{
    public function index(Request $request): View
    {
        [$tipo, $desde, $hasta, $q] = $this->filtros($request);

        return view('reportes.auditoria', [
            'registros' => (new AuditoriaService())->consulta($tipo, $desde, $hasta, $q)->paginate(25)->withQueryString(),
            'tipos' => AuditoriaService::TIPOS,
            'filtros' => compact('tipo', 'desde', 'hasta', 'q'),
        ]);
    }

    public function exportar(Request $request): Response
    {
        [$tipo, $desde, $hasta, $q] = $this->filtros($request);

        $filas = (new AuditoriaService())->consulta($tipo, $desde, $hasta, $q)->cursor()->map(fn ($r) => [
            $r->fecha,
            $r->tipo_evento,
            $r->descripcion,
            $r->ip_origen,
            $r->correo_intentado,
            $r->usuario_nombre,
        ]);

        return ExportadorCsv::descargar('auditoria', [
            'Fecha', 'Tipo de evento', 'Descripción', 'IP de origen', 'Correo intentado', 'Usuario',
        ], $filas);
    }

    private function filtros(Request $request): array
    {
        $tipo = $request->query('tipo');
        $q = $request->query('q');

        return [
            is_string($tipo) && in_array($tipo, AuditoriaService::TIPOS, true) ? $tipo : null,
            $this->fecha($request, 'desde'),
            $this->fecha($request, 'hasta'),
            is_string($q) ? trim($q) : '',
        ];
    }

    private function fecha(Request $request, string $clave): ?string
    {
        $valor = $request->query($clave);

        if (! is_string($valor)) {
            return null;
        }

        $fecha = \DateTime::createFromFormat('!Y-m-d', $valor);

        return $fecha && $fecha->format('Y-m-d') === $valor ? $valor : null;
    }
}