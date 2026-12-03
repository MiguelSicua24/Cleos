@extends('layouts.app')

@section('title', 'Mi panel')

@section('content')
    <h1>Hola, {{ $usuario->nombre }}</h1>
    <p>Correo: {{ $usuario->correo }}</p>
    <p>Rol: {{ $usuario->roles->pluck('nombre')->join(', ') }}</p>
@endsection