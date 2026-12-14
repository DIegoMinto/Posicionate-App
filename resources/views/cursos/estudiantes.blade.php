<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Estudiantes - {{ $curso->nombre }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body>
    <x-layout-dashboard :usuario="$usuario">

        <x-page-header titulo="Lista de Estudiantes">
            <a href="{{ route('programs.index') }}" class="btn-back">
                ← Volver
            </a>

            <form method="GET" action="{{ route('curso.estudiantes', $curso->id_curso) }}"
                class="flex flex-col lg:flex-row lg:items-end gap-3 flex-wrap">

                {{-- Mantener el parámetro de búsqueda textual si existe --}}
                @if(request('search'))
                    <input type="hidden" name="search" value="{{ request('search') }}">
                @endif

                @if($usuario->hasAnyRole(['admin', 'super_admin']) || $usuario->hasAnyCargo(['coordinador_marketing']))
                    <select name="id_personal" onchange="this.form.submit()"
                        class="bg-white text-black text-[10px] font-bold px-3 py-1.5 rounded-md">

                        <option value="">ASESOR: TODOS</option>

                        @foreach($personales as $per)
                            <option value="{{ $per->id_personal }}" {{ request('id_personal') == $per->id_personal ? 'selected' : '' }}>
                                {{ strtoupper($per->persona->nombre . ' ' . $per->persona->apellido_p) }}
                            </option>
                        @endforeach
                    </select>
                @endif

                <select name="estado" onchange="this.form.submit()"
                    class="bg-white text-black text-[10px] font-bold px-3 py-1.5 rounded-md">

                    <option value="">ESTADO: TODOS</option>

                    <option value="pre_inscrito" {{ request('estado') == 'pre_inscrito' ? 'selected' : '' }}>
                        PRE INSCRITO
                    </option>

                    <option value="inscrito" {{ request('estado') == 'inscrito' ? 'selected' : '' }}>
                        INSCRITO
                    </option>
                </select>

                <select name="moodle_habilitado" onchange="this.form.submit()"
    class="bg-white text-black text-[10px] font-bold px-3 py-1.5 rounded-md">

    <option value="">MOODLE: TODOS</option>
    <option value="na" {{ request('moodle_habilitado') == 'na' ? 'selected' : '' }}>
        N/A
    </option>
    <option value="pendiente" {{ request('moodle_habilitado') == 'pendiente' ? 'selected' : '' }}>
        PENDIENTE
    </option>
    <option value="habilitado" {{ request('moodle_habilitado') == 'habilitado' ? 'selected' : '' }}>
        HABILITADO
    </option>
</select>

                {{-- FILTRO POR ESTADÍA --}}
                <select name="estadia" onchange="this.form.submit()"
    class="bg-white text-black text-[10px] font-bold px-3 py-1.5 rounded-md">

    <option value="">ESTADÍA: TODAS</option>
    <option value="pendiente" {{ request('estadia') == 'pendiente' ? 'selected' : '' }}>
        PENDIENTE
    </option>
    <option value="activo" {{ request('estadia') == 'activo' ? 'selected' : '' }}>
        ACTIVO
    </option>
    <option value="abandono" {{ request('estadia') == 'abandono' ? 'selected' : '' }}>
        ABANDONO
    </option>
    <option value="retirado" {{ request('estadia') == 'retirado' ? 'selected' : '' }}>
        RETIRADO
    </option>
</select>

                <div>
                    <div class="font-sans text-[12px]">Fecha inicio</div>
                    <input type="date" name="fecha_inicio" value="{{ request('fecha_inicio') }}"
                        onchange="this.form.submit()" class="bg-white text-[10px] px-2 py-1.5 rounded-md">
                </div>

                <div>
                    <div class="font-sans text-[12px]">Fecha fin</div>
                    <input type="date" name="fecha_fin" value="{{ request('fecha_fin') }}" onchange="this.form.submit()"
                        class="bg-white text-[10px] px-2 py-1.5 rounded-md">
                </div>

            </form>

            <x-slot name="search">
                <form method="GET" action="{{ route('curso.estudiantes', $curso->id_curso) }}"
                    class="relative bg-white rounded-full">

                    {{-- Preservar filtros seleccionados al realizar una búsqueda --}}
                    @if(request('id_personal')) <input type="hidden" name="id_personal"
                    value="{{ request('id_personal') }}"> @endif
                    @if(request('estado')) <input type="hidden" name="estado" value="{{ request('estado') }}"> @endif
                    @if(request('estadia')) <input type="hidden" name="estadia" value="{{ request('estadia') }}"> @endif
                    @if(request('fecha_inicio')) <input type="hidden" name="fecha_inicio"
                    value="{{ request('fecha_inicio') }}"> @endif
                    @if(request('fecha_fin')) <input type="hidden" name="fecha_fin" value="{{ request('fecha_fin') }}">
                    @endif
                    @if(request('moodle_habilitado')) <input type="hidden" name="moodle_habilitado" value="{{ request('moodle_habilitado') }}"> @endif

                    <input type="text" name="search" value="{{ request('search') }}"
                        placeholder="Buscar por nombre o CI..."
                        class="pl-10 pr-4 py-1.5 text-xs w-64 outline-none rounded-full">

                    <button type="submit"
                        class="absolute left-3 top-1/2 -translate-y-1/2 text-black cursor-pointer hover:opacity-70 focus:outline-none">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                        </svg>
                    </button>

                </form>
            </x-slot>

            
@if($usuario->hasRole('super_admin') || $usuario->hasAnyCargo(['coordinador_marketing', 'asistente_academico', 'coordinador_academico']))
    <div class="flex gap-2">

        <div x-data="{ openExportPdf: false }">

            {{-- BOTÓN PARA ABRIR MODAL --}}
            <button type="button" @click="openExportPdf = true"
                class="bg-red-700 text-white text-[10px] font-bold px-3 py-1.5 rounded-md hover:bg-red-800 transition cursor-pointer">
                Exportar PDF / Excel
            </button>

            {{-- MODAL --}}
            <div x-show="openExportPdf" x-cloak
                class="fixed inset-0 z-[100] flex items-center justify-center bg-black/50 backdrop-blur-sm">

                <div class="bg-white p-6 rounded-sm shadow-2xl w-96 max-w-[95vw] text-left border-t-4 border-red-600 font-sans"
                    @click.away="openExportPdf = false">

                    <h3 class="text-red-600 uppercase mb-4 font-bold text-sm">
                        Configurar exportación
                    </h3>

                    <form method="GET"
                        action="{{ route('curso.estudiantes.export.pdf', $curso->id_curso) }}"
                        id="formExportarEstudiantes">

                        {{-- CONSERVAR FILTROS --}}
                        @foreach(request()->query() as $key => $value)
                            @if(!in_array($key, ['columns', 'exportar_por', 'exportar_direccion']))
                                @if(!is_array($value))
                                    <input type="hidden" name="{{ $key }}" value="{{ $value }}">
                                @endif
                            @endif
                        @endforeach

                        @php
                            $columnasDisponibles = \App\Support\StudentExportColumns::labels();
                        @endphp

                        {{-- SELECCIÓN DE COLUMNAS --}}
                        <h4 class="text-gray-700 font-bold text-[11px] mb-2">
                            COLUMNAS A EXPORTAR
                        </h4>

                        <div class="grid grid-cols-2 gap-2 mb-4 max-h-48 overflow-y-auto">
                            @foreach($columnasDisponibles as $valor => $etiqueta)
                                <label class="flex items-center gap-2 text-[11px] text-gray-700 cursor-pointer">
                                    <input type="checkbox" name="columns[]" value="{{ $valor }}" checked
                                        class="rounded border-gray-300 text-red-600 focus:ring-red-500">
                                    {{ $etiqueta }}
                                </label>
                            @endforeach
                        </div>

                        {{-- ORDEN ALFABÉTICO --}}
                        <div class="border-t border-gray-200 pt-4 mt-3 mb-4">

                            <h4 class="text-gray-800 uppercase font-bold text-[11px] mb-3">
                                <i class="fas fa-sort-alpha-down mr-1"></i>
                                Ordenar estudiantes por
                            </h4>

                            <label class="block text-[10px] font-bold text-gray-600 mb-1">
                                COLUMNA
                            </label>

                            <select name="exportar_por"
                                class="w-full border border-gray-300 rounded-md px-3 py-2 text-xs mb-3">

                                <option value="fecha">Fecha de registro</option>
                                <option value="nombre">Nombre</option>
                                <option value="apellido_p">Apellido paterno</option>
                                <option value="apellido_m">Apellido materno</option>

                            </select>

                            <label class="block text-[10px] font-bold text-gray-600 mb-1">
                                DIRECCIÓN
                            </label>

                            <select name="exportar_direccion"
                                class="w-full border border-gray-300 rounded-md px-3 py-2 text-xs">

                                <option value="asc">A → Z (Ascendente)</option>
                                <option value="desc">Z → A (Descendente)</option>

                            </select>
                        </div>

                        {{-- BOTONES --}}
                        <div class="flex justify-end gap-2 flex-wrap">

                            <button type="button" @click="openExportPdf = false"
                                class="text-[9px] font-sans cursor-pointer uppercase hover:text-red-600 transition-colors px-2">
                                Cancelar
                            </button>

                            {{-- EXPORTAR PDF --}}
                            <button type="submit"
                                formaction="{{ route('curso.estudiantes.export.pdf', $curso->id_curso) }}"
                                class="bg-red-600 text-white px-4 py-2 rounded-sm text-[9px] font-sans uppercase cursor-pointer hover:bg-red-700 transition-colors">
                                Exportar PDF
                            </button>

                            {{-- EXPORTAR EXCEL --}}
                            <button type="submit"
                                formaction="{{ route('curso.estudiantes.export.excel', ['id' => $curso->id_curso]) }}"
                                class="bg-brand-green text-white px-4 py-2 rounded-sm text-[9px] font-sans uppercase cursor-pointer hover:bg-green-800 transition-colors">
                                Exportar Excel
                            </button>

                        </div>

                    </form>
                </div>
            </div>
        </div>

    </div>
@endif

        </x-page-header>

        <div class="p-6">
            <div class="bg-white p-6 rounded-sm border-2 border-brand-gold shadow-md">

                <div class="flex justify-between items-center mb-6">
                    <h1 class="text-2xl font-bold text-brand-green uppercase tracking-tighter">
                        Lista de Estudiantes
                    </h1>
                </div>

                <div class="overflow-x-auto rounded-xl border-brand-green border-1">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr
                                class="border-b-2 border-brand-gold uppercase text-[10px] font-black bg-brand-green text-white">
                                <th class="py-3 px-4 whitespace-nowrap">N°</th>
                                <th class="py-3 px-4 whitespace-nowrap">CI</th>
                                <th class="py-3 px-4 whitespace-nowrap">Ext</th>
                                {{-- NOMBRE --}}
<th class="py-3 px-4 whitespace-nowrap">
    <a href="{{ request()->fullUrlWithQuery([
        'ordenar_por' => 'nombre',
        'direccion' => request('ordenar_por') === 'nombre' && request('direccion') === 'asc' ? 'desc' : 'asc'
    ]) }}"
       class="flex items-center gap-2 hover:text-brand-gold transition-colors">

        Nombre

        @if(request('ordenar_por') === 'nombre')
            <span>{{ request('direccion') === 'asc' ? '↑' : '↓' }}</span>
        @else
            <span class="opacity-40">↕</span>
        @endif
    </a>
