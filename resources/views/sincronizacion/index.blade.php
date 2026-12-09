@extends('layouts.app')

@section('title', 'Productos desde mi red social')

@section('content')
    <h1>Productos desde mi red social</h1>
    <p>Aquí ves los enlaces que has traído de Instagram, Facebook o TikTok y qué pasó con cada uno.</p>

    <div class="acciones">
        <a class="boton-chico" href="{{ route('sincronizacion.create') }}">Traer un producto nuevo</a>
        <a class="boton-chico boton-claro" href="{{ route('productos.create') }}">Crear producto a mano</a>
    </div>

    @if($importaciones->contains('estado', 'EN_PROCESO'))
        <meta http-equiv="refresh" content="5">
        <div class="aviso-info">Estamos leyendo tus publicaciones… esta página se actualiza sola.</div>
    @endif

    @php
        $estados = [
            'EN_PROCESO' => ['Leyendo…', 'borrador'],
            'EXITOSA'    => ['Listo para revisar', 'activo'],
            'FALLIDA'    => ['No se pudo leer', 'inactivo'],
            'DUPLICADA'  => ['Ya estaba traído', 'suspendido'],
        ];
    @endphp

    <div class="tabla-envoltura">
        <table class="tabla">
            <thead><tr><th>Fecha</th><th>Publicación</th><th>Estado</th><th>Qué pasó</th><th></th></tr></thead>
            <tbody>
            @forelse($importaciones as $i)
                @php([$texto, $clase] = $estados[$i->estado] ?? [$i->estado, ''])
                <tr>
                    <td>{{ $i->fecha_solicitud?->format('d/m/Y H:i') }}</td>
                    <td>{{ \Illuminate\Support\Str::limit($i->url_red_social, 45) }}</td>
                    <td><span class="insignia insignia-{{ $clase }}">{{ $texto }}</span></td>
                    <td>{{ $i->mensaje_resultado }}</td>
                    <td>@if($i->productos_count)<a href="{{ route('sincronizacion.show', $i->id_importacion) }}">Revisar y publicar</a>@endif</td>
                </tr>
            @empty
                <tr><td colspan="5">Todavía no has traído ningún producto. Toca «Traer un producto nuevo» para empezar.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $importaciones->links() }}
@endsection
