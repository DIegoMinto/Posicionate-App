<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Personal;
use App\Models\Sede;
use App\Models\Curso;
use Cloudinary\Cloudinary;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\StudentsExport;
use App\Models\Cargo;
use App\Models\EventoCalendario;
use Illuminate\Support\Carbon;
use App\Models\NumeroInstitucional;

class DashboardController extends Controller
{
    public function index()
    {
        $usuario = auth()->user()->load('persona');

        $primerPagoSql = '(
        SELECT id_curso_estudiante, MIN(fecha_pagada) as fecha_primer_pago
        FROM pagos_estudiante
        WHERE fecha_pagada IS NOT NULL
        GROUP BY id_curso_estudiante
    ) as primer_pago';

        $personalesGeneral = Personal::with([
            'persona',
            'cursoEstudiantes' => function ($q) use ($primerPagoSql) {
                $q->select('curso_estudiante.*', 'primer_pago.fecha_primer_pago')
                    ->leftJoin(
                        DB::raw($primerPagoSql),
                        'primer_pago.id_curso_estudiante',
                        '=',
                        'curso_estudiante.id'
                    )
                    ->where('curso_estudiante.estado', 'inscrito')
                    ->with('curso');
            }
        ])->get();

        $rankingGeneral = $this->armarRanking($personalesGeneral);

        $personalesMensual = Personal::with([
            'persona',
            'cursoEstudiantes' => function ($q) use ($primerPagoSql) {
                $q->select('curso_estudiante.*', 'primer_pago.fecha_primer_pago')
                    ->leftJoin(
                        DB::raw($primerPagoSql),
                        'primer_pago.id_curso_estudiante',
                        '=',
                        'curso_estudiante.id'
                    )
                    ->where('curso_estudiante.estado', 'inscrito')
                    ->whereRaw(
                        'EXTRACT(MONTH FROM COALESCE(primer_pago.fecha_primer_pago, curso_estudiante.created_at)) = ?',
                        [now()->month]
                    )
                    ->whereRaw(
                        'EXTRACT(YEAR FROM COALESCE(primer_pago.fecha_primer_pago, curso_estudiante.created_at)) = ?',
                        [now()->year]
                    )
                    ->with('curso');
            }
        ])->get();

        $rankingMensual = $this->armarRanking($personalesMensual);