</th>

{{-- APELLIDO PATERNO --}}
<th class="py-3 px-4 whitespace-nowrap">
    <a href="{{ request()->fullUrlWithQuery([
        'ordenar_por' => 'apellido_p',
        'direccion' => request('ordenar_por') === 'apellido_p' && request('direccion') === 'asc' ? 'desc' : 'asc'
    ]) }}"
       class="flex items-center gap-2 hover:text-brand-gold transition-colors">

        Apellido Paterno

        @if(request('ordenar_por') === 'apellido_p')
            <span>{{ request('direccion') === 'asc' ? '↑' : '↓' }}</span>
        @else
            <span class="opacity-40">↕</span>
        @endif
    </a>
</th>

{{-- APELLIDO MATERNO --}}
<th class="py-3 px-4 whitespace-nowrap">
    <a href="{{ request()->fullUrlWithQuery([
        'ordenar_por' => 'apellido_m',
        'direccion' => request('ordenar_por') === 'apellido_m' && request('direccion') === 'asc' ? 'desc' : 'asc'
    ]) }}"
       class="flex items-center gap-2 hover:text-brand-gold transition-colors">

        Apellido Materno

        @if(request('ordenar_por') === 'apellido_m')
            <span>{{ request('direccion') === 'asc' ? '↑' : '↓' }}</span>
        @else
            <span class="opacity-40">↕</span>
        @endif
    </a>
