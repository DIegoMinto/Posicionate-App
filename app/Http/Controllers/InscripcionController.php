<?php

namespace App\Http\Controllers;

use App\Models\Curso;
use App\Models\Personal;
use App\Models\Ciudad;
use App\Models\Profesion;
use App\Models\GradoAcademico;
use App\Models\InstitucionEgreso;
use App\Models\Estudiante;
use App\Models\PlanesPago;
use App\Models\Descuento;
use App\Models\PagoEstudiante;
use Illuminate\Http\Request;
use App\Models\Pais;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\RegistroRetiroAbandono;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\StudentsExport;
use App\Support\StudentExportColumns;
use Cloudinary\Cloudinary;
use Illuminate\Support\Facades\Http;
use setasign\Fpdi\Fpdi;
use App\Models\FacturaPagoEstudiante;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;


class InscripcionController extends Controller
{
    public function showForm($id_curso, $id_personal)
    {
        $curso = Curso::findOrFail($id_curso);
        $asesor = Personal::with('persona')->findOrFail($id_personal);

        $paises = Pais::all();
        $ciudades = Ciudad::all();
        $profesiones = Profesion::all();
        $grados = GradoAcademico::all();
        $instituciones = InstitucionEgreso::all();

        $tipoFormulario = $curso->tipo_formulario ?? 'adulto';

        return view('public.inscripcion', compact(
            'curso',
            'asesor',
            'paises',
            'ciudades',
            'profesiones',
            'grados',
            'instituciones',
            'tipoFormulario'
        ));
    }


    public function store(Request $request)
    {
        // Identificar el curso para determinar qué formulario utilizar.
        $curso = Curso::findOrFail($request->input('id_curso'));

        // Reglas comunes para ambos formularios.
        $reglas = [
            'ci' => 'required|string|max:20|unique:estudiante,ci',
            'nombre' => 'required|string|max:100',
            'apellido_p' => 'required|string|max:100',
            'apellido_m' => 'nullable|string|max:100',
            'fecha_nacimiento' => 'required|date',
            'extension_ci' => 'required|string|max:10',
            'ciudad_residencia' => 'required|string|max:150',
            'id_curso' => 'required|integer',
            'id_personal' => 'required|integer',
        ];

        if ($curso->tipo_formulario === 'infantil') {

            // Campos específicos del formulario infantil.
            $reglas = array_merge($reglas, [
                'nombre_responsable' => 'required|string|max:150',
                'parentesco_responsable' => 'required|in:padre,madre,tutor',
                'telefono_responsable' => 'required|string|max:30',
                'correo_responsable' => 'required|email|max:150',
            ]);

        } else {

            // Mantener las reglas actuales del formulario para adultos.
            $reglas = array_merge($reglas, [
                'domicilio' => 'nullable|string|max:255',
                'estado_civil' => 'required|in:soltero,casado,divorciado,viudo,union_libre',
                'genero' => 'nullable|in:M,F',

                'id_profesion' => 'required|integer',
                'id_grado_academico' => 'required|integer',
                'id_institucion_egreso' => 'required|integer',

                'telefono_movil' => 'nullable|string|max:30',
                'correo_electronico' => 'required|email|unique:estudiante,correo_electronico',
            ]);
        }

        $validated = $request->validate($reglas, [
            'required' => 'El campo :attribute es obligatorio.',
            'string' => 'El campo :attribute debe contener texto válido.',
            'integer' => 'Selecciona una opción válida para :attribute.',
            'date' => 'Ingresa una fecha de nacimiento válida.',
            'email' => 'Ingresa una dirección de correo electrónico válida.',
            'max.string' => 'El campo :attribute no debe superar los :max caracteres.',
            'in' => 'La opción seleccionada para :attribute no es válida.',
            'ci.unique' => 'Este carnet de identidad ya está registrado. Verifica el número ingresado.',
            'correo_electronico.unique' => 'Este correo electrónico ya está registrado. Intenta con otro correo.',
        ], [
            'ci' => 'el carnet de identidad',
            'nombre' => 'el nombre',
            'apellido_p' => 'el primer apellido',
            'apellido_m' => 'el segundo apellido',
            'fecha_nacimiento' => 'la fecha de nacimiento',
            'extension_ci' => 'la extensión del carnet',
            'ciudad_residencia' => 'la ciudad de residencia',
            'estado_civil' => 'el estado civil',
            'genero' => 'el género',
            'id_profesion' => 'la profesión',
            'id_grado_academico' => 'el grado académico',
            'id_institucion_egreso' => 'la institución de egreso',
            'telefono_movil' => 'el teléfono móvil',
            'correo_electronico' => 'el correo electrónico',
            'nombre_responsable' => 'el nombre del responsable',
            'parentesco_responsable' => 'el parentesco del responsable',
            'telefono_responsable' => 'el teléfono del responsable',
            'correo_responsable' => 'el correo del responsable',
        ]);

        $esInfantil = $curso->tipo_formulario === 'infantil';

        $estudiante = DB::transaction(function () use ($validated, $esInfantil) {

            // Preparar los datos personales del estudiante.
            $datosEstudiante = [
                'ci' => $validated['ci'],
                'extension_ci' => $validated['extension_ci'],
                'nombre' => $validated['nombre'],
                'apellido_p' => $validated['apellido_p'],
                'apellido_m' => $validated['apellido_m'] ?? null,
                'fecha_nacimiento' => $validated['fecha_nacimiento'],
                'ciudad_residencia' => $validated['ciudad_residencia'],
            ];

            if ($esInfantil) {

                // No se solicita género ni datos académicos al niño.
                $datosEstudiante = array_merge($datosEstudiante, [
                    'correo_electronico' => null,
                    'genero' => null,
                    'estado_civil' => null,
                    'id_profesion' => null,
                    'id_grado_academico' => null,
                    'id_institucion_egreso' => null,
                    'domicilio' => null,
                    'telefono_movil' => null,
                ]);

            } else {

                // Datos adicionales del formulario para adultos.
                $datosEstudiante = array_merge($datosEstudiante, [
                    'domicilio' => $validated['domicilio'] ?? null,
                    'estado_civil' => $validated['estado_civil'],
                    'genero' => $validated['genero'] ?? null,
                    'id_profesion' => $validated['id_profesion'],
                    'id_grado_academico' => $validated['id_grado_academico'],
                    'id_institucion_egreso' => $validated['id_institucion_egreso'],
                    'telefono_movil' => $validated['telefono_movil'] ?? null,
                    'correo_electronico' => $validated['correo_electronico'],
                ]);
            }

            $estudiante = Estudiante::create($datosEstudiante);

            // Registrar la inscripción y los datos del responsable si corresponde.
            $datosInscripcion = [
                'id_curso' => $validated['id_curso'],
                'id_estudiante' => $estudiante->id_estudiante,
                'id_personal' => $validated['id_personal'],
                'estado' => 'pre_inscrito',
                'estadia' => 'pendiente',
                'created_at' => now(),
                'updated_at' => now(),
            ];

            if ($esInfantil) {
                $datosInscripcion = array_merge($datosInscripcion, [
                    'nombre_responsable' => $validated['nombre_responsable'],
                    'parentesco_responsable' => $validated['parentesco_responsable'],
                    'telefono_responsable' => $validated['telefono_responsable'],
                    'correo_responsable' => $validated['correo_responsable'],
                ]);
            }

            DB::table('curso_estudiante')->insert($datosInscripcion);

            return $estudiante;
        });

        $this->enviarASheets($estudiante, $validated);

        return redirect()->route('inscripcion.public', [
            'id_curso' => $validated['id_curso'],
            'id_personal' => $validated['id_personal']
        ])->with('success', '¡Registro exitoso!');
    }

