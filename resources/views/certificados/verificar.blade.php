<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verificar identidad | Posicionate</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-[#F5F7FA] flex items-center justify-center p-4">

    <div class="w-full max-w-lg">

        {{-- TARJETA PRINCIPAL --}}
        <div class="bg-white rounded-2xl shadow-xl overflow-hidden border border-[#E5EAF0]">

            {{-- ENCABEZADO VERDE --}}
            <div class="bg-[#072e2c] px-6 pt-7 pb-8 text-center">

                {{-- LOGO --}}
                <div
                    class="bg-[#bda964] rounded-xl px-4 py-3 mb-6 inline-flex items-center justify-center border border-[#ccb463]/50 shadow-lg">

                    <img src="{{ asset('img/icono_verificar.png') }}" alt="Posicionate - Formación académica"
                        class="w-full max-w-[280px] h-auto object-contain">

                </div>

                <h1 class="text-2xl md:text-3xl font-sans font-bold uppercase text-white tracking-tight">
                    Solicitud de certificado
                </h1>

                <p class="text-sm text-white/80 font-medium leading-relaxed uppercase mt-5">
                    {{ $curso->nombre }}
                </p>

            </div>

            {{-- CONTENIDO --}}
            <div class="p-6 md:p-8">

                {{-- INDICACIÓN --}}
                <div class="bg-[#F5F7FA] border-l-4 border-[#ccb463] rounded-lg p-4 mb-6">

                    <div class="flex items-start gap-3">

                        <div>
                            <p class="text-sm font-bold text-[#072e2c] mb-1">
                                Verificación de identidad
                            </p>

                            <p class="text-sm text-[#64748B] leading-relaxed">
                                Para continuar, ingresa tu número de carnet de identidad.
                                Verificaremos que estés registrado en este curso.
                            </p>
                        </div>

                    </div>

                </div>

                {{-- MENSAJE DE ERROR --}}
                @if(session('error'))
                    <div
                        class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-4 mb-5 text-sm flex items-start gap-2">
                        <i class="fas fa-exclamation-circle mt-0.5"></i>
                        <span>{{ session('error') }}</span>
                    </div>
                @endif

                {{-- ERRORES DE VALIDACIÓN --}}
                @if($errors->any())
                    <div class="bg-red-50 border border-red-200 text-red-700 rounded-lg p-4 mb-5 text-sm">
                        <div class="flex items-center gap-2 font-bold mb-1">
                            <i class="fas fa-exclamation-triangle"></i>
                            Verifica los datos ingresados
                        </div>

                        {{ $errors->first() }}
                    </div>
                @endif

                {{-- FORMULARIO --}}
                <form method="POST" action="{{ route('certificados.validar', $curso->id_curso) }}">

                    @csrf

                    <label for="ci" class="block text-sm font-bold text-[#072e2c] mb-2">
                        Carnet de identidad
                    </label>

                    <div class="relative">

                        <div
                            class="absolute inset-y-0 left-0 flex items-center pl-4 pointer-events-none text-[#64748B]">
                            <i class="fas fa-address-card"></i>
                        </div>

                        <input type="text" name="ci" id="ci" value="{{ old('ci') }}" required maxlength="30"
                            autocomplete="off" placeholder="Ej. 1234567"
                            class="w-full border border-[#E5EAF0] rounded-xl pl-11 pr-4 py-3.5 text-sm text-[#1F2937] bg-white outline-none transition focus:border-[#ccb463] focus:ring-2 focus:ring-[#ccb463]/30">

                    </div>

                    <p class="text-xs text-[#64748B] mt-2">
                        Ingresa el mismo número de carnet utilizado durante tu inscripción.
                    </p>

                    {{-- BOTÓN --}}
                    <button type="submit"
                        class="w-full mt-7 bg-[#072e2c] hover:bg-[#0d4541] text-white font-bold py-3.5 px-5 rounded-xl transition duration-200 shadow-md hover:shadow-lg flex items-center justify-center gap-3 group">

                        <span>Verificar y continuar</span>

                        <i class="fas fa-arrow-right text-[#ccb463] group-hover:translate-x-1 transition-transform"></i>

                    </button>

                </form>

            </div>

        </div>
    </div>

</body>

</html>