</th>
                                <th class="py-3 px-4 whitespace-nowrap">Teléfono</th>
                                <th class="py-3 px-4 whitespace-nowrap">Correo</th>
                                <th class="py-3 px-4 whitespace-nowrap">Asesor</th>
                                <th class="py-3 px-4 whitespace-nowrap">Fecha de Registro</th>
                                <th class="py-3 px-4 text-center whitespace-nowrap">Estado</th>
                                
                                @if(auth()->user()->hasAnyRole(['super_admin', 'admin']) || auth()->user()->hasAnyCargo(['supervisor_academico', 'coordinador_academico', 'asistente_academico', 'coordinador_marketing', 'asistente_contable']))
                                    <th class="py-3 px-4 text-center">Estadía</th>
                                @endif
                                <th class="py-3 px-4 text-center whitespace-nowrap">Moodle</th>
                                <th class="py-3 px-4 whitespace-nowrap">Usuario Moodle</th>
                                <th class="py-3 px-4 whitespace-nowrap">Contraseña Moodle</th>
                                <th class="py-3 px-4 text-center sticky right-0 bg-brand-green">Operaciones</th>
                            </tr>
                        </thead>

                        <tbody class="text-gray-700 text-[11px] font-medium">
                            @forelse($estudiantes as $index => $e)
                                <tr class="border-b border-gray-100 hover:bg-gray-50 transition-colors text-black">

                                    <td class="py-3 px-4">{{ $estudiantes->firstItem() + $index }}</td>

                                    <td class="py-3 px-4 whitespace-nowrap">
                                        {{ $e->ci }}
                                    </td>

                                    <td class="py-3 px-4 whitespace-nowrap">
                                        {{ $e->extension_ci }}
                                    </td>

                                    <td class="py-3 px-4 whitespace-nowrap">
                                        {{ $e->nombre }}
                                    </td>

                                    <td class="py-3 px-4">
                                        {{ $e->apellido_p }}
                                    </td>

                                    <td class="py-3 px-4">
                                        {{ $e->apellido_m }}
                                    </td>

                                    <td class="py-3 px-4 font-mono whitespace-nowrap">
                                        {{ $e->telefono_movil ?? '-' }}
                                    </td>

                                    <td class="py-3 px-4 lowercase whitespace-nowrap">
                                        {{ $e->correo_electronico ?? '-' }}
                                    </td>

                                    
