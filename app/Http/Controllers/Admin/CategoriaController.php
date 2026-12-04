<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\GuardarCategoriaRequest;
use App\Models\Categoria;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CategoriaController extends Controller
{
    public function index(): View
    {
        $raices = Categoria::whereNull('id_categoria_padre')
            ->with(['hijas' => fn ($q) => $q->orderBy('nombre')])
            ->orderBy('nombre')
            ->get();

        return view('admin.categorias.index', compact('raices'));
    }

    public function create(): View
    {
        return view('admin.categorias.create', [
            'categoria' => new Categoria(),
            'padres' => $this->padres(),
        ]);
    }

    public function store(GuardarCategoriaRequest $request): RedirectResponse
    {
        Categoria::create(array_merge($request->validated(), [
            'id_administrador' => $request->user()->id_usuario,
        ]));

        return redirect()->route('categorias.index')->with('exito', 'La categoría fue creada.');
    }

    public function edit(int $id): View
    {
        $categoria = Categoria::findOrFail($id);

        return view('admin.categorias.edit', [
            'categoria' => $categoria,
            'padres' => $this->padres($categoria->id_categoria),
        ]);
    }

    public function update(GuardarCategoriaRequest $request, int $id): RedirectResponse
    {
        $categoria = Categoria::findOrFail($id);
        $datos = $request->validated();

        if (! empty($datos['id_categoria_padre']) && $categoria->hijas()->exists()) {
            return back()->withInput()->withErrors([
                'id_categoria_padre' => 'Esta categoría tiene subcategorías, así que no puede ser subcategoría de otra.',
            ]);
        }

        $categoria->update($datos);

        return redirect()->route('categorias.index')->with('exito', 'La categoría se actualizó.');
    }

    public function destroy(int $id): RedirectResponse
    {
        Categoria::findOrFail($id)->update(['estado' => 'INACTIVO']);

        return redirect()->route('categorias.index')->with('exito', 'La categoría quedó inactiva.');
    }

    private function padres(int $excluir = 0)
    {
        return Categoria::whereNull('id_categoria_padre')
            ->where('id_categoria', '!=', $excluir)
            ->orderBy('nombre')
            ->get();
    }
}