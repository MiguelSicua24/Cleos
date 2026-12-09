<?php

namespace App\Http\Controllers\Pedido;

use App\Exceptions\PedidoException;
use App\Http\Controllers\Controller;
use App\Models\Pedido;
use App\Services\Carrito;
use App\Services\PedidoService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use App\Services\PedidoPdf;
use Illuminate\Http\Response;
use App\Http\Controllers\Concerns\ManejaErroresPedido;
use Illuminate\Support\Facades\Validator;

class PedidoController extends Controller
{
    use ManejaErroresPedido;

    public function index(Request $request): View
    {
        $pedidos = Pedido::where('id_cliente', $request->user()->id_usuario)
            ->with(['local:id_local,nombre_tienda,url_tienda', 'detalles'])
            ->orderByDesc('id_pedido')
            ->paginate(10);

        return view('pedidos.index', compact('pedidos'));
    }

    // El pedido siempre se busca dentro de los del cliente: si es de otro, da 404.
    public function show(Request $request, int $id): View
    {
        $pedido = Pedido::where('id_cliente', $request->user()->id_usuario)
            ->with(['local', 'detalles.variante.producto'])
            ->findOrFail($id);

        return view('pedidos.show', compact('pedido'));
    }

    public function store(Request $request, Carrito $carrito, PedidoService $servicio, int $local): RedirectResponse
    {
        // Se reconstruye todo desde el carrito del servidor: el formulario solo trae el id de la tienda.
        $grupo = $carrito->detalle()['locales'][$local] ?? null;

        if (! $grupo) {
            return redirect()->route('carrito.index')
                ->with('error', 'No hay productos de esa tienda en tu carrito.');
        }

        $cantidades = [];
        foreach ($grupo['lineas'] as $linea) {
            $cantidades[$linea['variante']->id_variante] = $linea['cantidad'];
        }

        try {
            $pedido = $servicio->crear($request->user(), $local, $cantidades);
        } catch (PedidoException $e) {
            return redirect()->route('carrito.index')->with('error', $e->getMessage());
        } catch (QueryException $e) {
            // SQLSTATE 45000 = regla de negocio de un trigger, con mensaje legible para el usuario.
            if (($e->errorInfo[0] ?? '') === '45000') {
                return redirect()->route('carrito.index')->with('error', $e->errorInfo[2] ?? 'No se pudo enviar el pedido.');
            }

            report($e);

            return redirect()->route('carrito.index')
                ->with('error', 'No se pudo enviar el pedido. Inténtalo de nuevo.');
        }

        foreach (array_keys($cantidades) as $idVariante) {
            $carrito->quitar($idVariante);
        }

        $mensaje = $pedido->esNormal()
            ? 'Tu compra quedó confirmada.'
            : 'Tu solicitud fue enviada. El emprendedor te responderá con una cotización.';

        return redirect()->route('pedidos.show', $pedido->id_pedido)->with('exito', $mensaje);
    }

        public function pdf(Request $request, PedidoPdf $pdf, int $id): Response|RedirectResponse
    {
        $pedido = Pedido::where('id_cliente', $request->user()->id_usuario)->findOrFail($id);

        if ($pedido->estado !== 'CONFIRMADO') {
            return back()->with('error', 'El resumen en PDF solo está disponible para pedidos confirmados.');
        }

        return $pdf->respuesta($pedido);
        public function responder(Request $request, PedidoService $servicio, int $id): RedirectResponse
    {
        $validador = Validator::make($request->all(), [
            'decision' => ['required', 'in:aceptar,rechazar'],
            'motivo' => ['nullable', 'string', 'max:255'],
        ], [
            'decision.required' => 'Elige si aceptas o rechazas la cotización.',
            'decision.in' => 'Decisión no válida.',
            'motivo.max' => 'El motivo admite hasta 255 caracteres.',
        ]);

        if ($validador->fails()) {
            return back()->with('error', $validador->errors()->first());
        }

        $acepta = $request->input('decision') === 'aceptar';

        $error = $this->intentar(fn () => $servicio->responder(
            $request->user(), $id, $acepta, $request->input('motivo')
        ));

        if ($error) {
            return back()->with('error', $error);
        }

        return redirect()->route('pedidos.show', $id)->with(
            'exito',
            $acepta ? 'Aceptaste la cotización: tu pedido quedó confirmado.' : 'Rechazaste la cotización.'
        );
    }

    public function cancelar(Request $request, PedidoService $servicio, int $id): RedirectResponse
    {
        $request->validate(['motivo' => ['nullable', 'string', 'max:255']]);

        $error = $this->intentar(fn () => $servicio->cancelar($request->user(), $id, $request->input('motivo')));

        return $error
            ? back()->with('error', $error)
            : redirect()->route('pedidos.show', $id)->with('exito', 'Pedido cancelado.');
    }
}