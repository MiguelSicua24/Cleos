<!DOCTYPE html>
<html lang="es">
<body style="font-family: Arial, sans-serif; color: #111827;">
    <h2>{{ $titulo }}</h2>
    <p>{{ $texto }}</p>
    @if ($enlace)
        <p><a href="{{ $enlace }}">Ver en Cleos</a></p>
    @endif
    <p style="color: #6b7280; font-size: 12px;">Cleos · Centro Comercial Digital</p>
</body>
</html>