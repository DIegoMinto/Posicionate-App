
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Solicitar certificado | Posicionate</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>

<body class="min-h-screen bg-[#F5F7FA] text-gray-800">

@php
    $numeroWhatsApp = preg_replace(
        '/\D+/',
        '',
        (string) ($configuracion->whatsapp_contacto ?? '')
    );

    $mensajeWhatsApp = rawurlencode(
        "Hola, deseo enviar mi comprobante de pago del certificado físico del curso: {$curso->nombre}."
    );
@endphp

<div class="max-w-4xl mx-auto px-4 py-10">

    {{-- ENCABEZADO --}}
    <div class="bg-brand-green rounded-2xl p-8 text-white shadow-lg">
        <p class="text-sm text-brand-gold font-bold uppercase tracking-wider">
            Posicionate | Certificados
        </p>

        <h1 class="text-2xl md:text-3xl font-bold mt-2">
            Solicitud de certificado
        </h1>

        <p class="text-white/80 mt-2">
            {{ $curso->nombre }}
        </p>
    </div>

    {{-- MENSAJES --}}
    @if(session('error'))
        <div class="mt-6 bg-red-100 text-red-700 p-4 rounded-lg">
            {{ session('error') }}
        </div>
    @endif

    @if($errors->any())
        <div class="mt-6 bg-red-100 text-red-700 p-4 rounded-lg">
            <p class="font-semibold mb-2">Revisa los siguientes campos:</p>
            <ul class="list-disc pl-5">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- DATOS DEL ESTUDIANTE --}}
    <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 mt-6">

        <h2 class="text-lg font-bold text-brand-green mb-4">
            Datos del estudiante
        </h2>

        <div class="grid md:grid-cols-2 gap-4">

            <div>
                <label class="form-label-bold-2">
                    Nombre completo
                </label>

                <p class="font-semibold">
                    {{ $estudiante->nombre }}
                    {{ $estudiante->apellido_p }}
                    {{ $estudiante->apellido_m }}
                </p>
            </div>

            <div>
                <label class="form-label-bold-2">
                    Carnet de identidad
                </label>

                <p class="font-semibold">
                    {{ $estudiante->ci }}
                </p>
            </div>

        </div>

        <div class="mt-5 p-3 rounded-lg bg-green-50 text-green-800 text-sm">
            <strong>Inscripción verificada.</strong>
            Puedes continuar con tu solicitud.
        </div>

    </div>

    {{-- FORMULARIO --}}
    <form method="POST"
        action="{{ route('certificados.solicitar', $curso->id_curso) }}"
        enctype="multipart/form-data">

        @csrf

        <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-6 mt-6">

            <h2 class="text-lg font-bold text-brand-green mb-5">
                Selecciona tu certificado
            </h2>

            {{-- TIPOS DE CERTIFICADO --}}
            <div class="grid md:grid-cols-2 gap-4">

                <label class="border-2 border-gray-200 rounded-xl p-5 cursor-pointer hover:border-brand-gold transition">

                    <input type="radio"
                        name="tipo_certificado"
                        value="digital"
                        class="accent-brand-green"
                        {{ old('tipo_certificado', 'digital') === 'digital' ? 'checked' : '' }}
                        onchange="cambiarTipo()">

                    <h3 class="font-bold text-lg text-brand-green mt-3">
                        Certificado digital
                    </h3>

                    <p class="text-2xl font-bold text-brand-green mt-2">
                        GRATIS
                    </p>

                    <p class="text-sm text-gray-500 mt-2">
                        Recibirás tu certificado en tu correo electrónico.
                    </p>

                </label>

                <label class="border-2 border-gray-200 rounded-xl p-5 cursor-pointer hover:border-brand-gold transition">

                    <input type="radio"
                        name="tipo_certificado"
                        value="fisico"
                        class="accent-brand-green"
                        {{ old('tipo_certificado') === 'fisico' ? 'checked' : '' }}
                        onchange="cambiarTipo()">

                    <h3 class="font-bold text-lg text-brand-green mt-3">
                        Certificado físico
                    </h3>

                    <p class="text-2xl font-bold text-brand-green mt-2">
                        {{ number_format((float) ($configuracion->precio_fisico ?? 50), 2) }} Bs
                    </p>

                    <p class="text-sm text-gray-500 mt-2">
                        Recibirás tu certificado impreso.
                    </p>

                </label>

            </div>

            {{-- CERTIFICADO DIGITAL --}}
            <div id="seccionDigital" class="mt-7">

                <h3 class="font-bold text-brand-green mb-3">
                    Correo de recepción
                </h3>

                <label class="form-label-bold-2" for="correo_destino">
                    Correo electrónico
                </label>

                <input type="email"
                    id="correo_destino"
                    name="correo_destino"
                    value="{{ old('correo_destino', $estudiante->correo_electronico) }}"
                    placeholder="ejemplo@correo.com"
                    class="form-input-pill-2">

                <p class="text-xs text-gray-500 mt-2">
                    Verifica que el correo esté escrito correctamente.
                </p>

            </div>

            {{-- CERTIFICADO FÍSICO --}}
            <div id="seccionFisica" class="mt-7 hidden">

                <h3 class="font-bold text-brand-green mb-4">
                    Datos de entrega
                </h3>

                <div class="grid md:grid-cols-2 gap-4">

                    {{-- DESTINATARIO --}}
                    <div class="md:col-span-2">

                        <label for="nombre_destinatario" class="form-label-bold-2">
                            Nombre completo del destinatario
                        </label>

                        <input type="text"
                            id="nombre_destinatario"
                            name="nombre_destinatario"
                            value="{{ old('nombre_destinatario') }}"
                            placeholder="Nombre completo"
                            class="form-input-pill-2">

                    </div>

                    {{-- DEPARTAMENTO --}}
                    <div>

                        <label for="departamento" class="form-label-bold-2">
                            Departamento
                        </label>

                        <select id="departamento"
                            name="departamento"
                            class="form-select-pill-2">

                            <option value="">Seleccionar departamento</option>

                            @foreach([
                                'Chuquisaca',
                                'La Paz',
                                'Cochabamba',
                                'Oruro',
                                'Potosí',
                                'Tarija',
                                'Santa Cruz',
                                'Beni',
                                'Pando'
                            ] as $departamento)

                                <option value="{{ $departamento }}"
                                    {{ old('departamento') === $departamento ? 'selected' : '' }}>
                                    {{ $departamento }}
                                </option>

                            @endforeach

                        </select>

                    </div>

                    {{-- CIUDAD --}}
                    <div>

                        <label for="ciudad" class="form-label-bold-2">
                            Ciudad
                        </label>

                        <input type="text"
                            id="ciudad"
                            name="ciudad"
                            value="{{ old('ciudad') }}"
                            placeholder="Ingresa tu ciudad"
                            class="form-input-pill-2">

                    </div>

                    {{-- TELÉFONO --}}
                    <div class="md:col-span-2">

                        <label for="telefono_contacto" class="form-label-bold-2">
                            Teléfono de contacto
                        </label>

                        <input type="text"
                            id="telefono_contacto"
                            name="telefono_contacto"
                            value="{{ old('telefono_contacto') }}"
                            placeholder="Número de celular"
                            class="form-input-pill-2">

                    </div>

                </div>

                {{-- INFORMACIÓN DE PAGO --}}
                <div class="border-t border-gray-200 mt-7 pt-6">

                    <h3 class="font-bold text-brand-green mb-2">
                        Información de pago
                    </h3>

                    <p class="text-sm text-gray-500 mb-5">
                        Realiza el pago del certificado físico mediante el siguiente código QR.
                    </p>

                    {{-- QR DESDE CLOUDINARY --}}
                    @if($configuracion && $configuracion->qr_pago)

                        <div class="flex flex-col items-center mb-6">

                            <div class="bg-white border border-gray-200 rounded-xl p-4 shadow-sm">

                                <img src="{{ $configuracion->qr_pago }}"
                                    alt="QR de pago"
                                    class="w-56 h-56 object-contain">

                            </div>

                            <p class="text-sm font-semibold text-brand-green mt-3">
                                Escanea el QR para realizar tu pago
                            </p>

                        </div>

                    @else

                        <div class="bg-amber-50 border border-amber-200 rounded-lg p-4 text-sm text-amber-800 mb-5">
                            El código QR de pago todavía no está disponible. Comunícate con el área académica.
                        </div>

                    @endif

                    {{-- INSTRUCCIONES DE PAGO --}}
                    @if($configuracion && $configuracion->instrucciones_pago)

                        <div class="bg-gray-50 border border-gray-200 rounded-lg p-4 mb-5">

                            <p class="text-sm text-gray-700 whitespace-pre-line">
                                {{ $configuracion->instrucciones_pago }}
                            </p>

                        </div>

                    @endif

                    {{-- COMPROBANTE OPCIONAL --}}
                    <div class="mb-5">

                        <label for="comprobante" class="form-label-bold-2">
                            Comprobante de pago (opcional)
                        </label>

                        <input type="file"
                            id="comprobante"
                            name="comprobante"
                            accept=".jpg,.jpeg,.png,.pdf"
                            class="form-input-pill-2">

                        <p class="text-xs text-gray-500 mt-2">
                            Puedes adjuntar tu comprobante aquí o enviarlo directamente por WhatsApp.
                            Formatos permitidos: JPG, PNG o PDF. Máximo 5 MB.
                        </p>

                    </div>

                    {{-- WHATSAPP --}}
                    @if($numeroWhatsApp)

                        <div class="rounded-xl border border-green-200 bg-green-50 p-5">

                            <div class="flex items-center gap-2 mb-2">

                                <svg xmlns="http://www.w3.org/2000/svg"
                                    class="w-6 h-6 text-green-600"
                                    fill="currentColor"
                                    viewBox="0 0 24 24">
                                    <path d="M20.52 3.48A11.86 11.86 0 0012.06 0C5.5 0 .16 5.34.16 11.9c0 2.1.55 4.15 1.6 5.96L.05 24l6.3-1.65a11.9 11.9 0 005.7 1.45h.01c6.56 0 11.9-5.34 11.9-11.9 0-3.18-1.24-6.17-3.44-8.42zM12.06 21.8a9.9 9.9 0 01-5.04-1.38l-.36-.21-3.74.98 1-3.65-.23-.38a9.88 9.88 0 01-1.52-5.26c0-5.46 4.45-9.9 9.9-9.9a9.82 9.82 0 017 2.9 9.82 9.82 0 012.9 7c0 5.46-4.44 9.9-9.9 9.9zm5.43-7.42c-.3-.15-1.77-.87-2.05-.97-.27-.1-.47-.15-.67.15-.2.3-.77.97-.94 1.17-.17.2-.35.22-.65.07-.3-.15-1.26-.46-2.4-1.46-.89-.8-1.49-1.78-1.67-2.08-.17-.3-.02-.46.13-.61.13-.13.3-.35.45-.52.15-.17.2-.3.3-.5.1-.2.05-.37-.03-.52-.08-.15-.67-1.62-.92-2.22-.24-.58-.49-.5-.67-.51h-.57c-.2 0-.52.07-.8.37-.27.3-1.04 1.02-1.04 2.48s1.07 2.87 1.22 3.07c.15.2 2.1 3.2 5.08 4.49.71.31 1.27.5 1.7.64.71.23 1.36.2 1.87.12.57-.09 1.77-.72 2.02-1.42.25-.7.25-1.3.17-1.42-.07-.12-.27-.2-.57-.35z"/>
                                </svg>

                                <h4 class="font-bold text-green-800">
                                    ¿Prefieres enviar tu comprobante por WhatsApp?
                                </h4>

                            </div>

                            <p class="text-sm text-green-800 mb-4">
                                También puedes enviarlo directamente al número de referencia del coordinador.
                            </p>

                            <a href="https://wa.me/{{ $numeroWhatsApp }}?text={{ $mensajeWhatsApp }}"
                                target="_blank"
                                rel="noopener noreferrer"
                                class="inline-flex items-center justify-center gap-2 bg-green-600 hover:bg-green-700 text-white font-semibold px-5 py-3 rounded-lg transition">

                                Enviar comprobante por WhatsApp

                            </a>

                        </div>

                    @else

                        <div class="rounded-lg bg-amber-50 border border-amber-200 p-4 text-sm text-amber-800">
                            El número de WhatsApp de referencia todavía no está configurado.
                        </div>

                    @endif

                    {{-- INSTRUCCIONES DE ENTREGA --}}
                    @if($configuracion && $configuracion->instrucciones_envio)

                        <div class="mt-5 bg-gray-50 border border-gray-200 rounded-lg p-4">

                            <h4 class="font-bold text-brand-green mb-2">
                                Información sobre la entrega
                            </h4>

                            <p class="text-sm text-gray-600 whitespace-pre-line">
                                {{ $configuracion->instrucciones_envio }}
                            </p>

                        </div>

                    @endif

                </div>

            </div>

            {{-- BOTÓN --}}
            <button type="submit"
                class="btn-gold w-full mt-8 py-4">

                Enviar solicitud de certificado

            </button>

        </div>

    </form>

</div>

<script>
    function cambiarTipo() {

        const tipo = document.querySelector(
            'input[name="tipo_certificado"]:checked'
        )?.value;

        document.getElementById('seccionDigital')
            .classList.toggle('hidden', tipo !== 'digital');

        document.getElementById('seccionFisica')
            .classList.toggle('hidden', tipo !== 'fisico');
    }

    document.addEventListener('DOMContentLoaded', cambiarTipo);
</script>

</body>
</html>
