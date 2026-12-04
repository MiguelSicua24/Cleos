<?php

namespace App\Http\Controllers\Sincronizacion;

use App\Http\Controllers\Controller;
use App\Http\Requests\Sincronizacion\ImportarEnlaceRequest;
use App\Jobs\ProcesarImportacion;
use App\Models\ImportacionCatalogo;
use Illuminate\Http\Request;

class ImportacionController extends Controller
{
    public function index(Request $request)
    {
        $local = $request->user()->local;
        if (! $local) {
            return redirect()->route('home')->with('error', 'Primero crea tu tienda para poder importar productos.');
        }

        $importaciones = ImportacionCatalogo::where('id_local', $local->id_local)
            ->withCount('productos')
            ->orderByDesc('fecha_solicitud')
            ->paginate(10);

        return view('sincronizacion.index', compact('importaciones'));
    }

    public function create()
    {
        return view('sincronizacion.create');
    }

    public function store(ImportarEnlaceRequest $request)
    {
        $local = $request->user()->local;
        if (! $local) {
            return redirect()->route('home')->with('error', 'Primero crea tu tienda para poder importar productos.');
        }

        $url = rtrim($request->validated()['url_red_social'], '/');

        $yaImportada = ImportacionCatalogo::where('id_local', $local->id_local)
            ->where('url_red_social', $url)
            ->where('estado', 'EXITOSA')
            ->exists();

        if ($yaImportada && ! $request->boolean('forzar')) {
            ImportacionCatalogo::create([
                'url_red_social' => $url,
                'estado' => 'DUPLICADA',
                'mensaje_resultado' => 'Enlace ya sincronizado previamente (RF-40); confirme si desea continuar',
                'id_local' => $local->id_local,
            ]);

            return redirect()->route('sincronizacion.create')
                ->withInput(['url_red_social' => $url])
                ->with('duplicado', true);
        }

        $imp = ImportacionCatalogo::create([
            'url_red_social' => $url,
            'estado' => 'EN_PROCESO',
            'id_local' => $local->id_local,
        ]);

        ProcesarImportacion::dispatch($imp->id_importacion);

        return redirect()->route('sincronizacion.index')
            ->with('ok', 'Importación iniciada. Actualiza en unos segundos para ver el resultado.');
    }

    public function show(Request $request, int $id)
    {
        $local = $request->user()->local;
        $importacion = ImportacionCatalogo::where('id_local', $local?->id_local)->findOrFail($id);
        $productos = $importacion->productos()->get();

        return view('sincronizacion.show', compact('importacion', 'productos'));
    }
}