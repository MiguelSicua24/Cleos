@extends('layouts.app')
@section('content')
<h1>Importar producto desde una red social</h1>
@if(session('duplicado'))
    <p style="color:#b45309">Ya importaste este enlace antes. Si quieres continuar, marca la casilla.</p>
@endif
<form method="POST" action="{{ route('sincronizacion.store') }}">
    @csrf
    <label>Enlace de la publicación
        <input type="url" name="url_red_social" value="{{ old('url_red_social') }}" required>
    </label>
    @error('url_red_social') <p style="color:red">{{ $message }}</p> @enderror
    @if(session('duplicado'))
        <label><input type="checkbox" name="forzar" value="1"> Importar de todos modos</label>
    @endif
    <button type="submit">Importar</button>
</form>
@endsection