<td class="py-3 px-4 whitespace-nowrap">
    @if($usuario->hasRole('super_admin'))
        <div x-data="{ openAsesor: false }">
            <button
                type="button"
                @click="openAsesor = true"
                class="text-left italic text-brand-green hover:text-brand-gold hover:underline cursor-pointer"
                title="Cambiar asesor"
            >
                {{ $e->asesor_nombre }} {{ $e->asesor_apellido }}
                <span class="ml-1 not-italic">✎</span>
            </button>

            <div
                x-show="openAsesor"
                x-cloak
                class="fixed inset-0 z-[100] flex items-center justify-center bg-black/50 backdrop-blur-sm"
            >
                <div
                    @click.away="openAsesor = false"
                    class="bg-white p-6 rounded-sm shadow-2xl w-full max-w-md mx-4 text-left border-t-4 border-brand-gold"
                >
                    <h3 class="text-brand-green uppercase mb-2 font-bold text-sm">
                        Cambiar asesor
                    </h3>

                    <p class="text-xs text-gray-600 mb-4">
                        Estudiante:
                        <strong class="text-black">
                            {{ $e->nombre }} {{ $e->apellido_p }}
                        </strong>
                    </p>

                    <form
                        action="{{ route('students.updateAsesor', $e->id_estudiante) }}"
                        method="POST"
                    >
                        @csrf
                        @method('PATCH')

                        <input
                            type="hidden"
                            name="id_curso"
                            value="{{ $curso->id_curso }}"
                        >

                        <label class="block text-xs font-bold text-gray-700 mb-2">
                            Seleccionar nuevo asesor
                        </label>

                        <select
                            name="id_personal"
                            required
                            class="w-full border border-gray-300 rounded-sm p-2 text-sm mb-5 bg-white"
                        >
                            @foreach($personales as $per)
                                <option
                                    value="{{ $per->id_personal }}"
                                    {{ (int) $e->id_personal === (int) $per->id_personal ? 'selected' : '' }}
                                >
                                    {{ strtoupper(trim(($per->persona->nombre ?? '') . ' ' . ($per->persona->apellido_p ?? '') . ' ' . ($per->persona->apellido_m ?? ''))) }}
                                </option>
                            @endforeach
                        </select>

                        <div class="flex justify-end gap-3">
                            <button
                                type="button"
                                @click="openAsesor = false"
                                class="text-xs uppercase text-gray-500 hover:text-red-600 cursor-pointer"
                            >
                                Cancelar
                            </button>

                            <button
                                type="submit"
                                class="btn-gold"
                            >
                                Guardar cambio
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @else
        <span class="italic">
            {{ $e->asesor_nombre }} {{ $e->asesor_apellido }}
        </span>
    @endif
