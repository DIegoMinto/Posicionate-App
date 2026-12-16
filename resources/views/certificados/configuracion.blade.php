<x-layout-dashboard :usuario="$usuario">

    <div class="max-w-5xl mx-auto px-4 py-8">

        {{-- ENCABEZADO --}}
        <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 mb-8">
            <div>
                <h1 class="text-2xl font-bold text-[#072e2c]">
                    Configuración de certificados
                </h1>

                <p class="text-sm text-gray-500 mt-1">
                    Curso: <strong>{{ $curso->nombre }}</strong>
                </p>

                <p class="text-sm text-gray-500 mt-1">
                    Administra el precio, QR de pago y número de WhatsApp de este curso.
                </p>
            </div>

            <a href="{{ route('certificados.index', $curso->id_curso) }}" class="btn-gold">
                ← Volver a solicitudes
            </a>
        </div>

        {{-- MENSAJES --}}
        @if(session('success'))
            <div class="mb-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-green-800">
                {{ session('success') }}
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-red-700">
                <p class="font-semibold mb-1">Revisa los siguientes datos:</p>
                <ul class="list-disc pl-5 text-sm">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('certificados.configuracion.actualizar', $curso->id_curso) }}" method="POST"
            enctype="multipart/form-data" class="space-y-6">

            @csrf

            {{-- PRECIO --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <div class="flex items-center gap-3 mb-5">
                    <div>
                        <h2 class="font-bold text-gray-800">Precio del certificado físico</h2>
                        <p class="text-sm text-gray-500">Define el importe que verá el estudiante.</p>
                    </div>
                </div>

                <label for="precio_fisico" class="block text-sm font-medium text-gray-700 mb-2">
                    Precio en bolivianos (Bs)
                </label>

                <input type="number" id="precio_fisico" name="precio_fisico" min="0" step="0.01"
                    value="{{ old('precio_fisico', $configuracion->precio_fisico) }}" required
                    class="w-full md:max-w-sm rounded-lg border-gray-300 focus:border-[#ccb463] focus:ring-[#ccb463]">

                @error('precio_fisico')
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- QR DE PAGO --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <div class="flex items-center gap-3 mb-5">
                    <div>
                        <h2 class="font-bold text-gray-800">QR de pago</h2>
                        <p class="text-sm text-gray-500">Sube la imagen que utilizarán los estudiantes para pagar.</p>
                    </div>
                </div>

                @if($configuracion->qr_pago)
                    <div class="mb-5">
                        <p class="text-sm font-medium text-gray-700 mb-2">QR actualmente registrado</p>
                        <div class="inline-flex rounded-xl border border-gray-200 bg-gray-50 p-3">
                            <img src="{{ $configuracion->qr_pago }}" alt="QR de pago actual"
                                class="w-56 h-56 object-contain">
                        </div>
                    </div>
                @else
                    <div class="mb-5 rounded-lg bg-amber-50 border border-amber-200 p-4 text-sm text-amber-800">
                        Todavía no se ha registrado un QR de pago.
                    </div>
                @endif

                <label for="qr_pago" class="block text-sm font-medium text-gray-700 mb-2">
                    Subir nuevo QR
                </label>

                <input type="file" id="qr_pago" name="qr_pago" accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                    class="btn-gold">

                <p class="text-xs text-gray-500 mt-2">
                    Formatos permitidos: JPG o PNG. Tamaño máximo: 2 MB.
                    Si no seleccionas una imagen, se conservará el QR actual.
                </p>

                @error('qr_pago')
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- WHATSAPP --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <div class="flex items-center gap-3 mb-5">
                    <div>
                        <h2 class="font-bold text-gray-800">WhatsApp de referencia</h2>
                        <p class="text-sm text-gray-500">
                            Número del coordinador que estará recibiendo los comprobantes.
                        </p>
                    </div>
                </div>

                <label for="whatsapp_contacto" class="block text-sm font-medium text-gray-700 mb-2">
                    Número de celular
                </label>

                <input type="text" id="whatsapp_contacto" name="whatsapp_contacto"
                    value="{{ old('whatsapp_contacto', $configuracion->whatsapp_contacto) }}"
                    placeholder="Ej. 59170000000" maxlength="30"
                    class="w-full md:max-w-md rounded-lg border-gray-300 focus:border-[#ccb463] focus:ring-[#ccb463]">

                <p class="text-xs text-gray-500 mt-2">
                    Incluye el código de país. Para Bolivia, utiliza 591 seguido del número de celular.
                </p>

                @error('whatsapp_contacto')
                    <p class="text-sm text-red-600 mt-1">{{ $message }}</p>
                @enderror
            </div>

            {{-- INSTRUCCIONES --}}
            <div class="bg-white rounded-xl border border-gray-200 shadow-sm p-6">
                <h2 class="font-bold text-gray-800 mb-1">Instrucciones para el estudiante</h2>
                <p class="text-sm text-gray-500 mb-5">
                    Estos textos aparecerán en el formulario de solicitud.
                </p>

                <div class="mb-5">
                    <label for="instrucciones_pago" class="block text-sm font-medium text-gray-700 mb-2">
                        Instrucciones de pago
                    </label>

                    <textarea id="instrucciones_pago" name="instrucciones_pago" rows="4" maxlength="2000"
                        class="w-full rounded-lg border-gray-300 focus:border-[#ccb463] focus:ring-[#ccb463]"
                        placeholder="Escanea el QR para realizar el pago del certificado físico...">{{ old('instrucciones_pago', $configuracion->instrucciones_pago) }}</textarea>
                </div>

                <div>
                    <label for="instrucciones_envio" class="block text-sm font-medium text-gray-700 mb-2">
                        Instrucciones de entrega
                    </label>

                    <textarea id="instrucciones_envio" name="instrucciones_envio" rows="4" maxlength="2000"
                        class="w-full rounded-lg border-gray-300 focus:border-[#ccb463] focus:ring-[#ccb463]"
                        placeholder="El equipo académico se comunicará contigo para coordinar la entrega...">{{ old('instrucciones_envio', $configuracion->instrucciones_envio) }}</textarea>
                </div>
            </div>

            {{-- GUARDAR --}}
            <div class="flex justify-end">
                <button type="submit" class="btn-gold">
                    Guardar configuración
                </button>
            </div>

        </form>
    </div>

</x-layout-dashboard>