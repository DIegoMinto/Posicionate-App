<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitud registrada | Posicionate</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-[#F5F7FA] flex items-center justify-center p-5">

    <div class="max-w-lg w-full bg-white rounded-2xl shadow-lg p-8 text-center">

        <div
            class="w-16 h-16 rounded-full bg-green-100 text-green-700 flex items-center justify-center text-3xl mx-auto">
            ✓
        </div>

        <h1 class="text-2xl font-bold text-[#072e2c] mt-5">
            ¡Solicitud registrada!
        </h1>

        <p class="text-[#64748B] mt-3">
            Hemos recibido tu solicitud de certificado para:
        </p>

        <p class="font-bold mt-2">
            {{ $curso->nombre }}
        </p>

        <div class="bg-[#F5F7FA] rounded-xl p-5 mt-6 text-left">

            <p class="text-sm text-[#64748B]">Número de solicitud</p>
            <p class="font-bold text-lg">#{{ $solicitud->id }}</p>

            <p class="text-sm text-[#64748B] mt-4">Tipo de certificado</p>
            <p class="font-semibold">
                {{ $solicitud->tipo_certificado === 'digital' ? 'Digital' : 'Físico' }}
            </p>

            <p class="text-sm text-[#64748B] mt-4">Estado</p>
            <p class="font-semibold">
                {{ $solicitud->tipo_certificado === 'digital'
    ? 'Solicitud recibida'
    : 'Pago pendiente de revisión' }}
            </p>

        </div>

        <p class="text-sm text-[#64748B] mt-6">
            Gracias por confiar en Posicionate. El área académica dará seguimiento a tu solicitud.
        </p>

    </div>

</body>

</html>