@extends('layouts.app')

@section('title', 'Ingresar')

@section('content')
    <div class="tarjeta">
        <h1>Ingresar</h1>

        <form method="POST" action="{{ route('login.store') }}">
            @csrf

            <label for="correo">Correo</label>
            <input id="correo" type="email" name="correo" value="{{ old('correo') }}" placeholder="ejemplo@correo.com" required autofocus>
            @error('correo') <p class="error">{{ $message }}</p> @enderror

            <label for="password">Contraseña</label>
            <input id="password" type="password" name="password" placeholder="Tu contraseña" required>
            @error('password') <p class="error">{{ $message }}</p> @enderror


            <button type="submit" class="boton">Ingresar</button>
        </form>

        <p>¿No tienes cuenta? <a href="{{ route('registro') }}">Regístrate</a></p>
    </div>
@endsection