    private function enviarASheets(Estudiante $estudiante, array $validated)
    {
        try {
            $curso = \App\Models\Curso::find($validated['id_curso']);

            $asesor = \App\Models\Personal::with('persona')
                ->find($validated['id_personal']);

            $asesorPersona = $asesor->persona ?? null;

            // Obtener los datos de la inscripción.
            $inscripcion = DB::table('curso_estudiante')
                ->where('id_curso', $validated['id_curso'])
                ->where('id_estudiante', $estudiante->id_estudiante)
                ->first();

            $esInfantil = $curso && $curso->tipo_formulario === 'infantil';

            \Illuminate\Support\Facades\Http::timeout(5)->post(
                config('services.google_sheets.webhook_url'),
                [
                    'tipo_formulario' => $esInfantil ? 'infantil' : 'adulto',

                    // Datos del estudiante.
                    'ci' => $estudiante->ci,
                    'nombre' => $estudiante->nombre,
                    'apellido_p' => $estudiante->apellido_p,
                    'apellido_m' => $estudiante->apellido_m ?? '',

                    'correo_electronico' => $estudiante->correo_electronico ?? '',
                    'telefono_movil' => $estudiante->telefono_movil ?? '',

                    // Datos del responsable (solo inscripción infantil).
                    'nombre_responsable' => $inscripcion->nombre_responsable ?? '',
                    'parentesco_responsable' => $inscripcion->parentesco_responsable ?? '',
                    'telefono_responsable' => $inscripcion->telefono_responsable ?? '',
                    'correo_responsable' => $inscripcion->correo_responsable ?? '',

                    // Datos generales.
                    'curso' => $curso->nombre ?? '',
                    'estadia' => $validated['estadia'] ?? 'activo',

                    'asesor' => $asesorPersona
                        ? trim("{$asesorPersona->nombre} {$asesorPersona->apellido_p}")
                        : '',
                ]
            );

        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning(
                'No se pudo enviar inscripción a Google Sheets: ' . $e->getMessage()
            );
        }
    }


    public function cambiarFechaPago(Request $request, $id)
    {
        $usuario = auth()->user();

        $autorizado = $usuario->hasAnyCargo(['contador', 'asistente_contable'])
            || $usuario->hasRole('super_admin');

        if (!$autorizado) {
            abort(403, 'Solo el área contable puede modificar la fecha de pago.');
        }

        $request->validate([
            'fecha_pagada' => 'required|date|before_or_equal:today',
            'password_contabilidad' => 'required|string',
        ]);

        if (!$this->verificarPasswordContabilidad($request->password_contabilidad)) {
            return back()->with('error', 'La contraseña de validación para el área de Contabilidad es incorrecta.');
        }

        $pago = PagoEstudiante::findOrFail($id);

        if ($pago->monto_pagado <= 0) {
            return back()->with('error', 'Este concepto aún no tiene un pago registrado.');
        }

        DB::transaction(function () use ($pago, $request) {
            $pago->fecha_pagada = $request->fecha_pagada;
            $pago->save();

            // Si es el PAGO INICIAL (raíz) de un plan CONTADO, se reprograman las cuotas
            if ($pago->detalle === 'PAGO INICIAL' && is_null($pago->id_pago_original)) {
                $this->recalcularFechasContado($pago);
            }
        });

        return back()->with('success', 'Fecha de pago actualizada correctamente.');
    }

