<?php

namespace App\Http\Controllers\Pedido;

use App\Http\Controllers\Controller;
use App\Services\Carrito;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class CarritoController extends Controller
{
    public function index(Carrito $carrito): View
    {
        return view('carrito.index', ['carrito' => $carrito->detalle()]);
    }

    public function agregar(Request $request, Carrito $carrito): RedirectResponse
    {
        $validador = Validator::make($request->all(), [
            'id_variante' => ['required', 'integer', 'min:1'],
            'cantidad' => ['required', 'integer', 'min:1', 'max:1000'],
        ], [
            'id_variante.required' => 'Elige una variante.',
            'cantidad.required' => 'Indica la cantidad.',
            'cantidad.integer' => 'La cantidad debe ser un número entero.',
            'cantidad.min' => 'La cantidad debe ser al menos 1.',
            'cantidad.max' => 'La cantidad es demasiado grande.',
        ]);

        if ($validador->fails()) {
            return back()->with('error', $validador->errors()->first());
        }

        $error = $carrito->agregar((int) $request->input('id_variante'), (int) $request->input('cantidad'));

        return $error
            ? back()->with('error', $error)
            : back()->with('exito', 'Agregado al carrito.');
    }

    public function actualizar(Request $request, Carrito $carrito, int $variante): RedirectResponse
    {
        $validador = Validator::make($request->all(), [
            'cantidad' => ['required', 'integer', 'min:1', 'max:1000'],
        ], [
            'cantidad.required' => 'Indica la cantidad.',
            'cantidad.integer' => 'La cantidad debe ser un número entero.',
            'cantidad.min' => 'La cantidad debe ser al menos 1. Para quitarlo, usa el botón Quitar.',
            'cantidad.max' => 'La cantidad es demasiado grande.',
        ]);

        if ($validador->fails()) {
            return back()->with('error', $validador->errors()->first());
        }

        $error = $carrito->actualizar($variante, (int) $request->input('cantidad'));

        return $error
            ? back()->with('error', $error)
            : back()->with('exito', 'Cantidad actualizada.');
    }

    public function quitar(Carrito $carrito, int $variante): RedirectResponse
    {
        $carrito->quitar($variante);

        return back()->with('exito', 'Producto quitado del carrito.');
    }

    public function vaciar(Carrito $carrito): RedirectResponse
    {
        $carrito->vaciar();

        return back()->with('exito', 'El carrito quedó vacío.');
    }
}