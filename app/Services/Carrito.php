<?php

namespace App\Services;

use App\Models\Variante;

class Carrito
{
    private const CLAVE = 'carrito';

    /** @return array<int,int> id_variante => cantidad */
    public function cantidades(): array
    {
        $guardado = session(self::CLAVE, []);
        $resultado = [];

        foreach (is_array($guardado) ? $guardado : [] as $id => $cantidad) {
            if ((int) $cantidad > 0) {
                $resultado[(int) $id] = (int) $cantidad;
            }
        }

        return $resultado;
    }

    public function totalUnidades(): int
    {
        return array_sum($this->cantidades());
    }

    public function agregar(int $idVariante, int $cantidad): ?string
    {
        $variante = $this->variantePublica($idVariante);

        if (! $variante) {
            return 'Ese producto ya no está disponible.';
        }

        $actual = $this->cantidades()[$idVariante] ?? 0;

        return $this->fijar($variante, $actual + $cantidad);
    }

    public function actualizar(int $idVariante, int $cantidad): ?string
    {
        $variante = $this->variantePublica($idVariante);

        if (! $variante) {
            $this->quitar($idVariante);

            return 'Ese producto ya no está disponible y lo quitamos del carrito.';
        }

        return $this->fijar($variante, $cantidad);
    }

    public function quitar(int $idVariante): void
    {
        $items = $this->cantidades();
        unset($items[$idVariante]);
        session([self::CLAVE => $items]);
    }

    public function vaciar(): void
    {
        session()->forget(self::CLAVE);
    }

    /**
     * Devuelve las líneas agrupadas por tienda. Quita o ajusta lo que ya no se puede comprar.
     */
    public function detalle(): array
    {
        $cantidades = $this->cantidades();
        $locales = [];
        $avisos = [];
        $total = 0.0;
        $unidades = 0;

        if ($cantidades) {
            $variantes = Variante::with('producto.local')
                ->whereIn('id_variante', array_keys($cantidades))
                ->whereHas('producto', fn ($p) => $p->publico())
                ->get()
                ->keyBy('id_variante');

            foreach ($cantidades as $id => $cantidad) {
                $variante = $variantes->get($id);

                if (! $variante) {
                    $this->quitar($id);
                    $avisos[] = 'Quitamos del carrito un producto que ya no está disponible.';
                    continue;
                }

                $nombre = $variante->producto->nombre . ' (' . $variante->etiqueta() . ')';
                $disponible = (int) $variante->stock_actual;

                if ($disponible <= 0) {
                    $this->quitar($id);
                    $avisos[] = "Quitamos {$nombre} porque se agotó.";
                    continue;
                }

                if ($cantidad > $disponible) {
                    $cantidad = $disponible;
                    $this->fijar($variante, $cantidad);
                    $avisos[] = "Ajustamos {$nombre} a {$disponible} unidades por disponibilidad.";
                }

                $local = $variante->producto->local;
                $subtotal = (float) $variante->precio * $cantidad;

                $locales[$local->id_local] ??= ['local' => $local, 'lineas' => [], 'subtotal' => 0.0];
                $locales[$local->id_local]['lineas'][] = [
                    'variante' => $variante,
                    'nombre' => $nombre,
                    'cantidad' => $cantidad,
                    'subtotal' => $subtotal,
                ];
                $locales[$local->id_local]['subtotal'] += $subtotal;

                $total += $subtotal;
                $unidades += $cantidad;
            }
        }

        return compact('locales', 'avisos', 'total', 'unidades');
    }

    private function fijar(Variante $variante, int $cantidad): ?string
    {
        $disponible = (int) $variante->stock_actual;

        if ($disponible <= 0) {
            return 'Esa variante está agotada.';
        }

        if ($cantidad > $disponible) {
            return "Solo hay {$disponible} unidades disponibles de esta variante.";
        }

        $items = $this->cantidades();
        $items[(int) $variante->id_variante] = $cantidad;
        session([self::CLAVE => $items]);

        return null;
    }

    private function variantePublica(int $idVariante): ?Variante
    {
        return Variante::with('producto')
            ->whereKey($idVariante)
            ->whereHas('producto', fn ($p) => $p->publico())
            ->first();
    }
}