@extends('layouts.app')

@section('title', $local->nombre_tienda)

@section('content')
    <h1>{{ $local->nombre_tienda }}</h1>
    <p>{{ $local->descripcion }}</p>
@endsection