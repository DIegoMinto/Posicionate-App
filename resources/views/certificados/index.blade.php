<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitudes de Certificados - Posicionate</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>

    <x-layout-dashboard :usuario="$usuario">

        <x-page-header titulo="Solicitudes de Certificados">
            <a href="{{ route('programs.index') }}" class="btn-back">
                ← Volver
            </a>
        </x-page-header>

        <div class="p-6">

            <div class="bg-white p-6 rounded-sm border-2 border-brand-gold shadow-md">

                {{-- ENCABEZADO --}}
                <div
                    class="flex flex-col md:flex-row justify-between items-start md:items-center mb-6 border-b-2 border-brand-green pb-4 gap-3">

                    <div>
                        <h1 class="text-2xl font-bold text-brand-green uppercase tracking-tighter">
                            Gestión de Certificados
                        </h1>

                        <p class="text-xs text-gray-500 mt-1 uppercase font-bold">
                            Curso: {{ $curso->nombre }}
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">

                        <a href="{{ route('certificados.participantes.pdf', $curso->id_curso) }}" target="_blank"
                            class="btn-gold">
                            <i class="fas fa-file-pdf mr-2"></i>
                            Lista de participantes PDF
                        </a>

                        <a href="{{ route('certificados.configuracion', $curso->id_curso) }}" class="btn-gold"
                            title="Configurar certificados de este curso">
                            Configuración de Certificados
                        </a>

                    </div>

                </div>

                {{-- RESUMEN --}}
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">

                    <div class="border border-gray-200 p-4 rounded-sm">
                        <p class="text-[10px] uppercase font-bold text-gray-400">
                            Total de solicitudes
                        </p>

                        <p class="text-2xl font-black text-brand-green mt-2">
                            {{ $totalSolicitudes }}
                        </p>
                    </div>

                    <div class="border border-gray-200 p-4 rounded-sm">
                        <p class="text-[10px] uppercase font-bold text-gray-400">
                            Certificados digitales
                        </p>

                        <p class="text-2xl font-black text-brand-green mt-2">
                            {{ $digitales }}
                        </p>
                    </div>

                    <div class="border border-gray-200 p-4 rounded-sm">
                        <p class="text-[10px] uppercase font-bold text-gray-400">
                            Certificados físicos
                        </p>

                        <p class="text-2xl font-black text-brand-green mt-2">
                            {{ $fisicos }}
                        </p>
                    </div>

                </div>

                {{-- TABLA --}}
                <div class="overflow-x-auto border border-gray-200">

                    <table class="w-full text-left border-collapse">

                        <thead>
                            <tr class="bg-brand-green text-white text-[10px] uppercase tracking-wider">
                                <th class="p-3">N.º</th>
                                <th class="p-3">Estudiante</th>
                                <th class="p-3">Tipo</th>
                                <th class="p-3">Datos de solicitud</th>
                                <th class="p-3">Fecha</th>
                                <th class="p-3 text-center">Estado</th>
                                <th class="p-3 text-center">Comprobante</th>
                                <th class="p-3 text-center">Acciones</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-gray-200 text-xs text-gray-700">

                            @forelse ($solicitudes as $index => $solicitud)

                                @php
                                    $estudiante = $solicitud->cursoEstudiante?->estudiante;
                                    $comprobante = $solicitud->comprobantes->first();

                                    $nombreCompleto = $estudiante
                                        ? trim(
                                            $estudiante->nombre . ' ' .
                                            $estudiante->apellido_p . ' ' .
                                            $estudiante->apellido_m
                                        )
                                        : 'Sin nombre';

                                    $estadoTexto = [
                                        'solicitado' => 'Solicitado',
                                        'pago_pendiente' => 'Pago pendiente',
                                        'pago_en_revision' => 'Pago en revisión',
                                        'aprobado' => 'Aprobado',
                                        'rechazado' => 'Rechazado',
                                        'en_preparacion' => 'En preparación',
                                        'enviado' => 'Enviado',
                                    ][$solicitud->estado] ?? ucfirst(str_replace('_', ' ', $solicitud->estado));
                                @endphp

                                <tr class="hover:bg-gray-50">

                                    {{-- NÚMERO --}}
                                    <td class="p-3">
                                        {{ $solicitudes->firstItem() + $index }}
                                    </td>

                                    {{-- ESTUDIANTE --}}
                                    <td class="p-3 min-w-[190px]">
                                        <p class="font-bold text-brand-green">
                                            {{ $nombreCompleto }}
                                        </p>

                                        <p class="text-gray-400 mt-1">
                                            CI: {{ $estudiante?->ci ?? 'No disponible' }}
                                        </p>
                                    </td>

                                    {{-- TIPO --}}
                                    <td class="p-3">
                                        <span class="font-bold uppercase">
                                            {{ $solicitud->tipo_certificado === 'fisico' ? 'Físico' : 'Digital' }}
                                        </span>
                                    </td>

                                    {{-- DATOS DE SOLICITUD --}}
                                    <td class="p-3 min-w-[230px]">

                                        @if ($solicitud->tipo_certificado === 'digital')

                                            <div class="space-y-1">
                                                <p class="font-bold text-brand-green">
                                                    <i class="fas fa-envelope mr-1"></i>
                                                    Correo de destino
                                                </p>

                                                <p class="text-gray-600 break-all">
                                                    {{ $solicitud->correo_destino ?: 'No registrado' }}
                                                </p>
                                            </div>

                                        @else

                                            <div class="space-y-2">

                                                <div>
                                                    <p class="font-bold text-brand-green">
                                                        <i class="fas fa-user mr-1"></i>
                                                        Destinatario
                                                    </p>

                                                    <p class="text-gray-600">
                                                        {{ $solicitud->nombre_destinatario ?: 'No registrado' }}
                                                    </p>
                                                </div>

                                                <div>
                                                    <p class="font-bold text-brand-green">
                                                        <i class="fas fa-map-marker-alt mr-1"></i>
                                                        Lugar de entrega
                                                    </p>

                                                    <p class="text-gray-600">
                                                        {{ $solicitud->ciudad ?: 'Sin ciudad' }},
                                                        {{ $solicitud->departamento ?: 'Sin departamento' }}
                                                    </p>
                                                </div>

                                                <div>
                                                    <p class="font-bold text-brand-green">
                                                        <i class="fas fa-phone mr-1"></i>
                                                        Celular de contacto
                                                    </p>

                                                    <p class="text-gray-600">
                                                        {{ $solicitud->telefono_contacto ?: 'No registrado' }}
                                                    </p>
                                                </div>

                                            </div>

                                        @endif

                                    </td>

                                    {{-- FECHA --}}
                                    <td class="p-3 whitespace-nowrap">
                                        {{ $solicitud->created_at?->format('d/m/Y H:i') }}
                                    </td>

                                    {{-- ESTADO --}}
                                    <td class="p-3 text-center">
                                        <span
                                            class="inline-block px-2 py-1 rounded font-bold
                                                                                {{ $solicitud->estado === 'aprobado' ? 'bg-green-100 text-green-700' : '' }}
                                                                                {{ $solicitud->estado === 'rechazado' ? 'bg-red-100 text-red-700' : '' }}
                                                                                {{ in_array($solicitud->estado, ['pago_pendiente', 'pago_en_revision']) ? 'bg-yellow-100 text-yellow-800' : '' }}
                                                                                {{ !in_array($solicitud->estado, ['aprobado', 'rechazado', 'pago_pendiente', 'pago_en_revision']) ? 'bg-gray-100 text-gray-700' : '' }}">
                                            {{ $estadoTexto }}
                                        </span>
                                    </td>

                                    {{-- COMPROBANTE --}}
                                    <td class="p-3 text-center">

                                        @if ($comprobante)

                                            <a href="{{ $comprobante->archivo }}" target="_blank" rel="noopener noreferrer"
                                                class="inline-flex items-center gap-2 text-blue-600 hover:text-blue-800 font-semibold whitespace-nowrap">

                                                <i class="fas fa-file-image"></i>
                                                Ver comprobante

                                            </a>

                                        @else

                                            <span class="text-gray-400">
                                                No adjuntado
                                            </span>

                                        @endif

                                    </td>

                                    {{-- ACCIONES --}}
                                    <td class="p-3 text-center">

                                        @if ($solicitud->tipo_certificado === 'fisico' && $comprobante)

                                            <span class="text-yellow-700 font-bold">
                                                Pendiente de revisión
                                            </span>

                                        @elseif ($solicitud->tipo_certificado === 'fisico')

                                            <span class="text-gray-500">
                                                Esperando comprobante
                                            </span>

                                        @else

                                            <span class="text-brand-green font-bold">
                                                Solicitud digital
                                            </span>

                                        @endif

                                    </td>

                                </tr>

                            @empty

                                <tr>
                                    <td colspan="8" class="p-10 text-center">

                                        <p class="font-bold uppercase text-xs text-gray-400">
                                            No hay solicitudes registradas
                                        </p>

                                        <p class="text-[10px] mt-2 text-gray-400">
                                            Las solicitudes de certificados de este curso aparecerán aquí.
                                        </p>

                                    </td>
                                </tr>

                            @endforelse

                        </tbody>

                    </table>

                </div>

                <x-pagination :paginator="$solicitudes" />
            </div>

        </div>

    </x-layout-dashboard>

</body>

</html>