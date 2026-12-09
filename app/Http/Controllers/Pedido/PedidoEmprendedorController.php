<?php

namespace App\Http\Controllers\Pedido;

use App\Http\Controllers\Concerns\ManejaErroresPedido;
use App\Http\Controllers\Concerns\UsaTiendaPropia;
use App\Http\Controllers\Controller;
use App\Models\Pedido;
use App\Services\PedidoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class PedidoEmprendedorController extends Controller
{
    use ManejaErroresPedido;
    use UsaTiendaPropia;

    private const ESTADOS = ['SOLICITADO', 'COTIZADO', 'CONFIRMADO', 'RECHAZADO', 'CANCELADO'];

    public function index(Request $request): View
    {
        $local = $this->localPropio($request);
        $estado = $request->query('estado');

        $pedidos = Pedido::where('id_local', $local->id_local)
            ->with(['cliente:id_usuario,nombre', 'detalles'])
            ->when(is_string($estado) && in_array($estado, self::ESTADOS, true),
                fn ($q) => $q->where('estado', $estado))
            ->orderByRaw("FIELD(estado, 'SOLICITADO', 'COTIZADO', 'CONFIRMADO', 'RECHAZADO', 'CANCELADO')")
            ->orderByDesc('id_pedido')
            ->paginate(10)
            ->withQueryString();

        return view('pedidos.recibidos.index', [
            'pedidos' => $pedidos,
            'estado' => $estado,
            'estados' => self::ESTADOS,
        ]);
    }

    // El pedido siempre se busca dentro de los de la tienda propia: si es de otra, da 404.
    public function show(Request $request, int $id): View
    {
        $local = $this->localPropio($request);

        $pedido = Pedido::where('id_local', $local->id_local)
            ->with(['cliente', 'detalles.variante.producto'])
            ->findOrFail($id);

        return view('pedidos.recibidos.show', compact('pedido'));
    }

    public function cotizar(Request $request, PedidoService $servicio, int $id): RedirectResponse
    {
        $local = $this->localPropio($request);
        Pedido::where('id_local', $local->id_local)->findOrFail($id);

        $validador = Validator::make($request->all(), [
            'lineas' => ['required', 'array'],
            'lineas.*.precio' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'lineas.*.cantidad' => ['required', 'integer', 'min:0', 'max:100000'],
            'plazo' => ['required', 'date', 'after_or_equal:today'],
            'condiciones' => ['nullable', 'string', 'max:500'],
        ], [
            'required' => 'Completa todos los campos de la cotización.',
            'lineas.*.precio.numeric' => 'El precio debe ser un número.',
            'lineas.*.precio.min' => 'El precio no puede ser negativo.',
            'lineas.*.cantidad.integer' => 'La cantidad debe ser un número entero.',
            'lineas.*.cantidad.min' => 'La cantidad no puede ser negativa.',
            'plazo.date' => 'El plazo debe ser una fecha válida.',
            'plazo.after_or_equal' => 'El plazo no puede estar en el pasado.',
            'condiciones.max' => 'Las condiciones admiten hasta 500 caracteres.',
        ]);

        if ($validador->fails()) {
            return back()->withInput()->with('error', $validador->errors()->first());
        }

        $lineas = [];
        foreach ($request->input('lineas') as $idDetalle => $linea) {
            $lineas[(int) $idDetalle] = $linea;
        }

        $error = $this->intentar(fn () => $servicio->cotizar(
            $request->user(), $id, $lineas, $request->input('plazo'), $request->input('condiciones')
        ));

        return $error
            ? back()->withInput()->with('error', $error)
            : redirect()->route('recibidos.show', $id)->with('exito', 'Cotización enviada al cliente.');
    }

    public function cancelar(Request $request, PedidoService $servicio, int $id): RedirectResponse
    {
        $request->validate(['motivo' => ['nullable', 'string', 'max:255']]);

        $error = $this->intentar(fn () => $servicio->cancelar($request->user(), $id, $request->input('motivo')));

        return $error
            ? back()->with('error', $error)
            : redirect()->route('recibidos.show', $id)->with('exito', 'Pedido cancelado.');
    }

        public function pdf(Request $request, PedidoPdf $pdf, int $id): Response|RedirectResponse
    {
        $local = $this->localPropio($request);
        $pedido = Pedido::where('id_local', $local->id_local)->findOrFail($id);

        if ($pedido->estado !== 'CONFIRMADO') {
            return back()->with('error', 'El resumen en PDF solo está disponible para pedidos confirmados.');
        }

        return $pdf->respuesta($pedido);
    }
}