</td>


                                    <td class="py-3 px-4 whitespace-nowrap">
                                        {{ \Carbon\Carbon::parse($e->fecha_inscripcion)->format('d/m/Y H:i') }}
                                    </td>

                                    <td class="py-3 px-4 text-center">
                                        <span
                                            class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase
                                                        {{ $e->estado == 'pre_inscrito' ? 'bg-yellow-100 text-yellow-700' : '' }}
                                                        {{ $e->estado == 'inscrito' ? 'bg-green-100 text-green-700' : '' }}">
                                            {{ $e->estado }}
                                        </span>
                                    </td>

                                    @if(auth()->user()->hasAnyRole(['super_admin', 'admin']) || auth()->user()->hasAnyCargo(['supervisor_academico', 'coordinador_academico', 'asistente_academico', 'coordinador_marketing', 'asistente_contable']))
    <td class="py-3 px-4 text-center">
        @if($e->estado === 'pre_inscrito')
            <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-gray-200 text-gray-600">
                Pendiente
            </span>
        @else
            <form action="{{ route('students.updateEstadia', $e->id_estudiante) }}" method="POST" class="inline-block">
                @csrf
                @method('PATCH')
                <input type="hidden" name="id_curso" value="{{ $curso->id_curso }}">

                <select name="estadia" onchange="this.form.submit()" class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase border-0 cursor-pointer focus:ring-1 focus:ring-gray-400 font-poppins
                    {{ $e->estadia === 'activo' ? 'bg-green-100 text-green-700' : '' }}
                    {{ $e->estadia === 'abandono' ? 'bg-yellow-100 text-yellow-700' : '' }}
                    {{ $e->estadia === 'retirado' ? 'bg-red-100 text-red-700' : '' }}">

                    <option value="activo" {{ $e->estadia === 'activo' ? 'selected' : '' }}
                        class="bg-white text-gray-800 font-sans font-normal normal-case">Activo</option>
                    <option value="abandono" {{ $e->estadia === 'abandono' ? 'selected' : '' }}
                        class="bg-white text-gray-800 font-sans font-normal normal-case">Abandono</option>
                    <option value="retirado" {{ $e->estadia === 'retirado' ? 'selected' : '' }}
                        class="bg-white text-gray-800 font-sans font-normal normal-case">Retirado</option>
                </select>
            </form>
        @endif
    </td>
