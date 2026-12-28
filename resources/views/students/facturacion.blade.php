<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Plan de Pagos - {{ $curso->nombre }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    <x-layout-dashboard :usuario="$usuario">

        <x-page-header titulo="Plan de Pagos">
        </x-page-header>

        <div class="p-6">
            <div class="bg-white p-6 rounded-sm border-2 border-brand-gold shadow-md">
                <div class="flex justify-between items-center mb-6">
                    <h1 class="text-2xl font-bold text-brand-green uppercase tracking-tighter">
                        Plan de Pagos - {{ $curso->nombre }}
                    </h1>
                </div>
                <div class="text-sm mb-6 space-y-1 text-black">
                    <p><strong>Nombre del Estudiante:</strong> {{ $estudiante->nombre }} {{ $estudiante->apellido_p }}
                        {{ $estudiante->apellido_m }}
                    </p>
                    <p><strong>CI/NIT:</strong> {{ $estudiante->ci }}</p>
                    <p><strong>Teléfono:</strong> {{ $estudiante->telefono_movil ?? '-' }}</p>

                    @php
                        $liquidado = in_array($inscripcion->estadia, ['retirado', 'abandono']);

                        $total = $pagos->whereNull('id_pago_original')->sum('monto_pagar');
                        $pagado = $pagos->sum('monto_pagado');

                        $pendiente = $liquidado ? 0 : max(0, $total - $pagado);
                    @endphp

                    <p>
                        <strong>Saldo Pendiente:</strong>
                        <span class="{{ $liquidado ? 'text-green-700 font-bold' : '' }}">
                            {{ number_format($pendiente, 2) }} Bs
                        </span>
                    </p>
                    <p><strong>Modalidad de Pago:</strong> {{ $inscripcion->plan->nombre ?? '-' }}</p>
                </div>
                <div class="overflow-x-auto rounded-xl border border-brand-green">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr
                                class="border-b-2 border-brand-gold uppercase text-[10px] font-black bg-brand-green text-white">
                                <th class="py-3 px-4 whitespace-nowrap">N°</th>
                                <th class="py-3 px-4 whitespace-nowrap">Concepto</th>
                                <th class="py-3 px-4 whitespace-nowrap text-right">Fecha Programada</th>
                                <th class="py-3 px-4 whitespace-nowrap text-right">Fecha de Pago</th>
                                <th class="py-3 px-4 whitespace-nowrap text-right">Monto</th>
                                <th class="py-3 px-4 whitespace-nowrap text-right">Monto Pagado</th>
                                <th class="py-3 px-4 whitespace-nowrap text-right">Saldo Pendiente</th>
                                <th class="py-3 px-4 text-center whitespace-nowrap">Estado</th>
                                <th class="py-3 px-4 whitespace-nowrap text-right">N° Recibo</th>
                                <th class="py-3 px-4 text-center whitespace-nowrap">Factura</th>
                                <th class="py-3 px-4 text-center whitespace-nowrap">Adicionales</th>
                            </tr>
                        </thead>
                        <tbody class="text-gray-700 text-[11px] font-medium">

                            @forelse($grupos as $index => $grupo)

                                @php
                                    $raiz = $grupo->raiz;
                                    $movimientos = $grupo->movimientos;

                                    $saldoAnterior = $raiz->monto_pagar;
                                @endphp

                                @foreach($movimientos as $movIndex => $mov)

                                    @php
                                        $montoMovimiento = $mov->monto_pagar;

                                        $saldoMovimiento = $saldoAnterior - $mov->monto_pagado;
                                        if ($liquidado) {
                                            $saldoMovimiento = 0;
                                        }
                                        if ($saldoMovimiento < 0 && abs($saldoMovimiento) < 0.01) {
                                            $saldoMovimiento = 0;
                                        }

                                        $saldoMovimiento = max(0, $saldoMovimiento);

                                        if ($liquidado) {
                                            $saldoMovimiento = 0;
                                        }

                                        $saldoAnterior = $saldoMovimiento;

                                        $esPrincipal = $movIndex === 0;
                                    @endphp

                                    <tr
                                        class="border-b border-gray-100 hover:bg-gray-50 transition-colors text-black align-top">

                                        <td class="py-3 px-4">
                                            @if($esPrincipal)
                                                {{ $index + 1 }}
                                            @endif
                                        </td>

                                        <td class="py-3 px-4 whitespace-nowrap">
                                            @if($esPrincipal)
                                                {{ $raiz->detalle }}
                                            @else
                                                <span class="text-gray-400">—</span>
                                            @endif
                                        </td>

                                        <td class="py-3 px-4 whitespace-nowrap text-right">
                                            @if($esPrincipal && $raiz->fecha_programada)
                                                {{ \Carbon\Carbon::parse($raiz->fecha_programada)->format('d/m/Y') }}
                                            @else
                                                <span class="text-gray-400">-</span>
                                            @endif
                                        </td>

                                        <td class="py-3 px-4 whitespace-nowrap text-right">
                                            @if($mov->fecha_pagada)
                                                {{ \Carbon\Carbon::parse($mov->fecha_pagada)->format('d/m/Y') }}
                                            @else
                                                <span class="text-yellow-600 font-bold">Pendiente</span>
                                            @endif
                                        </td>

                                        <td class="py-3 px-4 whitespace-nowrap text-right">
                                            {{ number_format($montoMovimiento, 2) }} Bs
                                        </td>

                                        <td class="py-3 px-4 whitespace-nowrap text-right">
                                            {{ number_format($mov->monto_pagado, 2) }} Bs
                                        </td>

                                        <td class="py-3 px-4 whitespace-nowrap text-right font-semibold">
                                            {{ number_format($saldoMovimiento, 2) }} Bs
                                        </td>

                                        <td class="py-3 px-4 text-center">
                                            @php
                                                if ($mov->estado === 'pagado') {

                                                    $claseEstado = 'bg-green-100 text-green-700';
                                                    $textoEstado = 'Pagado';

                                                } elseif ($liquidado) {

                                                    $claseEstado = 'bg-blue-100 text-blue-700';
                                                    $textoEstado = 'Liquidado';

                                                } else {

                                                    $claseEstado = match ($mov->estado) {
                                                        'revision' => 'bg-yellow-100 text-yellow-700',
                                                        default => 'bg-red-100 text-red-700'
                                                    };

                                                    $textoEstado = match ($mov->estado) {
                                                        'revision' => 'En revisión',
                                                        default => 'Pendiente'
                                                    };
                                                }
                                            @endphp

                                            <span
                                                class="inline-block px-2 py-0.5 rounded-full text-[9px] font-black uppercase {{ $claseEstado }}">
                                                {{ $textoEstado }}
                                            </span>
                                        </td>

                                        <td class="py-3 px-4 whitespace-nowrap text-right">
                                            @if($mov->estado === 'pagado' && $mov->numero_recibo)
                                                <span class="font-semibold text-brand-green">#{{ $mov->numero_recibo }}</span>
                                            @else
                                                <span class="text-gray-400">-</span>
                                            @endif
                                        </td>

                                        <td class="py-3 px-4 text-center whitespace-nowrap"
                                            x-data="{ openFacturas{{ $mov->id_pagos_estudiante }}: false }">

                                            @php $cantidadFacturas = $mov->facturas->count(); @endphp

                                            <div class="inline-flex items-center justify-center gap-1.5">
                                                @if($cantidadFacturas > 0)
                                                    <span
                                                        class="inline-block px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-green-100 text-green-700">
                                                        Sí ({{ $cantidadFacturas }})
                                                    </span>
                                                @elseif($mov->factura)
                                                    <span
                                                        class="inline-block px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-green-100 text-green-700">
                                                        Sí (0 PDF)
                                                    </span>
                                                @else
                                                    <span
                                                        class="inline-block px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-gray-100 text-gray-600">
                                                        No
                                                    </span>
                                                @endif

                                                <button type="button"
                                                    @click="openFacturas{{ $mov->id_pagos_estudiante }} = true"
                                                    title="Ver y gestionar PDFs de factura"
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-sm text-[9px] font-black uppercase bg-brand-green text-white hover:bg-opacity-90 cursor-pointer">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-3.5 h-3.5" fill="none"
                                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                    </svg>
                                                    <span>Ver PDFs</span>
                                                </button>
                                            </div>

                                            <div x-show="openFacturas{{ $mov->id_pagos_estudiante }}"
                                                class="fixed inset-0 z-[100] flex items-center justify-center bg-black/50 backdrop-blur-sm"
                                                x-cloak x-transition>

                                                <div class="bg-white p-6 rounded-sm shadow-2xl w-full max-w-md text-left border-t-4 border-brand-green"
                                                    @click.away="openFacturas{{ $mov->id_pagos_estudiante }} = false">

                                                    <div class="flex justify-between items-center mb-3">
                                                        <h3 class="text-[11px] font-black text-brand-green uppercase">
                                                            Facturas PDF del Pago
                                                        </h3>
                                                        <button type="button"
                                                            @click="openFacturas{{ $mov->id_pagos_estudiante }} = false"
                                                            class="text-gray-400 hover:text-gray-700 text-lg leading-none cursor-pointer">
                                                            &times;
                                                        </button>
                                                    </div>

                                                    <div class="space-y-2 mb-4 max-h-48 overflow-y-auto">
                                                        @forelse($mov->facturas as $fac)
                                                            <div
                                                                class="flex items-center justify-between gap-2 bg-gray-50 border border-gray-200 px-3 py-2 rounded-sm text-[10px]">
                                                                <span class="text-gray-800 font-semibold truncate max-w-[200px]">
                                                                    {{ $fac->nombre_original ?? 'Factura.pdf' }}
                                                                </span>

                                                                <div class="flex items-center gap-2 shrink-0">
                                                                    <a href="{{ $fac->url_pdf }}" target="_blank"
                                                                        rel="noopener noreferrer"
                                                                        class="text-brand-green hover:underline font-bold uppercase text-[9px]">
                                                                        Abrir PDF
                                                                    </a>

                                                                    @if($usuario->hasAnyCargo(['contador', 'asistente_contable']) || $usuario->rol === 'super_admin')
                                                                        <form
                                                                            action="{{ route('pagos.facturas.destroy', $fac->id_factura_pago) }}"
                                                                            method="POST"
                                                                            onsubmit="return confirm('¿Eliminar esta factura PDF?');">
                                                                            @csrf
                                                                            @method('DELETE')
                                                                            <button type="submit"
                                                                                class="text-red-600 hover:text-red-800 font-bold uppercase text-[9px] cursor-pointer">
                                                                                Eliminar
                                                                            </button>
                                                                        </form>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        @empty
                                                            <p class="text-[10px] text-gray-400 italic">Aún no hay PDFs de factura
                                                                cargados.</p>
                                                        @endforelse
                                                    </div>

                                                    @if($usuario->hasAnyCargo(['contador', 'asistente_contable']) || $usuario->rol === 'super_admin')
                                                        <form
                                                            action="{{ route('pagos.facturas.store', $mov->id_pagos_estudiante) }}"
                                                            method="POST" enctype="multipart/form-data">
                                                            @csrf

                                                            <label class="block text-[9px] font-bold text-gray-500 uppercase mb-1">
                                                                Subir uno o más PDFs
                                                            </label>
                                                            <input type="file" name="facturas[]" accept="application/pdf,.pdf"
                                                                multiple required
                                                                class="w-full border-2 border-brand-gold p-2 text-xs mb-4 bg-gray-50">

                                                            <div class="flex justify-end gap-3">
                                                                <button type="button"
                                                                    @click="openFacturas{{ $mov->id_pagos_estudiante }} = false"
                                                                    class="text-[9px] font-bold text-gray-400 uppercase cursor-pointer">
                                                                    Cerrar
                                                                </button>
                                                                <button type="submit"
                                                                    class="bg-brand-green text-white px-4 py-2 rounded-sm text-[9px] font-black uppercase cursor-pointer hover:bg-opacity-90">
                                                                    Subir PDF(s)
                                                                </button>
                                                            </div>
                                                        </form>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>

                                        <td class="py-3 px-4 text-center">
                                            <div class="flex items-center justify-center gap-2" x-data="{
                                                                                                openFecha{{ $mov->id_pagos_estudiante }}: false,
                                                                                                openVerify{{ $mov->id_pagos_estudiante }}: false,
                                                                                                openRecibo{{ $mov->id_pagos_estudiante }}: false,
                                                                                                reciboHtml{{ $mov->id_pagos_estudiante }}: '',
                                                                                                cargando{{ $mov->id_pagos_estudiante }}: false,
                                                                                                verRecibo{{ $mov->id_pagos_estudiante }}() {
                                                                                                    this.openRecibo{{ $mov->id_pagos_estudiante }} = true;
                                                                                                    if (this.reciboHtml{{ $mov->id_pagos_estudiante }}) return;
                                                                                                    this.cargando{{ $mov->id_pagos_estudiante }} = true;
                                                                                                    fetch('{{ route('pagos.recibo.html', $mov->id_pagos_estudiante) }}')
                                                                                                        .then(r => r.text())
                                                                                                        .then(html => {
                                                                                                            this.reciboHtml{{ $mov->id_pagos_estudiante }} = html;
                                                                                                            this.cargando{{ $mov->id_pagos_estudiante }} = false;
                                                                                                        });
                                                                                                }
                                                                                            }">

                                                @if($mov->estado === 'pagado')
                                                    <button type="button" @click="verRecibo{{ $mov->id_pagos_estudiante }}()"
                                                        title="Ver Recibo" class="cursor-pointer">
                                                        <svg xmlns="http://www.w3.org/2000/svg"
                                                            class="w-5 h-5 text-brand-green hover:text-brand-gold transition-colors"
                                                            fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                        </svg>
                                                    </button>

                                                    <div x-show="openRecibo{{ $mov->id_pagos_estudiante }}"
                                                        class="fixed inset-0 z-[100] flex items-center justify-center bg-black/50 backdrop-blur-sm"
                                                        x-cloak x-transition>

                                                        <div class="bg-white rounded-sm shadow-2xl w-full max-w-2xl max-h-[90vh] overflow-y-auto border-t-4 border-brand-green"
                                                            @click.away="openRecibo{{ $mov->id_pagos_estudiante }} = false">

                                                            <div
                                                                class="flex justify-between items-center px-5 py-3 border-b border-gray-200 sticky top-0 bg-white z-10">
                                                                <h3 class="text-[11px] font-black text-brand-green uppercase">
                                                                    Recibo de Pago
                                                                </h3>
                                                                <div class="flex items-center gap-4">
                                                                    <a href="{{ route('pagos.recibo', $mov->id_pagos_estudiante) }}"
                                                                        target="_blank"
                                                                        class="text-[9px] font-black text-brand-green uppercase hover:text-brand-gold flex items-center gap-1">
                                                                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4"
                                                                            fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                                            stroke-width="2">
                                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                                d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                                                        </svg>
                                                                        Descargar PDF
                                                                    </a>
                                                                    <button type="button"
                                                                        @click="openRecibo{{ $mov->id_pagos_estudiante }} = false"
                                                                        class="cursor-pointer text-gray-400 hover:text-gray-700 text-lg leading-none">
                                                                        &times;
                                                                    </button>
                                                                </div>
                                                            </div>

                                                            <div class="p-6">
                                                                <div x-show="cargando{{ $mov->id_pagos_estudiante }}"
                                                                    class="text-center py-10 text-gray-400 text-xs">
                                                                    Cargando recibo...
                                                                </div>
                                                                <div x-show="!cargando{{ $mov->id_pagos_estudiante }}"
                                                                    x-html="reciboHtml{{ $mov->id_pagos_estudiante }}"></div>
                                                            </div>

                                                        </div>
                                                    </div>
                                                @endif

                                                @if(($usuario->hasAnyCargo(['contador', 'asistente_contable']) || $usuario->rol === 'super_admin') && $mov->monto_pagado > 0)

                                                    <button type="button" @click="openFecha{{ $mov->id_pagos_estudiante }} = true"
                                                        title="Cambiar fecha de pago" class="cursor-pointer">
                                                        <svg xmlns="http://www.w3.org/2000/svg"
                                                            class="w-5 h-5 text-brand-green hover:text-brand-gold transition-colors cursor-pointer"
                                                            fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                        </svg>
                                                    </button>

                                                    <div x-show="openFecha{{ $mov->id_pagos_estudiante }}"
                                                        class="fixed inset-0 z-[100] flex items-center justify-center bg-black/50 backdrop-blur-sm"
                                                        x-cloak x-transition>

                                                        <div class="bg-white p-6 rounded-sm shadow-2xl w-85 text-left border-t-4 border-brand-green"
                                                            @click.away="openFecha{{ $mov->id_pagos_estudiante }} = false">

                                                            <h3 class="text-[11px] font-black text-brand-green uppercase mb-2">
                                                                Cambiar Fecha de Pago
                                                            </h3>

                                                            <p class="text-[10px] mb-4 text-gray-600">
                                                                Pago de <span
                                                                    class="font-bold text-black">{{ number_format($mov->monto_pagado, 2) }}
                                                                    Bs</span>.
                                                                Fecha actual:
                                                                <strong>{{ $mov->fecha_pagada ? \Carbon\Carbon::parse($mov->fecha_pagada)->format('d/m/Y') : '-' }}</strong>
                                                            </p>

                                                            <form action="{{ route('pagos.fecha', $mov->id_pagos_estudiante) }}"
                                                                method="POST">
                                                                @csrf
                                                                @method('PUT')

                                                                <label
                                                                    class="block text-[9px] font-bold text-gray-500 uppercase mb-1">Nueva
                                                                    fecha</label>
                                                                <input type="date" name="fecha_pagada" required
                                                                    max="{{ now()->format('Y-m-d') }}"
                                                                    value="{{ $mov->fecha_pagada ? \Carbon\Carbon::parse($mov->fecha_pagada)->format('Y-m-d') : '' }}"
                                                                    class="w-full border-2 border-brand-gold p-2 text-xs mb-3 focus:outline-none bg-gray-50">

                                                                <label
                                                                    class="block text-[9px] font-bold text-gray-500 uppercase mb-1">Clave
                                                                    de Contabilidad</label>
                                                                <input type="password" name="password_contabilidad" required
                                                                    class="w-full border-2 border-brand-gold p-2 text-xs mb-4 focus:outline-none bg-gray-50 placeholder:normal-case"
                                                                    placeholder="Contraseña de Contabilidad">

                                                                <div class="flex justify-end gap-3">
                                                                    <button type="button"
                                                                        @click="openFecha{{ $mov->id_pagos_estudiante }} = false"
                                                                        class="text-[9px] font-bold text-gray-400 uppercase cursor-pointer">
                                                                        Cancelar
                                                                    </button>
                                                                    <button type="submit"
                                                                        class="bg-brand-green text-white px-4 py-2 rounded-sm text-[9px] font-black uppercase cursor-pointer hover:bg-opacity-90">
                                                                        Guardar Fecha
                                                                    </button>
                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                @endif

                                                @if($usuario->hasAnyCargo(['asistente_contable', 'gerente_marketing']) || $usuario->rol === 'super_admin')

                                                    @if($mov->estado === 'revision')
                                                        <button @click="openVerify{{ $mov->id_pagos_estudiante }} = true" type="button"
                                                            title="Validar Pago">

                                                            <svg xmlns="http://www.w3.org/2000/svg"
                                                                class="w-5 h-5 text-brand-green hover:text-brand-gold transition-colors"
                                                                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">

                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    d="M5 13l4 4L19 7" />
                                                            </svg>
                                                        </button>

                                                        <div x-show="openVerify{{ $mov->id_pagos_estudiante }}"
                                                            class="fixed inset-0 z-[100] flex items-center justify-center bg-black/50 backdrop-blur-sm"
                                                            x-cloak x-transition>

                                                            <div class="bg-white p-6 rounded-sm shadow-2xl w-85 text-left border-t-4 border-brand-green"
                                                                @click.away="openVerify{{ $mov->id_pagos_estudiante }} = false">

                                                                <h3 class="text-[11px] font-black text-brand-green uppercase mb-2">
                                                                    Validación de Finanzas
                                                                </h3>

                                                                <p class="text-[10px] mb-4 text-gray-600">
                                                                    Para pasar a estado <strong>COMPLETO</strong> el pago de
                                                                    <span class="font-bold text-black">
                                                                        {{ number_format($mov->monto_pagado, 2) }} Bs
                                                                    </span>,
                                                                    digite la clave maestra de Contabilidad.
                                                                </p>

                                                                <form action="{{ route('pagos.validar', $mov->id_pagos_estudiante) }}"
                                                                    method="POST">

                                                                    @csrf

                                                                    <label
                                                                        class="block text-[9px] font-bold text-gray-500 uppercase mb-1">
                                                                        ¿Emite Factura?
                                                                    </label>
                                                                    <select name="factura"
                                                                        class="w-full border-2 border-brand-gold p-2 text-xs mb-3 focus:outline-none bg-gray-50 cursor-pointer">
                                                                        <option value="0" {{ !$mov->factura ? 'selected' : '' }}>No
                                                                        </option>
                                                                        <option value="1" {{ $mov->factura ? 'selected' : '' }}>Sí
                                                                        </option>
                                                                    </select>

                                                                    <input type="password" name="password_contabilidad" required
                                                                        class="w-full border-2 border-brand-gold p-2 text-xs mb-4 focus:outline-none bg-gray-50 uppercase tracking-widest placeholder:normal-case placeholder:tracking-normal"
                                                                        placeholder="Contraseña de Contabilidad">

                                                                    <div class="flex justify-end gap-3">

                                                                        <button type="button"
                                                                            @click="openVerify{{ $mov->id_pagos_estudiante }} = false"
                                                                            class="text-[9px] font-bold text-gray-400 uppercase cursor-pointer">
                                                                            Cancelar
                                                                        </button>

                                                                        <button type="submit"
                                                                            class="bg-brand-green text-white px-4 py-2 rounded-sm text-[9px] font-black uppercase cursor-pointer hover:bg-opacity-90">
                                                                            Aprobar Pago
                                                                        </button>

                                                                    </div>

                                                                </form>
                                                            </div>
                                                        </div>

                                                    @endif

                                                    @if($movIndex === count($movimientos) - 1 && $saldoMovimiento > 0)

                                                        <a href="{{ route('pagos.edit', $mov->id_pagos_estudiante) }}"
                                                            title="Registrar Pago">

                                                            <svg xmlns="http://www.w3.org/2000/svg"
                                                                class="w-5 h-5 text-brand-green hover:text-brand-gold transition-colors"
                                                                fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">

                                                                <path stroke-linecap="round" stroke-linejoin="round"
                                                                    d="M11 5h2M12 7v10m-7 4h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                            </svg>
                                                        </a>

                                                    @endif

                                                @endif

                                            </div>
                                        </td>

                                    </tr>

                                @endforeach

                            @empty

                                <tr>
                                    <td colspan="11" class="py-12 text-center text-gray-400 italic">
                                        No hay pagos registrados para este estudiante.
                                    </td>
                                </tr>

                            @endforelse

                        </tbody>
                        <tfoot>
                            <tr class="bg-brand-green text-white text-[11px] font-bold">
                                <td colspan="4" class="py-3 px-4 text-right uppercase">
                                    Totales
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    {{ number_format($total, 2) }} Bs
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    {{ number_format($pagado, 2) }} Bs
                                </td>
                                <td class="py-3 px-4 text-right whitespace-nowrap">
                                    {{ number_format($pendiente, 2) }} Bs
                                </td>
                                <td colspan="4"></td>
                            </tr>
                        </tfoot>

                    </table>
                </div>
                <br> <br>
                <a href="{{ route('pagos.pdf', $inscripcion->id) }}" target="_blank"
                    class="inline-flex items-center gap-2 bg-brand-green text-white px-4 py-2 rounded-sm text-xs font-sans font-bold uppercase tracking-tighter hover:bg-opacity-90 transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Exportar PDF
                </a>

                <a href="{{ route('curso.estudiantes', ['id' => $curso->id_curso]) }}"
                    class="inline-flex items-center gap-2 bg-gray-100 text-brand-green px-4 py-2 rounded-sm text-xs font-sans font-bold uppercase tracking-tighter hover:bg-gray-200 transition-colors">

                    <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                        stroke="currentColor" stroke-width="2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7M8 12h13" />
                    </svg>

                    Volver a estudiantes
                </a>

                @if(in_array($usuario->cargo, ['contador', 'asistente_contable']) || $usuario->rol === 'super_admin')

                    <a href="{{ route('students.change', $estudiante->id_estudiante) }}?id_curso={{ $curso->id_curso }}"
                        onclick="return confirm('Esto eliminará TODAS las cuotas actuales del estudiante (incluyendo pagos ya registrados) y generará un plan nuevo desde cero. ¿Deseas continuar?');"
                        class="inline-flex items-center gap-2 bg-brand-gold text-black px-4 py-2 rounded-sm text-xs font-sans font-bold uppercase tracking-tighter hover:bg-opacity-90 transition-colors">

                        <svg xmlns="http://www.w3.org/2000/svg" class="w-4 h-4" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>

                        Cambiar Plan de Pago
                    </a>

                @endif

                @if(in_array($inscripcion->estadia, ['abandono', 'retirado']))

                                <a href="{{ route('students.retiro-abandono.form', [
                        'id_estudiante' => $estudiante->id_estudiante,
                        'id_curso' => $curso->id_curso
                    ]) }}"
                                    class="inline-flex items-center gap-2 bg-brand-gold text-black px-4 py-2 rounded-sm text-xs font-sans font-bold uppercase tracking-tighter hover:bg-opacity-90 transition-colors">

                                    Retiro / Abandono
                                </a>

                                @if($documentoRetiroAbandono && $documentoRetiroAbandono->pdf_url)

                                    <a href="{{ route('retiros-abandonos.documento', $documentoRetiroAbandono->id) }}" target="_blank"
                                        rel="noopener noreferrer"
                                        class="inline-flex items-center gap-2 bg-brand-green text-white px-4 py-2 rounded-sm text-xs font-sans font-bold uppercase tracking-tighter hover:bg-opacity-90 transition-colors">

                                        Ver acta de {{ $documentoRetiroAbandono->tipo }} PDF
                                    </a>

                                @endif

                @endif
            </div>
        </div>

    </x-layout-dashboard>

</body>

</html>