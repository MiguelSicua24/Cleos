@extends('layouts.app')

@section('title', 'Registro')

@section('content')
    <div class="tarjeta">
        <h1>Crear cuenta</h1>

        <form method="POST" action="{{ route('registro.store') }}">
            @csrf

            <label for="rol">Tipo de cuenta</label>
            <select id="rol" name="rol" required>
                <option value="">Selecciona...</option>
                <option value="CLIENTE" @selected(old('rol') === 'CLIENTE')>Cliente (quiero comprar)</option>
                <option value="EMPRENDEDOR" @selected(old('rol') === 'EMPRENDEDOR')>Emprendedor (quiero vender)</option>
            </select>
            @error('rol') <p class="error">{{ $message }}</p> @enderror

            <label for="nombre">Nombre completo</label>
            <input id="nombre" type="text" name="nombre" value="{{ old('nombre') }}" placeholder="Ej. Camila Rojas" required>
            @error('nombre') <p class="error">{{ $message }}</p> @enderror

            <label for="correo">Correo</label>
            <input id="correo" type="email" name="correo" value="{{ old('correo') }}" placeholder="ejemplo@correo.com" required>
            @error('correo') <p class="error">{{ $message }}</p> @enderror

            <label for="telefono">Teléfono (opcional)</label>
            <input id="telefono" type="text" name="telefono" value="{{ old('telefono') }}" placeholder="Ej. 3001234567">
            @error('telefono') <p class="error">{{ $message }}</p> @enderror

            <label for="tipo_documento">Tipo de documento</label>
            <select id="tipo_documento" name="tipo_documento" required>
                @foreach (['CC', 'CE', 'TI', 'NIT', 'PASAPORTE'] as $tipo)
                    <option value="{{ $tipo }}" @selected(old('tipo_documento') === $tipo)>{{ $tipo }}</option>
                @endforeach
            </select>
            @error('tipo_documento') <p class="error">{{ $message }}</p> @enderror

            <label for="numero_documento">Número de documento</label>
            <input id="numero_documento" type="text" name="numero_documento" value="{{ old('numero_documento') }}" placeholder="Ej. 1029384756" required>
            @error('numero_documento') <p class="error">{{ $message }}</p> @enderror

            <label for="password">Contraseña</label>
            <input id="password" type="password" name="password" placeholder="Mínimo 8 caracteres" required>
            @error('password') <p class="error">{{ $message }}</p> @enderror

            <label for="password_confirmation">Confirmar contraseña</label>
            <input id="password_confirmation" type="password" name="password_confirmation" placeholder="Repite tu contraseña" required>


            <button type="submit" class="boton">Registrarme</button>
        </form>

        <p>¿Ya tienes cuenta? <a href="{{ route('login') }}">Ingresa</a></p>
    </div>
@endsection