@endif
<td class="py-3 px-4 text-center whitespace-nowrap">
    @if(!$e->moodle_usuario)
        <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-gray-200 text-gray-500">
            N/A
        </span>
    @elseif($e->moodle_habilitado === 'habilitado')
        <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-green-100 text-green-700">
            Habilitado
        </span>
    @elseif($usuario->hasRole('super_admin'))
        <div x-data="{ openMoodle: false }">
            <button @click="openMoodle = true"
                class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-yellow-100 text-yellow-700 hover:bg-yellow-200 transition cursor-pointer">
                Pendiente
            </button>

            <div x-show="openMoodle" x-cloak
                class="fixed inset-0 z-[100] flex items-center justify-center bg-black/50 backdrop-blur-sm">

                <div class="bg-white p-6 rounded-sm shadow-2xl w-80 text-left border-t-4 border-brand-green font-sans"
                    @click.away="openMoodle = false">

                    <h3 class="text-brand-green uppercase mb-2 font-bold">
                        Habilitar Moodle
                    </h3>

                    <p class="text-[10px] mb-4 text-gray-600">
                        Vas a habilitar a:<br>
                        <span class="text-black font-bold uppercase">
                            {{ $e->nombre }} {{ $e->apellido_p }}
                        </span>
                    </p>

                    <p class="text-[10px] mb-1 text-gray-600">
                        Usuario: <span class="font-mono text-black">{{ $e->moodle_usuario }}</span>
                    </p>
                    <p class="text-[10px] mb-4 text-gray-600">
                        Contraseña: <span class="font-mono text-black">{{ $e->moodle_password }}</span>
                    </p>

                    <form action="{{ route('estudiantes.moodle.habilitar', $e->id_estudiante) }}" method="POST">
                        @csrf
                        @method('PATCH')

                        <input type="password" name="password_confirm" required
                            class="w-full border border-gray-200 p-2 text-xs mb-4 focus:outline-none focus:border-brand-green bg-gray-50"
                            placeholder="Tu contraseña">

                        <div class="flex justify-end gap-3">
                            <button type="button" @click="openMoodle = false"
                                class="text-[9px] font-sans cursor-pointer uppercase hover:text-red-600 transition-colors">
                                Cancelar
                            </button>

                            <button type="submit"
                                class="bg-brand-green text-white px-4 py-2 rounded-sm text-[9px] font-sans uppercase cursor-pointer hover:bg-green-800 transition-colors">
                                Habilitar
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @else
        <span class="px-2 py-0.5 rounded-full text-[9px] font-black uppercase bg-yellow-100 text-yellow-700">
            Pendiente
        </span>
    @endif
</td>
<td class="py-3 px-4 font-sans whitespace-nowrap">
    {{ $e->moodle_usuario ?? '-' }}
</td>

<td class="py-3 px-4 font-sans whitespace-nowrap">
    @if(!$e->moodle_password)
        -
    @elseif($usuario->hasRole('super_admin'))
        {{ $e->moodle_password }}
    @else
        ••••••••
    @endif