        return view(
            'dashboard.index',
            compact(
                'usuario',
                'rankingGeneral',
                'rankingMensual'
            )
        );
    }

    private function armarRanking($personales)
    {
        return $personales->map(function ($personal) {
            $diplomados = 0;
            $cursos = 0;
            $fechaLlegada = null;

            foreach ($personal->cursoEstudiantes as $inscripcion) {
                if (!$inscripcion->curso) {
                    continue;
                }

                $tipo = strtolower($inscripcion->curso->tipo);

                if (!in_array($tipo, ['diplomado', 'curso'])) {
                    continue;
                }

                if ($tipo === 'diplomado') {
                    $diplomados++;
                } else {
                    $cursos++;
                }

                $fecha = Carbon::parse($inscripcion->fecha_primer_pago ?? $inscripcion->created_at)->timestamp;

                if ($fechaLlegada === null || $fecha > $fechaLlegada) {
                    $fechaLlegada = $fecha;
                }
            }
            $personal->puntaje_exacto = ($diplomados * 3) + $cursos;
            $personal->total_puntaje = $diplomados + intdiv($cursos, 3);   // entero
            $personal->exponente_cursos = $cursos % 3;                      // 0, 1 o 2

            $personal->fecha_llegada = $fechaLlegada ?? PHP_INT_MAX;

            return $personal;
        })
            ->sort(function ($a, $b) {
                if ($a->puntaje_exacto !== $b->puntaje_exacto) {
                    return $b->puntaje_exacto <=> $a->puntaje_exacto;
                }
                return $a->fecha_llegada <=> $b->fecha_llegada;
            })
            ->take(3)
            ->values();
    }


    public function eventosCalendario()
    {
        $eventos = EventoCalendario::all()->map(function ($evento) {
            return [
                'id' => 'evento-' . $evento->id,
                'title' => $evento->titulo,
                'start' => $evento->fecha_inicio,
                'end' => $evento->fecha_fin,
                'extendedProps' => [
                    'tipo' => $evento->tipo,
                    'descripcion' => $evento->descripcion,
                    'fecha_inicio' => $evento->fecha_inicio,
                    'fecha_fin' => $evento->fecha_fin,
                ],
            ];
        });

        $sesiones = DB::table('programa_sesiones as ps')
            ->join('programa_modulos as pm', 'pm.id_modulo', '=', 'ps.id_modulo')
            ->join('curso as c', 'c.id_curso', '=', 'pm.id_curso')
            ->select(
                'ps.id_sesion',
                'ps.titulo as sesion',
                'ps.descripcion',
                'ps.fecha',
                'ps.hora_inicio',
                'ps.hora_fin',
                'ps.estado',
                'ps.enlace_zoom',
                'pm.nombre as modulo',
                'pm.id_modulo',
                'c.nombre as curso',
                'c.id_curso'
            )
            ->orderBy('ps.fecha')
            ->orderBy('ps.hora_inicio')
            ->get()
            ->map(function ($sesion) {

                $fechaInicio = $sesion->fecha . 'T' . $sesion->hora_inicio;
                $fechaFin = $sesion->fecha . 'T' . $sesion->hora_fin;

                return [
                    'id' => 'sesion-' . $sesion->id_sesion,

                    'title' => $sesion->curso . ' - ' . $sesion->sesion,

                    'start' => $fechaInicio,
                    'end' => $fechaFin,

                    'extendedProps' => [
                        'tipo' => 'clase',
                        'descripcion' => $sesion->descripcion,
                        'fecha_inicio' => $fechaInicio,
                        'fecha_fin' => $fechaFin,

                        'id_sesion' => $sesion->id_sesion,
                        'id_modulo' => $sesion->id_modulo,
                        'id_curso' => $sesion->id_curso,

                        'curso' => $sesion->curso,
                        'modulo' => $sesion->modulo,
                        'estado' => $sesion->estado,
                        'enlace_zoom' => $sesion->enlace_zoom,
                    ],
                ];
            });

        return response()->json(
            $eventos->concat($sesiones)->values()
        );
    }

    public function guardarEvento(Request $request)
    {
        $data = $request->validate([
            'titulo' => 'required|string|max:150',
            'descripcion' => 'nullable|string',
            'tipo' => 'required|in:curso,diplomado,evento,webinar,otro',
            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
        ]);

        $data['id_personal'] = auth()->id();

        $evento = EventoCalendario::create($data);

        return response()->json(['ok' => true, 'evento' => $evento]);
    }

    public function students(Request $request)
    {
        $usuario = auth()->user();
        $estudiantes = $this->buildStudentsQuery($request, $usuario)->paginate(10)->withQueryString();
        $personales = Personal::with('persona')->get();
        $cursos = Curso::orderBy('nombre', 'asc')->get();

        return view('dashboard.people', compact('usuario', 'estudiantes', 'personales', 'cursos'));
    }

    public function exportPdf(Request $request)
    {
        $usuario = auth()->user();
        $estudiantes = $this->buildStudentsQuery($request, $usuario)->get();

        $pdf = Pdf::loadView('exports.students_pdf', compact('estudiantes'))
            ->setPaper('a4', 'landscape');

        return $pdf->download('estudiantes_' . now()->format('Ymd_His') . '.pdf');
    }

    public function exportExcel(Request $request)
    {
        $usuario = auth()->user();

        return Excel::download(
            new StudentsExport($request, $usuario),
            'estudiantes_' . now()->format('Ymd_His') . '.xlsx'
        );
    }

    private function buildStudentsQuery(Request $request, $usuario, $idCurso = null)
    {
        $query = DB::table('curso_estudiante')
            ->join('estudiante', 'curso_estudiante.id_estudiante', '=', 'estudiante.id_estudiante')
            ->join('curso', 'curso_estudiante.id_curso', '=', 'curso.id_curso')
            ->leftJoin('personal', 'curso_estudiante.id_personal', '=', 'personal.id_personal')
            ->leftJoin('persona', 'personal.id_persona', '=', 'persona.id_persona')
            ->select(
                'estudiante.*',
                'curso.nombre as curso_nombre',
                'curso_estudiante.estado',
                'curso_estudiante.id_curso',
                'curso_estudiante.created_at as fecha_inscripcion',
                'persona.nombre as asesor_nombre',
                'persona.apellido_p as asesor_apellido'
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

        if ($request->filled('id_curso')) {
            $query->where('curso_estudiante.id_curso', $request->id_curso);
        }

        if ($request->filled('estadia')) {
            $query->where('curso_estudiante.estadia', $request->estadia);
        }

        return $query->orderBy('curso_estudiante.created_at', 'desc');
    }

    public function destroy($id)
    {
        $persona = \App\Models\Persona::findOrFail($id);

        $persona->delete();

        return redirect()
            ->route('personas.index')
            ->with('success', 'Persona eliminada correctamente.');
    }

    public function creations()
    {
        $usuario = auth()->user()->load('persona');
        return view('dashboard.creations', compact('usuario'));
    }


    public function staff(Request $request)
    {
        $usuario = auth()->user()->load('persona');
        $sedes = Sede::all();
        $cargos = Cargo::all();

        $areas = Cargo::pluck('nombre')->unique();

        $numerosInstitucionales = NumeroInstitucional::where('activo', true)
            ->with('personal')
            ->orderBy('numero')
            ->get();

        $query = Personal::with([
            'persona',
            'sede',
            'cargos',
            'numeroInstitucional',
        ]);

        if ($request->filled('id_sede')) {
            $query->where('id_sede', $request->id_sede);
        }

        if ($request->filled('cargo')) {
            $query->whereHas('cargos', function ($q) use ($request) {
                $q->where('cargos.id_cargo', $request->cargo);
            });
        }

        if ($request->filled('estado')) {
            $query->where('es_vigente', $request->estado);
        }

        if ($request->filled('search')) {
            $search = $request->search;

            $query->whereHas('persona', function ($q) use ($search) {
                $q->whereRaw(
                    "unaccent(nombre) ILIKE unaccent(?)",
                    ["%$search%"]
                )->orWhereRaw(
                        "unaccent(apellido_p) ILIKE unaccent(?)",
                        ["%$search%"]
                    )->orWhereRaw(
                        "unaccent(apellido_m) ILIKE unaccent(?)",
                        ["%$search%"]
                    );
            });
        }

        $personales = $query->paginate(10)->withQueryString();

        return view('dashboard.staff', compact(
            'usuario',
            'personales',
            'sedes',
            'cargos',
            'areas',
            'numerosInstitucionales'
        ));
    }


    public function programs(Request $request)
    {
        $usuario = auth()->user()->load('persona');

        $query = \App\Models\Curso::with(['institucion', 'sede', 'docente'])

            ->withCount([

                'estudiantes as inscritos' => function ($q) {
                    $q->where('curso_estudiante.estado', 'inscrito');
                },

                'estudiantes as pre_inscritos' => function ($q) {
                    $q->where('curso_estudiante.estado', 'pre_inscrito');
                }

            ])
            ->addSelect([
                'total_retiros' => \DB::table('curso_estudiante as ce')
                    ->whereColumn('ce.id_curso', 'curso.id_curso')
                    ->where('ce.estadia', 'retirado')
                    ->selectRaw('COUNT(*)'),

                'total_abandonos' => \DB::table('curso_estudiante as ce')
                    ->whereColumn('ce.id_curso', 'curso.id_curso')
                    ->where('ce.estadia', 'abandono')
                    ->selectRaw('COUNT(*)'),

                'total_retiros_abandonos' => \DB::table('curso_estudiante as ce')
                    ->whereColumn('ce.id_curso', 'curso.id_curso')
                    ->whereIn('ce.estadia', ['retirado', 'abandono'])
                    ->selectRaw('COUNT(*)'),
            ]);

        if ($request->search) {
            $searchTerm = $request->search;

            $query->where(function ($q) use ($searchTerm) {
                $q->where('nombre', 'LIKE', "%{$searchTerm}%")
                    ->orWhereHas('institucion', function ($q2) use ($searchTerm) {
                        $q2->where('nombre', 'LIKE', "%{$searchTerm}%");
                    });
            });
        }

        if ($request->id_institucion) {
            $query->where('id_institucion', $request->id_institucion);
        }

        if ($request->id_sede) {
            $query->where('id_sede', $request->id_sede);
        }

        if ($request->estado) {
            $query->where('estado', $request->estado);
        }

        if ($request->fecha_inicio && $request->fecha_fin) {
            $query->whereBetween('fecha_inicio', [
                $request->fecha_inicio,
                $request->fecha_fin
            ]);
        }

        $cursos = $query->orderBy('created_at', 'desc')->paginate(10)->withQueryString();

        $sedes = \App\Models\Sede::all();
        $instituciones = \App\Models\Institucion::all();

        $allEstudiantes = \App\Models\Estudiante::orderBy('nombre')->get();

        return view('dashboard.programs', compact(
            'usuario',
            'cursos',
            'sedes',
            'instituciones'
        ));
    }

    public function buscarEstudiantes(Request $request)
    {
        $q = trim($request->q ?? '');

        $estudiantes = \App\Models\Estudiante::select(
            'id_estudiante as id',
            'nombre',
            'apellido_p',
            'apellido_m'
        )
            ->when($q, function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('nombre', 'ILIKE', "%{$q}%")
                        ->orWhere('apellido_p', 'ILIKE', "%{$q}%")
                        ->orWhere('apellido_m', 'ILIKE', "%{$q}%")
                        ->orWhere('ci', 'ILIKE', "%{$q}%");
                });
            })
            ->get()
            ->map(function ($persona) {
                return [
                    'id' => $persona->id,
                    'nombre' => $persona->nombre,
                    'apellido_p' => $persona->apellido_p,
                    'apellido_m' => $persona->apellido_m,
                    'tipo' => 'Estudiante',
                ];
            });

        $personal = \App\Models\Personal::with('persona')
            ->whereHas('persona', function ($query) use ($q) {
                if ($q !== '') {
                    $query->where(function ($w) use ($q) {
                        $w->where('nombre', 'ILIKE', "%{$q}%")
                            ->orWhere('apellido_p', 'ILIKE', "%{$q}%")
                            ->orWhere('apellido_m', 'ILIKE', "%{$q}%");
                    });
                }
            })
            ->get()
            ->map(function ($per) {
                return [
                    'id' => $per->id_personal,
                    'nombre' => $per->persona->nombre ?? '',
                    'apellido_p' => $per->persona->apellido_p ?? '',
                    'apellido_m' => $per->persona->apellido_m ?? '',
                    'tipo' => 'Personal',
                ];
            });

        return response()->json(
            $estudiantes->concat($personal)->values()
        );
    }

    public function programsEdit($id)
    {
        if (auth()->user()->rol !== 'super_admin') {
            abort(403, 'No autorizado');
        }

        $usuario = auth()->user()->load('persona');
        $curso = Curso::with(['modulos', 'institucion', 'docentesAdicionales'])->findOrFail($id);
        $docentes = \App\Models\Docente::all();
        $instituciones = \App\Models\Institucion::all();
        $sedes = \App\Models\Sede::all();

        return view('programs.edit', compact('usuario', 'curso', 'docentes', 'instituciones', 'sedes'));
    }

    public function programsCreate()
    {
        if (auth()->user()->rol !== 'super_admin') {
            abort(403, 'No autorizado');
        }
        $usuario = auth()->user()->load('persona');
        $instituciones = \App\Models\Institucion::all();
        $docentes = \App\Models\Docente::all();
        $personas = \App\Models\Persona::all();
        $sedes = \App\Models\Sede::all();

        return view('dashboard.programs_create', compact('usuario', 'instituciones', 'docentes', 'personas', 'sedes'));
    }

    public function programsStore(Request $request)
    {
        if (auth()->user()->rol !== 'super_admin') {
            abort(403, 'No autorizado');
        }

        $request->validate([
            'nombre' => 'required|string|max:255',
            'id_institucion' => 'required|exists:institucion,id_institucion',
            'id_sede' => 'required|exists:sede,id_sede',
            'id_docente' => 'nullable|exists:docente,id_docente',
            'codigo_curso' => 'required|string|unique:curso,codigo_curso',

            'imagen_formulario' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',

            'fecha_inicio' => 'required|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
            'tipo' => 'required|in:CURSO,PROGRAMA,DIPLOMADO',
            'costo_matricula' => 'required_if:tipo,DIPLOMADO,PROGRAMA|numeric|min:0',
            'docentes_adicionales' => 'nullable|array',
            'docentes_adicionales.*' => 'exists:docente,id_docente',

            'tipo_formulario' => 'required|in:adulto,infantil'
        ]);

        $data = $request->all();

        if ($request->hasFile('imagen_formulario')) {
            $cloudinary = new Cloudinary([
                'cloud' => [
                    'cloud_name' => env('CLOUDINARY_CLOUD_NAME'),
                    'api_key' => env('CLOUDINARY_API_KEY'),
                    'api_secret' => env('CLOUDINARY_API_SECRET'),
                ],
                'url' => [
                    'secure' => true
                ]
            ]);

            $upload = $cloudinary->uploadApi()->upload(
                $request->file('imagen_formulario')->getRealPath(),
                [
                    'folder' => 'cursos_formularios'
                ]
            );

            $data['imagen_formulario'] = $upload['secure_url'];
        }

        $data['estado'] = $data['estado'] ?? 'Activo';
        $data['inscritos'] = 0;
        $data['pre_inscritos'] = 0;

        $curso = \App\Models\Curso::create($data);

        if ($request->has('docentes_adicionales')) {
            foreach ($request->docentes_adicionales as $doc_id) {
                if ($doc_id) {
                    $curso->docentesAdicionales()->create([
                        'id_docente' => $doc_id
                    ]);
                }
            }
        }

        return redirect()->route('programs.payments.setup', $curso->id_curso)
            ->with('success', 'Programa creado. Ahora define los planes de pago.');
    }

    public function programsPaymentsSetup($id)
    {
        $usuario = auth()->user()->load('persona');

        $curso = \App\Models\Curso::findOrFail($id);

        $planes = \App\Models\PlanesPago::where('id_curso', $id)->with('detalles')->get();

        return view('dashboard.programs_payments_setup', compact('usuario', 'curso', 'planes'));
    }

    public function setup($id)
    {

        return view('plans.setup', compact('id'));
    }



    public function wpsender()
    {
        $usuario = auth()->user()->load('persona');
        return view('dashboard.wpsender', compact('usuario'));
    }

    public function show_student($id)
    {
        $estudiante = \App\Models\Estudiante::with([
            'ciudad.departamento',
            'institucionEgreso',
            'gradoAcademico',
            'profesion',
            'cursos'
        ])->findOrFail($id);

        $usuario = auth()->user();

        return view('students.show', compact('estudiante', 'usuario'));
    }

    public function programsUpdate(Request $request, $id)
    {
        if (auth()->user()->rol !== 'super_admin') {
            abort(403, 'No autorizado');
        }

        $curso = Curso::findOrFail($id);

        $request->validate([
            'nombre' => 'required|string|max:255',
            'id_institucion' => 'nullable|exists:institucion,id_institucion',
            'id_sede' => 'nullable|exists:sede,id_sede',
            'id_docente' => 'nullable|exists:docente,id_docente',
            'fecha_inicio' => 'nullable|date',
            'fecha_fin' => 'nullable|date|after_or_equal:fecha_inicio',
            'docentes_adicionales' => 'nullable|array',
            'docentes_adicionales.*' => 'exists:docente,id_docente',
            'modulos' => 'nullable|array',
            'modulos.*.nombre' => 'nullable|string|max:255',
            'modulos.*.fecha_inicio' => 'nullable|date',
            'modulos.*.fecha_fin' => 'nullable|date',
            'tipo_formulario' => 'required|in:adulto,infantil',
        ]);

        $dataCurso = $request->only([
            'nombre',
            'codigo_curso',
            'fecha_inicio',
            'fecha_fin',
            'estado',
            'id_docente',
            'id_institucion',
            'id_sede',
            'tipo_formulario',
        ]);

        if ($request->hasFile('imagen_formulario')) {
            try {
                $cloudinary = new Cloudinary([
                    'cloud' => [
                        'cloud_name' => env('CLOUDINARY_CLOUD_NAME'),
                        'api_key' => env('CLOUDINARY_API_KEY'),
                        'api_secret' => env('CLOUDINARY_API_SECRET'),
                    ],
                    'url' => ['secure' => true]
                ]);

                $upload = $cloudinary->uploadApi()->upload(
                    $request->file('imagen_formulario')->getRealPath(),
                    ['folder' => 'cursos_formularios']
                );

                $dataCurso['imagen_formulario'] = $upload['secure_url'];

            } catch (\Exception $e) {
                return back()->withErrors(['imagen_formulario' => 'Error Cloudinary: ' . $e->getMessage()]);
            }
        }

        $curso->update($dataCurso);

        $curso->docentesAdicionales()->delete();

        if ($request->has('docentes_adicionales')) {
            foreach ($request->docentes_adicionales as $doc_id) {
                if ($doc_id) {
                    $curso->docentesAdicionales()->create([
                        'id_docente' => $doc_id
                    ]);
                }
            }
        }

        if ($request->has('modulos')) {
            foreach ($request->modulos as $id_modulo => $datosModulo) {
                $modulo = $curso->modulos()->find($id_modulo);
                if ($modulo) {
                    $modulo->update([
                        'nombre' => $datosModulo['nombre'] ?? $modulo->nombre,
                        'fecha_inicio' => $datosModulo['fecha_inicio'] ?? null,
                        'fecha_fin' => $datosModulo['fecha_fin'] ?? null,
                    ]);
                }
            }
        }

        return redirect()->route('programs.index')
            ->with('success', 'Programa actualizado correctamente');
    }

    public function programsDestroy($id)
    {
        if (auth()->user()->rol !== 'super_admin') {
            abort(403, 'No autorizado');
        }

        $curso = Curso::findOrFail($id);
        $curso->delete();

        return redirect()->route('programs.index')
            ->with('success', 'Programa eliminado correctamente');
    }

    public function programsShow($id)
    {
        $usuario = auth()->user()->load('persona');

        $curso = Curso::with([
            'institucion',
            'sede',
            'modulos',
            'clases',
            'planes',
            'docente',
            'docentesAdicionales.docente'
        ])->findOrFail($id);

        return view('programs.show', compact('usuario', 'curso'));
    }

    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'estado' => 'required|string|in:activo,en proceso,finalizado'
        ]);

        $curso = Curso::findOrFail($id);

        $curso->estado = $request->input('estado');
        $curso->save();

        return redirect()->back()->with('success', 'El estado del programa se ha actualizado correctamente.');
    }
}