    private function verificarPasswordContabilidad(string $password): bool
    {
        $config = \App\Models\ContrasenaArea::whereHas('area', function ($q) {
            $q->where('nombre', 'ILIKE', '%contabilidad%');
        })
            ->latest()
            ->first();

        if (!$config) {
            return false;
        }

        try {
            $decodificada = \Illuminate\Support\Facades\Crypt::decryptString($config->contrasena_encriptada);
            return $password === $decodificada;
        } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
            return \Hash::check($password, $config->contrasena_encriptada);
        }
    }


    public function cambiarAsesor(Request $request, $id_estudiante)
    {
        abort_unless(
            auth()->user()?->hasRole('super_admin'),
            403,
            'Solo un super administrador puede cambiar el asesor.'
        );

        $validated = $request->validate([
            'id_curso' => 'required|integer|exists:curso,id_curso',
            'id_personal' => 'required|integer|exists:personal,id_personal',
        ], [
            'id_curso.required' => 'No se especificó el curso.',
            'id_curso.exists' => 'El curso seleccionado no existe.',
            'id_personal.required' => 'Debes seleccionar un asesor.',
            'id_personal.exists' => 'El asesor seleccionado no existe.',
        ]);

        $inscripcion = \App\Models\CursoEstudiante::where(
            'id_estudiante',
            $id_estudiante
        )
            ->where('id_curso', $validated['id_curso'])
            ->firstOrFail();

        $inscripcion->id_personal = $validated['id_personal'];
        $inscripcion->save();

        return back()->with(
            'success',
            'El asesor del estudiante se cambió correctamente.'
        );
    }

    private function recalcularFechasContado(PagoEstudiante $raiz): void
    {
        $inscripcion = \App\Models\CursoEstudiante::findOrFail($raiz->id_curso_estudiante);
        $plan = \App\Models\PlanesPago::find($inscripcion->id_planes_pago);

        if (!$plan || $plan->tipo_plan !== 'CONTADO' || !$raiz->fecha_pagada) {
            return;
        }

        $fechaBase = Carbon::parse($raiz->fecha_pagada);

        $pendientes = PagoEstudiante::where('id_curso_estudiante', $raiz->id_curso_estudiante)
            ->whereNull('id_pago_original')
            ->whereNotIn('detalle', ['TITULACION', 'PAGO DE MATRÍCULA', 'PAGO INICIAL'])
            ->where('estado', '!=', 'pagado')
            ->orderBy('id_pagos_estudiante')
            ->get();

        $ultimaFechaRegular = $fechaBase;
        $indice = 2;

        foreach ($pendientes as $cuota) {
            $fechaProgramada = $fechaBase->copy()->addDays(($indice - 1) * 30);
            $cuota->fecha_programada = $fechaProgramada->format('Y-m-d');
            $cuota->save();
            $ultimaFechaRegular = $fechaProgramada;
            $indice++;
        }

        $titulacion = PagoEstudiante::where('id_curso_estudiante', $raiz->id_curso_estudiante)
            ->whereNull('id_pago_original')
            ->where('detalle', 'TITULACION')
            ->where('estado', '!=', 'pagado')
            ->first();

        if ($titulacion) {
            $titulacion->fecha_programada = $ultimaFechaRegular->copy()->addDays(15)->format('Y-m-d');
            $titulacion->save();
        }
    }

    public function list(Request $request, $id)
    {
        $curso = Curso::findOrFail($id);
        $usuario = auth()->user();

        $estudiantes = $this->buildStudentsQuery($request, $usuario, $id)
            ->paginate(10)
            ->withQueryString();

        $personales = Personal::with('persona')->get();

        return view('cursos.estudiantes', compact(
            'curso',
            'estudiantes',
            'usuario',
            'personales'
        ));
    }

    public function updateEstadia(Request $request, $id_estudiante)
    {
        $request->validate([
            'id_curso' => 'required|exists:curso,id_curso',
            'estadia' => 'required|in:activo,abandono,retirado',
        ]);

        $inscripcion = DB::table('curso_estudiante')
            ->where('id_estudiante', $id_estudiante)
            ->where('id_curso', $request->id_curso)
            ->first();

        if (!$inscripcion) {
            return back()->with('error', 'Inscripción no encontrada.');
        }

        if ($inscripcion->estado === 'pre_inscrito') {
            return back()->with('error', 'La estadía de un estudiante pre inscrito no se puede modificar manualmente.');
        }

        DB::transaction(function () use ($inscripcion, $request) {

            DB::table('curso_estudiante')
                ->where('id', $inscripcion->id)
                ->update([
                    'estadia' => $request->estadia
                ]);

            if (in_array($request->estadia, ['retirado', 'abandono'])) {

                PagoEstudiante::where('id_curso_estudiante', $inscripcion->id)
                    ->where('estado', '!=', 'pagado')
                    ->update([
                        'monto_pagar' => 0
                    ]);
            }
        });

        return back()->with('success', 'Estadía actualizada y saldo pendiente liquidado correctamente.');
    }

    public function exportPdf(Request $request, $id)
    {

        $curso = Curso::findOrFail($id);
        $usuario = auth()->user();
        $estudiantes = $this->buildStudentsQuery(
            $request,
            $usuario,
            $id,
            true
        )->get();

        $columnasDisponibles = array_keys(StudentExportColumns::labels());

        $columnas = $request->filled('columns')
            ? array_values(array_intersect($columnasDisponibles, $request->columns))
            : $columnasDisponibles;

        $pdf = Pdf::loadView('exports.students_pdf', compact('estudiantes', 'curso', 'columnas'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('estudiantes_curso_' . $id . '_' . now()->format('Ymd_His') . '.pdf');
    }

    public function exportExcel(Request $request, $id)
    {
        $usuario = auth()->user();

        return Excel::download(
            new StudentsExport($request, $usuario, $id),
            'estudiantes_curso_' . $id . '_' . now()->format('Ymd_His') . '.xlsx'
        );
    }

    private function buildStudentsQuery(Request $request, $usuario, $idCurso = null, $esExportacion = false)
    {
        $query = DB::table('curso_estudiante')
            ->join('estudiante', 'curso_estudiante.id_estudiante', '=', 'estudiante.id_estudiante')
            ->join('curso', 'curso_estudiante.id_curso', '=', 'curso.id_curso')
            ->leftJoin('personal', 'curso_estudiante.id_personal', '=', 'personal.id_personal')
            ->leftJoin('persona', 'personal.id_persona', '=', 'persona.id_persona')
            ->select(
                'estudiante.*',
                'curso.nombre as curso_nombre',
                'curso_estudiante.id_personal',
                'curso_estudiante.estado',
                'curso_estudiante.estadia',
                'curso_estudiante.id_curso',
                'curso_estudiante.created_at as fecha_inscripcion',
                'persona.nombre as asesor_nombre',
                'persona.apellido_p as asesor_apellido'
            )
            ->selectSub(
                DB::table('pagos_estudiante')
                    ->select('monto_pagado')
                    ->whereColumn('pagos_estudiante.id_curso_estudiante', 'curso_estudiante.id')
                    ->orderBy('id_pagos_estudiante')
                    ->limit(1),
                'cuota_inicial'
            );

        if ($idCurso) {
            $query->where('curso_estudiante.id_curso', $idCurso);
        }

        $puedeVerTodos = $usuario->hasAnyRole(['admin', 'super_admin'])
            || $usuario->hasAnyCargo([
                'coordinador_marketing',
                'contador',
                'asistente_contable',
                'supervisor_academico',
                'coordinador_academico'
            ]);

        if (!$puedeVerTodos) {
            $query->where('curso_estudiante.id_personal', $usuario->id_personal);
        }

        if ($request->filled('id_personal')) {
            $query->where('curso_estudiante.id_personal', $request->id_personal);
        }

        if ($request->filled('estado')) {
            $query->where('curso_estudiante.estado', $request->estado);
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->whereRaw("unaccent(estudiante.nombre) ILIKE unaccent(?)", ["%$search%"])
                    ->orWhereRaw("unaccent(estudiante.apellido_p) ILIKE unaccent(?)", ["%$search%"])
                    ->orWhereRaw("unaccent(estudiante.apellido_m) ILIKE unaccent(?)", ["%$search%"])
                    ->orWhereRaw("unaccent(estudiante.ci) ILIKE unaccent(?)", ["%$search%"]);
            });
        }

        if ($request->filled('fecha_inicio')) {
            $query->whereDate('curso_estudiante.created_at', '>=', $request->fecha_inicio);
        }

        if ($request->filled('fecha_fin')) {
            $query->whereDate('curso_estudiante.created_at', '<=', $request->fecha_fin);
        }

        if ($request->filled('estadia')) {
            $query->where('curso_estudiante.estadia', $request->estadia);
        }

        if ($request->filled('moodle_habilitado')) {
            if ($request->moodle_habilitado === 'na') {
                $query->whereNull('estudiante.moodle_usuario');
            } else {
                $query->whereNotNull('estudiante.moodle_usuario')
                    ->where('estudiante.moodle_habilitado', $request->moodle_habilitado);
            }
        }


        $columnasOrdenables = [
            'nombre' => 'estudiante.nombre',
            'apellido_p' => 'estudiante.apellido_p',
            'apellido_m' => 'estudiante.apellido_m',
        ];

        if ($esExportacion) {

            $ordenarPor = $request->input('exportar_por', 'fecha');
            $direccion = $request->input('exportar_direccion', 'desc');

        } else {

            $ordenarPor = $request->input('ordenar_por', 'fecha');
            $direccion = $request->input('direccion', 'desc');
        }

        $direccion = in_array($direccion, ['asc', 'desc'], true)
            ? $direccion
            : 'desc';

        if (isset($columnasOrdenables[$ordenarPor])) {

            $columna = $columnasOrdenables[$ordenarPor];

            $query->orderByRaw(
                "LOWER(unaccent(COALESCE({$columna}, ''))) {$direccion}"
            );

            $query->orderBy('estudiante.apellido_p', 'asc')
                ->orderBy('estudiante.apellido_m', 'asc')
                ->orderBy('estudiante.nombre', 'asc');

        } else {

            $query->orderBy('curso_estudiante.created_at', 'desc');
        }


        return $query;
    }

    public function change(Request $request, $id)
    {
        $usuario = auth()->user();
        $estudiante = Estudiante::findOrFail($id);

        $id_curso = $request->query('id_curso');

        if (!$id_curso) {
            return redirect()->back()->with('error', 'No se especificó un curso válido.');
        }

        $curso = Curso::findOrFail($id_curso);

        $planes = PlanesPago::where('id_curso', $id_curso)->get();
        $descuentos = Descuento::all();

        return view('students.change', compact('estudiante', 'usuario', 'curso', 'planes', 'descuentos'));
    }

    public function store_change(Request $request, $id_estudiante)
    {
        $request->validate([
            'id_curso' => 'required|exists:curso,id_curso',
            'id_plan' => 'required|integer|min:1|exists:planes_pago,id_planes_pago',
            'id_descuento' => 'nullable|integer',
            'cuotas' => 'required|array',
            'cuotas.*.monto_pagado' => 'nullable|numeric|min:0',
            'cuotas.*.fecha_pagada' => 'nullable|date',
        ], [
            'id_plan.required' => 'Debes seleccionar un plan de pagos.',
            'id_plan.min' => 'Debes seleccionar un plan de pagos válido.',
            'id_plan.exists' => 'El plan de pagos seleccionado no existe.',
            'cuotas.required' => 'Debes registrar al menos un pago.',
            'cuotas.*.monto_pagado.numeric' => 'El monto pagado debe ser un número válido.',
            'cuotas.*.monto_pagado.min' => 'El monto pagado no puede ser negativo.',
        ]);

        $montoTotalPagado = collect($request->input('cuotas', []))
            ->sum(fn($cuota) => (float) ($cuota['monto_pagado'] ?? 0));

        if ($montoTotalPagado <= 0) {
            return back()
                ->withInput()
                ->with('error', 'Debes ingresar un monto pagado mayor a cero en al menos una cuota.');
        }
        try {
            return \DB::transaction(function () use ($request, $id_estudiante) {

                $plan = PlanesPago::with([
                    'detalles' => function ($q) {
                        $q->orderBy('nro_cuota');
                    }
                ])->findOrFail($request->id_plan);
                $id_descuento = ($request->id_descuento == 0) ? null : $request->id_descuento;

                $inscripcion = \App\Models\CursoEstudiante::where('id_curso', $request->id_curso)
                    ->where('id_estudiante', $id_estudiante)
                    ->firstOrFail();

                \App\Models\PagoEstudiante::where('id_curso_estudiante', $inscripcion->id)->delete();

                $inscripcion->update([
                    'id_planes_pago' => $request->id_plan,
                    'id_descuento' => $id_descuento,
                    'estado' => 'inscrito',
                    'estadia' => 'activo',
                ]);

                $estudianteMoodle = \App\Models\Estudiante::findOrFail($id_estudiante);
                if (!$estudianteMoodle->moodle_usuario) {
                    $estudianteMoodle->moodle_usuario = $this->generarUsuarioMoodle(
                        $estudianteMoodle->nombre,
                        $estudianteMoodle->apellido_p,
                        $estudianteMoodle->apellido_m
                    );
                    $estudianteMoodle->moodle_password = $this->generarPasswordMoodle(
                        $estudianteMoodle->ci,
                        $estudianteMoodle->extension_ci
                    );
                    $estudianteMoodle->moodle_habilitado = 'pendiente';
                    $estudianteMoodle->save();
                }

                $curso = Curso::findOrFail($request->id_curso);
                $fechaInscripcion = $curso->fecha_inicio
                    ? Carbon::parse($curso->fecha_inicio)
                    : Carbon::parse($inscripcion->created_at);

                $fechaBaseContado = $fechaInscripcion;
                foreach ($plan->detalles as $d) {
                    if (in_array($d->detalle, ['PAGO INICIAL', 'PAGO DE MATRÍCULA'])) {
                        $nroIni = $d->nro_cuota;
                        if (isset($request->cuotas[$nroIni]['fecha_pagada']) && $request->cuotas[$nroIni]['fecha_pagada'] !== '') {
                            $fechaBaseContado = Carbon::parse($request->cuotas[$nroIni]['fecha_pagada']);
                        }
                    }
                }

                $ultimaFechaProgramada = null;
                $posicionCuotaRegular = 0;

                foreach ($plan->detalles as $detallePlan) {

                    $nro = $detallePlan->nro_cuota;

                    $montoPlan = (float) $detallePlan->monto_cuota;

                    if ($id_descuento) {
                        $descuento = Descuento::find($id_descuento);
                        $montoPlan -= ($montoPlan * ($descuento->porcentaje / 100));
                    }

                    $montoPagado = isset($request->cuotas[$nro]['monto_pagado'])
                        ? (float) $request->cuotas[$nro]['monto_pagado']
                        : 0;

                    $fechaPagada = isset($request->cuotas[$nro]['fecha_pagada']) && $request->cuotas[$nro]['fecha_pagada'] !== ''
                        ? $request->cuotas[$nro]['fecha_pagada']
                        : null;

                    $estado = $montoPagado > 0 ? 'revision' : 'pendiente';

                    if (in_array($detallePlan->detalle, ['PAGO INICIAL', 'PAGO DE MATRÍCULA'])) {
                        $fechaProgramada = null;
                    } elseif ($detallePlan->detalle === 'TITULACION') {
                        $fechaProgramada = $ultimaFechaProgramada
                            ? $ultimaFechaProgramada->copy()->addDays(15)
                            : $fechaInscripcion->copy()->addDays(15);
                        $ultimaFechaProgramada = $fechaProgramada->copy();
                    } else {
                        $posicionCuotaRegular++;

                        if ($plan->tipo_plan === 'CONTADO') {
                            $fechaProgramada = $fechaBaseContado->copy()->addDays($posicionCuotaRegular * 30);
                        } else {
                            $fechaProgramada = $fechaInscripcion->copy()
                                ->startOfMonth()
                                ->addMonths($posicionCuotaRegular)
                                ->day(15);
                        }
                        $ultimaFechaProgramada = $fechaProgramada->copy();
                    }

                    \App\Models\PagoEstudiante::create([
                        'id_curso_estudiante' => $inscripcion->id,
                        'detalle' => $detallePlan->detalle,
                        'monto_pagar' => $montoPlan,
                        'monto_pagado' => $montoPagado,
                        'fecha_programada' => $fechaProgramada ? $fechaProgramada->format('Y-m-d') : null,
                        'fecha_pagada' => $fechaPagada,
                        'estado' => $estado,
                    ]);
                }

                return redirect()->route('curso.estudiantes', $request->id_curso)
                    ->with('success', '¡Inscripción y plan de pagos generados con éxito!');
            });

        } catch (\Exception $e) {
            dd($e);
        }
    }

    public function facturacion(Request $request, $id_estudiante)
    {
        $usuario = auth()->user();
        $id_curso = $request->query('id_curso');

        $estudiante = \App\Models\Estudiante::findOrFail($id_estudiante);
        $curso = \App\Models\Curso::findOrFail($id_curso);

        $inscripcion = \App\Models\CursoEstudiante::where('id_estudiante', $id_estudiante)
            ->where('id_curso', $id_curso)
            ->firstOrFail();

        $pagos = PagoEstudiante::with('facturas')
            ->where('id_curso_estudiante', $inscripcion->id)
            ->orderBy('id_pagos_estudiante')
            ->get();

        $grupos = $pagos->whereNull('id_pago_original')->map(function ($raiz) use ($pagos) {
            $divisiones = $pagos->where('id_pago_original', $raiz->id_pagos_estudiante)->values();

            return (object) [
                'raiz' => $raiz,
                'movimientos' => collect([$raiz])->merge($divisiones),
                'monto_pagar' => $raiz->monto_pagar,
                'monto_pagado' => $raiz->monto_pagado + $divisiones->sum('monto_pagado'),
            ];
        })->values();

        $documentoRetiroAbandono = \App\Models\RegistroRetiroAbandono::where(
            'id_curso_estudiante',
            $inscripcion->id
        )
            ->latest('id')
            ->first();

        return view('students.facturacion', compact(
            'usuario',
            'estudiante',
            'curso',
            'pagos',
            'inscripcion',
            'grupos',
            'documentoRetiroAbandono'
        ));
    }

    public function destroy(Request $request, $id_estudiante)
    {
        if (!\Hash::check($request->password_confirm, auth()->user()->password)) {
            return back()->with('error', 'Contraseña incorrecta');
        }

        DB::transaction(function () use ($id_estudiante, $request) {
            $inscripcion = \App\Models\CursoEstudiante::where('id_estudiante', $id_estudiante)
                ->where('id_curso', $request->id_curso)
                ->first();

            if ($inscripcion) {
                \App\Models\PagoEstudiante::where('id_curso_estudiante', $inscripcion->id)->delete();
                $inscripcion->delete();
            }
        });

        return redirect()->back()->with('success', 'Estudiante eliminado del curso correctamente');
    }


    public function editPago($id)
    {
        $usuario = auth()->user();

        $pago = \App\Models\PagoEstudiante::findOrFail($id);
        $raiz = $pago->id_pago_original
            ? \App\Models\PagoEstudiante::findOrFail($pago->id_pago_original)
            : $pago;

        $totalPagadoGrupo = $raiz->monto_pagado + $raiz->divisiones()->sum('monto_pagado');
        $saldoDisponible = $raiz->monto_pagar - $totalPagadoGrupo;

        $inscripcion = \App\Models\CursoEstudiante::findOrFail($raiz->id_curso_estudiante);
        if (in_array($inscripcion->estadia, ['retirado', 'abandono'])) {
            return redirect()->route('students.facturacion', [
                'id' => $inscripcion->id_estudiante,
                'id_curso' => $inscripcion->id_curso,
            ])->with('error', 'Este estudiante tiene su plan de pagos liquidado por retiro o abandono.');
        }
        $estudiante = \App\Models\Estudiante::findOrFail($inscripcion->id_estudiante);
        $curso = \App\Models\Curso::findOrFail($inscripcion->id_curso);

        return view('students.edit_pago', compact(
            'usuario',
            'pago',
            'raiz',
            'totalPagadoGrupo',
            'saldoDisponible',
            'estudiante',
            'curso'
        ));
    }

    public function updatePago(Request $request, $id)
    {
        $request->validate([
            'monto_registrar' => 'required|numeric|min:0.01',
            'fecha_pagada' => 'nullable|date',
        ]);

        $pago = \App\Models\PagoEstudiante::findOrFail($id);

        $raiz = $pago->id_pago_original
            ? \App\Models\PagoEstudiante::findOrFail($pago->id_pago_original)
            : $pago;
        $inscripcion = \App\Models\CursoEstudiante::findOrFail(
            $raiz->id_curso_estudiante
        );

        if (in_array($inscripcion->estadia, ['retirado', 'abandono'])) {
            return redirect()->route('students.facturacion', [
                'id' => $inscripcion->id_estudiante,
                'id_curso' => $inscripcion->id_curso,
            ])->with('error', 'No se pueden registrar pagos porque el plan está liquidado por retiro o abandono.');
        }
        $totalPagadoGrupo = $raiz->monto_pagado + $raiz->divisiones()->sum('monto_pagado');
        $saldoDisponible = $raiz->monto_pagar - $totalPagadoGrupo;

        if ($request->monto_registrar > $saldoDisponible) {
            return back()->withErrors([
                'monto_registrar' => 'El monto excede el saldo pendiente de este concepto (' . number_format($saldoDisponible, 2) . ' Bs).'
            ]);
        }

        $fecha = $request->filled('fecha_pagada') ? $request->fecha_pagada : now()->format('Y-m-d');

        if ($totalPagadoGrupo == 0) {
            $raiz->monto_pagado = $request->monto_registrar;
            $raiz->fecha_pagada = $fecha;
            $raiz->estado = 'revision';
            $raiz->save();
        } else {

            \App\Models\PagoEstudiante::create([
                'id_curso_estudiante' => $raiz->id_curso_estudiante,
                'id_pago_original' => $raiz->id_pagos_estudiante,
                'detalle' => $raiz->detalle,
                'monto_pagar' => 0,
                'monto_pagado' => $request->monto_registrar,
                'fecha_programada' => null,
                'fecha_pagada' => $fecha,
                'estado' => 'revision',
            ]);
        }

        $inscripcion = \App\Models\CursoEstudiante::findOrFail($raiz->id_curso_estudiante);

        if ($raiz->detalle === 'PAGO INICIAL' && $totalPagadoGrupo == 0 && $raiz->fecha_pagada) {
            $plan = \App\Models\PlanesPago::find($inscripcion->id_planes_pago);

            if ($plan && $plan->tipo_plan === 'CONTADO') {
                $fechaBase = Carbon::parse($raiz->fecha_pagada);

                $pendientes = \App\Models\PagoEstudiante::where('id_curso_estudiante', $raiz->id_curso_estudiante)
                    ->whereNull('id_pago_original')
                    ->whereNotIn('detalle', ['TITULACION', 'PAGO DE MATRÍCULA', 'PAGO INICIAL'])
                    ->where('estado', '!=', 'pagado')
                    ->orderBy('id_pagos_estudiante')
                    ->get();

                $ultimaFechaRegular = $fechaBase;
                $indice = 2;

                foreach ($pendientes as $cuota) {
                    $fechaProgramada = $fechaBase->copy()->addDays(($indice - 1) * 30);
                    $cuota->fecha_programada = $fechaProgramada->format('Y-m-d');
                    $cuota->save();
                    $ultimaFechaRegular = $fechaProgramada;
                    $indice++;
                }

                $titulacion = \App\Models\PagoEstudiante::where('id_curso_estudiante', $raiz->id_curso_estudiante)
                    ->whereNull('id_pago_original')
                    ->where('detalle', 'TITULACION')
                    ->where('estado', '!=', 'pagado')
                    ->first();

                if ($titulacion) {
                    $titulacion->fecha_programada = $ultimaFechaRegular->copy()->addDays(15)->format('Y-m-d');
                    $titulacion->save();
                }
            }
        }

        return redirect()->route('students.facturacion', [
            'id' => $inscripcion->id_estudiante,
            'id_curso' => $inscripcion->id_curso
        ])->with('success', '¡Pago registrado con éxito!');
    }

    public function agregarEstudiante(Request $request)
    {
        $request->validate([
            'id_estudiante' => 'nullable|required_without:id_personal|integer|exists:estudiante,id_estudiante',
            'id_personal' => 'nullable|required_without:id_estudiante|integer|exists:personal,id_personal',
            'id_curso' => 'required|integer|exists:curso,id_curso',
        ]);

        $estudiante = null;

        if ($request->filled('id_estudiante')) {
            $estudiante = \App\Models\Estudiante::findOrFail(
                $request->id_estudiante
            );
        } else {
            $personal = \App\Models\Personal::with('persona')
                ->findOrFail($request->id_personal);

            $persona = $personal->persona;

            if (!$persona || !$persona->ci) {
                return back()->with(
                    'error',
                    'El personal seleccionado no tiene CI registrado y no puede vincularse automáticamente.'
                );
            }

            $estudiante = \App\Models\Estudiante::where('ci', $persona->ci)
                ->first();

            if (!$estudiante) {
                $estudiante = \App\Models\Estudiante::create([
                    'ci' => $persona->ci,
                    'extension_ci' => $persona->extension_ci,
                    'nombre' => $persona->nombre,
                    'apellido_p' => $persona->apellido_p,
                    'apellido_m' => $persona->apellido_m,
                    'fecha_nacimiento' => $persona->fecha_nacimiento,
                    'domicilio' => $persona->domicilio,
                    'telefono_movil' => $persona->telefono_movil,
                    'correo_electronico' => $persona->correo_electronico,
                    'genero' => $persona->genero,
                    'id_grado_academico' => $persona->id_grado_academico,
                    'id_profesion' => $persona->id_profesion,
                    'id_institucion_egreso' => $persona->id_institucion_egreso,
                ]);
            }
        }

        $existe = \App\Models\CursoEstudiante::where(
            'id_estudiante',
            $estudiante->id_estudiante
        )
            ->where('id_curso', $request->id_curso)
            ->exists();

        if ($existe) {
            return back()->with(
                'error',
                'Esta persona ya está inscrita en el curso.'
            );
        }

        \App\Models\CursoEstudiante::create([
            'id_estudiante' => $estudiante->id_estudiante,
            'id_curso' => $request->id_curso,
            'id_personal' => auth()->user()->id_personal,
            'estado' => 'pre_inscrito',
            'estadia' => 'pendiente',
        ]);

        return back()->with(
            'success',
            'La persona fue añadida correctamente al curso.'
        );
    }

    public function validarPago(Request $request, $id)
    {
        $request->validate([
            'password_contabilidad' => 'required|string',
            'fecha_pagada' => 'nullable|date',
            'factura' => 'nullable|boolean',
        ]);

        $configuracionArea = \App\Models\ContrasenaArea::whereHas('area', function ($query) {
            $query->where('nombre', 'ILIKE', '%contabilidad%');
        })
            ->latest()
            ->first();

        if (!$configuracionArea) {
            return redirect()->back()->with('error', 'No se encontró la configuración de seguridad para el área de Contabilidad.');
        }

        try {
            $passwordDecodificada = \Illuminate\Support\Facades\Crypt::decryptString($configuracionArea->contrasena_encriptada);

            if ($request->password_contabilidad !== $passwordDecodificada) {
                return redirect()->back()->with('error', 'La contraseña de validación para el área de Contabilidad es incorrecta.');
            }
        } catch (\Illuminate\Contracts\Encryption\DecryptException $e) {
            if (!\Hash::check($request->password_contabilidad, $configuracionArea->contrasena_encriptada)) {
                return redirect()->back()->with('error', 'La contraseña de validación para el área de Contabilidad es incorrecta.');
            }
        }

        $pago = PagoEstudiante::findOrFail($id);

        $fechaPagada = $request->filled('fecha_pagada')
            ? $request->fecha_pagada
            : ($pago->fecha_pagada ?? Carbon::now()->toDateString());

        $emiteFactura = $request->boolean('factura', (bool) $pago->factura);

        \DB::transaction(function () use ($pago, $fechaPagada, $emiteFactura) {

            $pagoBloqueado = PagoEstudiante::where('id_pagos_estudiante', $pago->id_pagos_estudiante)
                ->lockForUpdate()
                ->first();

            $pagoBloqueado->estado = 'pagado';
            $pagoBloqueado->fecha_pagada = $fechaPagada;
            $pagoBloqueado->factura = $emiteFactura;

            if (!$pagoBloqueado->numero_recibo) {
                $pagoBloqueado->numero_recibo = PagoEstudiante::generarNumeroRecibo();
            }

            $pagoBloqueado->save();
        });

        return redirect()->back()->with('success', 'El pago ha sido validado y completado con éxito por el área de Contabilidad.');
    }

    public function actualizarFactura(Request $request, $id)
    {
        $request->validate([
            'factura' => 'required|boolean',
        ]);

        $pago = PagoEstudiante::findOrFail($id);
        $pago->factura = $request->boolean('factura');
        $pago->save();

        return redirect()->back()->with('success', 'Estado de factura actualizado.');
    }

    private function montoEnLetras($numero)
    {
        $formatter = new \NumberFormatter('es', \NumberFormatter::SPELLOUT);
        $entero = (int) floor($numero);
        $centavos = (int) round(($numero - $entero) * 100);

        $letras = mb_strtoupper($formatter->format($entero));

        if ($centavos > 0) {
            $letrasCentavos = mb_strtoupper($formatter->format($centavos));
            $letras .= " CON {$letrasCentavos}/100";
        }

        return $letras;
    }

    private function datosRecibo($id)
    {
        $pago = \App\Models\PagoEstudiante::findOrFail($id);

        if (!$pago->numero_recibo) {
            DB::transaction(function () use ($pago) {
                $pago->numero_recibo = \App\Models\PagoEstudiante::generarNumeroRecibo();
                $pago->save();
            });
        }

        $inscripcion = \App\Models\CursoEstudiante::with(['estudiante', 'curso', 'asesor.persona'])
            ->findOrFail($pago->id_curso_estudiante);

        $estudiante = $inscripcion->estudiante;
        $curso = $inscripcion->curso;
        $asesorPersona = $inscripcion->asesor->persona ?? null;

        $fecha = $pago->fecha_pagada
            ? \Carbon\Carbon::parse($pago->fecha_pagada)
            : \Carbon\Carbon::now();

        $meses = [
            1 => 'Enero',
            2 => 'Febrero',
            3 => 'Marzo',
            4 => 'Abril',
            5 => 'Mayo',
            6 => 'Junio',
            7 => 'Julio',
            8 => 'Agosto',
            9 => 'Septiembre',
            10 => 'Octubre',
            11 => 'Noviembre',
            12 => 'Diciembre'
        ];

        return [
            'pago' => $pago,
            'estudiante' => $estudiante,
            'curso' => $curso,
            'asesorNombre' => $asesorPersona
                ? trim("{$asesorPersona->nombre} {$asesorPersona->apellido_p} {$asesorPersona->apellido_m}")
                : 'N/A',
            'dia' => $fecha->format('d'),
            'mes' => $meses[(int) $fecha->format('n')],
            'anio' => $fecha->format('Y'),
            'montoLetras' => $this->montoEnLetras($pago->monto_pagado),
            'saldo' => $pago->monto_pagar - $pago->monto_pagado,
            'numeroRecibo' => $pago->numero_recibo,
        ];
    }

    // NUEVO — para el modal, HTML puro, sin dompdf, rapidísimo
    public function reciboHtml($id)
    {
        $data = $this->datosRecibo($id);
        return view('pagos.recibo-modal', $data);
    }

    public function reciboPago($id)
    {
        $data = $this->datosRecibo($id);

        $pdf = \PDF::loadView('pagos.recibo', $data)->setPaper('a5', 'landscape');

        return $pdf->stream("recibo-{$data['numeroRecibo']}.pdf");
    }

    public function exportarPdf($idCursoEstudiante)
    {
        $inscripcion = \App\Models\CursoEstudiante::with(['estudiante', 'curso'])
            ->findOrFail($idCursoEstudiante);

        $estudiante = $inscripcion->estudiante;
        $curso = $inscripcion->curso;

        $todos = PagoEstudiante::where('id_curso_estudiante', $inscripcion->id)
            ->orderBy('id_pagos_estudiante')
            ->get();

        $pagos = $todos->whereNull('id_pago_original')
            ->flatMap(function ($raiz) use ($todos) {
                $divisiones = $todos
                    ->where('id_pago_original', $raiz->id_pagos_estudiante)
                    ->values();

                return collect([$raiz])->merge($divisiones);
            })
            ->values();
        $liquidado = in_array($inscripcion->estadia, ['retirado', 'abandono']);
        $pdf = Pdf::loadView('pagos.pdf-plan-pagos', compact(
            'curso',
            'estudiante',
            'inscripcion',
            'pagos',
            'liquidado'
        ));
        $pdf->setPaper('letter', 'portrait');

        return $pdf->stream('plan-pagos-' . $estudiante->ci . '.pdf');
    }
    private function limpiarTexto(string $texto): string
    {
        $texto = \Illuminate\Support\Str::ascii($texto);
        $texto = preg_replace('/[^A-Za-z]/', '', $texto);
        return mb_strtolower($texto);
    }

    private function generarUsuarioMoodle(string $nombre, ?string $apellidoP, ?string $apellidoM): string
    {
        $primerNombre = trim(explode(' ', trim($nombre))[0] ?? '');

        $inicial = mb_substr($this->limpiarTexto($primerNombre), 0, 1);
        $ap1 = $this->limpiarTexto($apellidoP ?? '');
        $ap2 = $this->limpiarTexto($apellidoM ?? '');

        $base = $inicial . $ap1 . $ap2;

        $usuario = $base;
        $i = 1;
        while (\App\Models\Estudiante::where('moodle_usuario', $usuario)->exists()) {
            $usuario = $base . $i;
            $i++;
        }

        return $usuario;
    }

    private function generarPasswordMoodle(string $ci, string $extensionCi): string
    {
        $ciLimpio = preg_replace('/[^0-9]/', '', $ci);
        $ext = trim($extensionCi);

        $extFormateada = mb_strtoupper(mb_substr($ext, 0, 1)) . mb_strtolower(mb_substr($ext, 1));

        return "{$ciLimpio}.{$extFormateada}";
    }

    public function habilitarMoodle(Request $request, $id_estudiante)
    {
        $usuario = auth()->user();

        if (!$usuario->hasRole('super_admin')) {
            abort(403);
        }

        $request->validate([
            'password_confirm' => 'required|string',
        ]);

        if (!\Hash::check($request->password_confirm, $usuario->password)) {
            return back()->with('error', 'Contraseña incorrecta.');
        }

        $estudiante = Estudiante::findOrFail($id_estudiante);
        $estudiante->moodle_habilitado = 'habilitado';
        $estudiante->save();

        return back()->with('success', 'Usuario de Moodle habilitado correctamente.');
    }

    public function formularioRetiroAbandono(Request $request, $id_estudiante)
    {
        $idCurso = $request->query('id_curso');

        abort_unless($idCurso, 404, 'No se especificó el curso.');

        $inscripcion = \App\Models\CursoEstudiante::with([
            'estudiante',
            'curso'
        ])
            ->where('id_estudiante', $id_estudiante)
            ->where('id_curso', $idCurso)
            ->firstOrFail();

        $estudiante = $inscripcion->estudiante;
        $curso = $inscripcion->curso;

        $pagos = PagoEstudiante::where(
            'id_curso_estudiante',
            $inscripcion->id
        )->orderBy('id_pagos_estudiante')->get();

        $pagosRaiz = $pagos->whereNull('id_pago_original');

        $montoTotal = (float) $pagosRaiz->sum('monto_pagar');

        $montoPagado = (float) $pagosRaiz->sum(function ($pago) use ($pagos) {
            $divisiones = $pagos->where(
                'id_pago_original',
                $pago->id_pagos_estudiante
            );

            return (float) $pago->monto_pagado
                + (float) $divisiones->sum('monto_pagado');
        });

        $saldoPendiente = max(0, $montoTotal - $montoPagado);

        $usuario = auth()->user();

        return view('students.retiro-abandono', compact(
            'usuario',
            'inscripcion',
            'estudiante',
            'curso',
            'montoTotal',
            'montoPagado',
            'saldoPendiente'
        ));
    }

    public function guardarRetiroAbandono(Request $request, $id_estudiante)
    {
        $validated = $request->validate([
            'id_curso' => 'required|integer|exists:curso,id_curso',
            'tipo' => 'required|in:retiro,abandono',
            'fecha_registro' => 'required|date',
            'modulos_cursados' => 'nullable|string|max:3000',
            'detalle' => 'required|string|max:5000',
            'documento' => 'nullable|file|mimes:pdf|max:10240',
        ]);

        $inscripcion = \App\Models\CursoEstudiante::with([
            'estudiante',
            'curso'
        ])
            ->where('id_estudiante', $id_estudiante)
            ->where('id_curso', $validated['id_curso'])
            ->firstOrFail();

        $estudiante = $inscripcion->estudiante;
        $curso = $inscripcion->curso;
        $usuario = auth()->user();
        $usuario?->loadMissing('persona');
        $personaEmisor = $usuario?->persona;
        $nombreEmisor = trim(implode(' ', array_filter([
            $personaEmisor?->nombre,
            $personaEmisor?->apellido_p,
            $personaEmisor?->apellido_m,
        ], fn($valor) => filled($valor))));

        if ($nombreEmisor === '') {
            $nombreEmisor = $usuario?->user ?? 'Usuario sin nombre';
        }
        $registro = DB::transaction(function () use ($validated, $inscripcion, $estudiante, $curso, $nombreEmisor) {
            $pagos = PagoEstudiante::where(
                'id_curso_estudiante',
                $inscripcion->id
            )
                ->orderBy('id_pagos_estudiante')
                ->lockForUpdate()
                ->get();

            $raices = $pagos->whereNull('id_pago_original');

            $montoTotal = (float) $raices->sum('monto_pagar');

            $montoPagado = (float) $raices->sum(
                function ($pago) use ($pagos) {
                    $divisiones = $pagos->where(
                        'id_pago_original',
                        $pago->id_pagos_estudiante
                    );

                    return (float) $pago->monto_pagado
                        + (float) $divisiones->sum('monto_pagado');
                }
            );

            $nombre = trim(implode(' ', array_filter([
                $estudiante->nombre,
                $estudiante->apellido_p,
                $estudiante->apellido_m,
            ], fn($valor) => filled($valor))));

            $registro = RegistroRetiroAbandono::create([
                'id_curso_estudiante' => $inscripcion->id,
                'tipo' => $validated['tipo'],
                'fecha_registro' => $validated['fecha_registro'],
                'modulos_cursados' => $validated['modulos_cursados'] ?? null,
                'detalle' => $validated['detalle'],
                'nombre_estudiante' => $nombre,
                'ci_estudiante' => $estudiante->ci,
                'telefono_estudiante' => $estudiante->telefono_movil,
                'nombre_curso' => $curso->nombre,
                'monto_total' => $montoTotal,
                'monto_pagado' => $montoPagado,
                'saldo_pendiente' => max(0, $montoTotal - $montoPagado),
                'id_usuario' => auth()->id(),
                'nombre_emisor' => $nombreEmisor,
            ]);

            $inscripcion->estadia = $validated['tipo'] === 'retiro'
                ? 'retirado'
                : 'abandono';

            $inscripcion->save();

            return $registro;
        });

        if ($request->hasFile('documento')) {
            $cloudinary = new Cloudinary([
                'cloud' => [
                    'cloud_name' => env('CLOUDINARY_CLOUD_NAME'),
                    'api_key' => env('CLOUDINARY_API_KEY'),
                    'api_secret' => env('CLOUDINARY_API_SECRET'),
                ],
                'url' => [
                    'secure' => true,
                ],
            ]);

            $resultado = $cloudinary->uploadApi()->upload(
                $request->file('documento')->getRealPath(),
                [
                    'folder' => 'retiros-abandonos/adjuntos',
                    'public_id' => 'adjunto-retiro-abandono-' . $registro->id,
                    'resource_type' => 'raw',
                    'overwrite' => true,
                ]
            );

            $registro->adjunto_url =
                $resultado['secure_url'] ?? $resultado['url'] ?? null;

            $registro->adjunto_public_id =
                $resultado['public_id'] ?? null;

            $registro->save();

            if (!$registro->adjunto_url) {
                throw new \RuntimeException('No se pudo guardar el documento adjunto.');
            }
        }

        // Generar el acta después de guardar el adjunto.
        $this->generarPdfRetiroAbandono($registro);

        return redirect()->route('students.facturacion', [
            'id' => $id_estudiante,
            'id_curso' => $curso->id_curso,
        ])->with('success', 'El retiro o abandono y su acta PDF se registraron correctamente.');
    }

    private function generarPdfRetiroAbandono($registro)
    {
        $archivoCarta = tempnam(sys_get_temp_dir(), 'carta_');
        $archivoAdjunto = null;
        $archivoFinal = tempnam(sys_get_temp_dir(), 'final_');
        $archivoFinalPdf = $archivoFinal . '.pdf';

        try {
            $pdfCarta = Pdf::loadView('students.pdf-retiro-abandono', [
                'registro' => $registro,
            ])->output();

            file_put_contents($archivoCarta, $pdfCarta);

            $pdfFinal = new Fpdi();
            $archivos = [$archivoCarta];

            if ($registro->adjunto_url) {
                $respuesta = Http::timeout(120)
                    ->withOptions(['allow_redirects' => true])
                    ->get($registro->adjunto_url);

                $respuesta->throw();

                $contenidoAdjunto = $respuesta->body();

                if (substr($contenidoAdjunto, 0, 5) !== '%PDF-') {
                    throw new \RuntimeException(
                        'El documento adjunto descargado no es un PDF válido.'
                    );
                }

                $archivoAdjunto = tempnam(sys_get_temp_dir(), 'adjunto_');

                file_put_contents($archivoAdjunto, $contenidoAdjunto);

                $archivos[] = $archivoAdjunto;
            }

            foreach ($archivos as $archivo) {
                $totalPaginas = $pdfFinal->setSourceFile($archivo);

                for ($pagina = 1; $pagina <= $totalPaginas; $pagina++) {
                    $plantilla = $pdfFinal->importPage($pagina);
                    $tamano = $pdfFinal->getTemplateSize($plantilla);

                    $pdfFinal->AddPage(
                        $tamano['orientation'],
                        [$tamano['width'], $tamano['height']]
                    );

                    $pdfFinal->useTemplate($plantilla);
                }
            }

            file_put_contents($archivoFinal, $pdfFinal->Output('S'));

            if (!copy($archivoFinal, $archivoFinalPdf)) {
                throw new \RuntimeException('No se pudo preparar el PDF final.');
            }

            $cloudinary = new \Cloudinary\Cloudinary([
                'cloud' => [
                    'cloud_name' => env('CLOUDINARY_CLOUD_NAME'),
                    'api_key' => env('CLOUDINARY_API_KEY'),
                    'api_secret' => env('CLOUDINARY_API_SECRET'),
                ],
                'url' => ['secure' => true],
            ]);

            $resultado = $cloudinary->uploadApi()->upload(
                $archivoFinalPdf,
                [
                    'folder' => 'retiros-abandonos',
                    'public_id' => 'retiro-abandono-' . $registro->id,
                    'resource_type' => 'image',
                    'overwrite' => true,
                    'invalidate' => true,
                ]
            );

            $registro->pdf_url = $resultado['secure_url']
                ?? $resultado['url']
                ?? null;

            $registro->pdf_public_id = $resultado['public_id'] ?? null;
            $registro->save();

            if (!$registro->pdf_url) {
                throw new \RuntimeException('Cloudinary no devolvió la URL del PDF.');
            }

        } finally {
            foreach ([
                $archivoCarta,
                $archivoAdjunto,
                $archivoFinal,
                $archivoFinalPdf,
            ] as $archivo) {
                if ($archivo && file_exists($archivo)) {
                    unlink($archivo);
                }
            }
        }
    }

    public function pdfRetiroAbandono($id)
    {
        $registro = RegistroRetiroAbandono::findOrFail($id);

        $this->generarPdfRetiroAbandono($registro);

        return redirect()->away($registro->pdf_url);
    }

    public function verPdfRetiroAbandono($id)
    {
        $registro = RegistroRetiroAbandono::findOrFail($id);

        if (!$registro->pdf_url) {
            abort(404, 'El documento PDF no está disponible.');
        }

        return redirect()->away($registro->pdf_url);
    }

    private function subirPdfCloudinary(UploadedFile $archivo): array
    {
        $cloudName = config('services.cloudinary.cloud_name') ?? env('CLOUDINARY_CLOUD_NAME');
        $apiKey = config('services.cloudinary.api_key') ?? env('CLOUDINARY_API_KEY');
        $apiSecret = config('services.cloudinary.api_secret') ?? env('CLOUDINARY_API_SECRET');
        $folder = trim((string) (env('CLOUDINARY_UPLOAD_FOLDER', 'facturas_pagos')), '/');

        $timestamp = time();
        $publicIdBase = pathinfo($archivo->getClientOriginalName(), PATHINFO_FILENAME);
        $publicId = Str::slug($publicIdBase) . '_' . Str::lower(Str::random(8));

        $paramsToSign = [
            'folder' => $folder,
            'public_id' => $publicId,
            'timestamp' => $timestamp,
        ];

        ksort($paramsToSign);
        $signatureString = collect($paramsToSign)
            ->map(fn($v, $k) => "{$k}={$v}")
            ->implode('&') . $apiSecret;

        $signature = sha1($signatureString);

        $response = Http::attach(
            'file',
            fopen($archivo->getRealPath(), 'r'),
            $archivo->getClientOriginalName()
        )->post("https://api.cloudinary.com/v1_1/{$cloudName}/upload", [
                    'api_key' => $apiKey,
                    'timestamp' => $timestamp,
                    'signature' => $signature,
                    'folder' => $folder,
                    'public_id' => $publicId,
                ]);

        if (!$response->successful()) {
            throw new \RuntimeException('Error al subir PDF a Cloudinary: ' . $response->body());
        }

        $data = $response->json();

        return [
            'url_pdf' => $data['secure_url'],
            'public_id' => $data['public_id'],
        ];
    }

    public function subirFacturasPago(Request $request, $id)
    {
        $request->validate([
            'facturas' => 'required|array|min:1',
            'facturas.*' => 'required|file|mimes:pdf|max:10240', // máx 10 MB por PDF
        ], [
            'facturas.required' => 'Debes seleccionar al menos un archivo PDF.',
            'facturas.*.mimes' => 'Todos los archivos deben ser formato PDF.',
            'facturas.*.max' => 'Cada PDF no debe superar los 10 MB.',
        ]);

        $pago = PagoEstudiante::findOrFail($id);

        try {
            $subidas = [];

            foreach ($request->file('facturas') as $archivo) {
                $cloud = $this->subirPdfCloudinary($archivo);
                $subidas[] = [
                    'nombre_original' => $archivo->getClientOriginalName(),
                    'url_pdf' => $cloud['url_pdf'],
                    'public_id' => $cloud['public_id'],
                ];
            }

            DB::transaction(function () use ($pago, $subidas) {
                foreach ($subidas as $item) {
                    FacturaPagoEstudiante::create([
                        'id_pagos_estudiante' => $pago->id_pagos_estudiante,
                        'nombre_original' => $item['nombre_original'],
                        'url_pdf' => $item['url_pdf'],
                        'public_id' => $item['public_id'],
                    ]);
                }

                if (!$pago->factura) {
                    $pago->factura = true;
                    $pago->save();
                }
            });

            return redirect()->back()->with('success', 'Factura(s) PDF subida(s) correctamente a Cloudinary.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', 'No se pudo subir el PDF: ' . $e->getMessage());
        }
    }

    public function eliminarFacturaPago($idFactura)
    {
        $factura = FacturaPagoEstudiante::findOrFail($idFactura);
        $idPago = $factura->id_pagos_estudiante;

        $cloudName = config('services.cloudinary.cloud_name') ?? env('CLOUDINARY_CLOUD_NAME');
        $apiKey = config('services.cloudinary.api_key') ?? env('CLOUDINARY_API_KEY');
        $apiSecret = config('services.cloudinary.api_secret') ?? env('CLOUDINARY_API_SECRET');

        if ($cloudName && $apiKey && $apiSecret && $factura->public_id) {
            $timestamp = time();
            $toSign = "public_id={$factura->public_id}&timestamp={$timestamp}{$apiSecret}";
            $signature = sha1($toSign);

            Http::asForm()->post("https://api.cloudinary.com/v1_1/{$cloudName}/raw/destroy", [
                'api_key' => $apiKey,
                'timestamp' => $timestamp,
                'signature' => $signature,
                'public_id' => $factura->public_id,
                'resource_type' => 'raw',
            ]);
        }

        $factura->delete();

        $restantes = FacturaPagoEstudiante::where('id_pagos_estudiante', $idPago)->count();
        if ($restantes === 0) {
            PagoEstudiante::where('id_pagos_estudiante', $idPago)->update(['factura' => false]);
        }

        return redirect()->back()->with('success', 'Factura PDF eliminada.');
    }
}