</td>

                                    <td class="px-4 text-right sticky right-0 bg-white min-w-[150px]">
                                        <div class="flex justify-center items-center gap-2">

                                            <a href="{{ route('people.show', $e->id_estudiante) }}"
                                                class="hover:text-brand-green transition" title="Ver Información"
                                                alt="Ver información">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none"
                                                    viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.477 0 8.268 2.943 9.542 7-1.274 4.057-5.065 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                </svg>
                                            </a>

                                            <a href="{{ route('estudiantes.edit', $e->id_estudiante) }}"
                                                class="hover:text-brand-green transition">
                                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z">
                                                    </path>
                                                </svg>
                                            </a>

                                            @if($e->estado != 'inscrito')
                                                <a href="{{ route('students.change', $e->id_estudiante) }}?id_curso={{ $curso->id_curso }}"
                                                    class="group relative flex items-center justify-center"
                                                    title="Cambiar Estado">
                                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none"
                                                        viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                        <path stroke-linecap="round" stroke-linejoin="round"
                                                            d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0l3.181 3.183a8.25 8.25 0 0013.803-3.7M4.031 9.865a8.25 8.25 0 0113.803-3.7l3.181 3.182m0-4.991v4.99" />
                                                    </svg>

                                                    <span
                                                        class="absolute -top-8 scale-0 transition-all rounded bg-gray-800 px-2 py-1 text-[10px] text-white group-hover:scale-100 whitespace-nowrap z-30 shadow-lg">
                                                        Cambiar de Estado
                                                    </span>
                                                </a>
                                            @endif

                                            <a href="{{ route('students.facturacion', $e->id_estudiante) }}?id_curso={{ $curso->id_curso }}"
                                                class="group relative flex items-center justify-center" title="Facturación">
                                                <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" fill="none"
                                                    viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        d="M9 14.25l6-6m4.5-3.493V21.75l-3.75-1.5-3.75 1.5-3.75-1.5-3.75 1.5V4.757c0-1.108.806-2.057 1.907-2.185a48.507 48.507 0 0111.186 0c1.1.128 1.907 1.077 1.907 2.185zM9.75 9h.008v.008H9.75V9zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zM14.25 12h.008v.008h-.008V12zm.375 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                                                </svg>

                                                <span
                                                    class="absolute -top-8 scale-0 transition-all rounded bg-gray-800 px-2 py-1 text-[10px] text-white group-hover:scale-100 whitespace-nowrap z-30 shadow-lg">
                                                    Ver Facturación
                                                </span>
                                            </a>
                                            @if($usuario->hasRole('super_admin'))
                                                <div x-data="{ openDelete: false }">
                                                    <button @click="openDelete = true"
                                                        class="group relative flex items-center justify-center pb-1 cursor-pointer">

                                                        <svg xmlns="http://www.w3.org/2000/svg"
                                                            class="w-5 h-5 text-black group-hover:text-red-600 transition-colors"
                                                            fill="none" viewBox="0 0 24 24" stroke="currentColor"
                                                            stroke-width="2">

                                                            <path stroke-linecap="round" stroke-linejoin="round"
                                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                        </svg>

                                                        <span
                                                            class="absolute -top-8 scale-0 transition-all rounded bg-red-600 px-2 py-1 text-[10px] text-white group-hover:scale-100 whitespace-nowrap z-30 shadow-lg font-sans">
                                                            Eliminar Estudiante
                                                        </span>
                                                    </button>

                                                    <div x-show="openDelete"
                                                        class="fixed inset-0 z-[100] flex items-center justify-center bg-black/50 backdrop-blur-sm"
                                                        x-cloak>

                                                        <div class="bg-white p-6 rounded-sm shadow-2xl w-80 text-left border-t-4 border-red-600 font-sans"
                                                            @click.away="openDelete = false">

                                                            <h3 class="text-red-600 uppercase mb-2 font-bold">
                                                                Confirmar Eliminación
                                                            </h3>

                                                            <p class="text-[10px] mb-4 text-gray-600">
                                                                Vas a eliminar a:<br>
                                                                <span class="text-black font-bold uppercase">
                                                                    {{ $e->nombre }} {{ $e->apellido_p }}
                                                                </span>
                                                            </p>

                                                            <form action="{{ route('students.destroy', $e->id_estudiante) }}"
                                                                method="POST">
                                                                @csrf
                                                                @method('DELETE')

                                                                <input type="hidden" name="id_curso"
                                                                    value="{{ $curso->id_curso }}">

                                                                <input type="password" name="password_confirm" required
                                                                    class="w-full border border-gray-200 p-2 text-xs mb-4 focus:outline-none focus:border-red-500 bg-gray-50"
                                                                    placeholder="Tu contraseña de administrador">

                                                                <div class="flex justify-end gap-3">
                                                                    <button type="button" @click="openDelete = false"
                                                                        class="text-[9px] font-sans cursor-pointer uppercase hover:text-red-600 transition-colors">
                                                                        Cancelar
                                                                    </button>

                                                                    <button type="submit"
                                                                        class="bg-red-600 text-white px-4 py-2 rounded-sm text-[9px] font-sans uppercase cursor-pointer hover:bg-red-700 transition-colors">
                                                                        Eliminar
                                                                    </button>

                                                                </div>
                                                            </form>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endif

                                        </div>
                                    </td>


                                </tr>
                            @empty
                                <tr>
                                    <td colspan="13" class="py-12 text-center text-gray-400 italic">
                                        No hay estudiantes registrados en este curso.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>

                    </table>
                </div>

                <x-pagination :paginator="$estudiantes" />
            </div>
        </div>
    </x-layout-dashboard>
</body>

</html>