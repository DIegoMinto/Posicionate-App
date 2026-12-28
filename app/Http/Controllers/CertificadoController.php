<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Curso;
use App\Models\Estudiante;
use App\Models\CursoEstudiante;
use App\Models\SolicitudCertificado;
use App\Models\ComprobanteCertificado;
use App\Models\ConfiguracionCertificado;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Cloudinary\Cloudinary;
use Barryvdh\DomPDF\Facade\Pdf;

class CertificadoController extends Controller
{
    public function index($id_curso)
    {
        $usuario = auth()->user();

        abort_unless(
            $usuario->hasRole('super_admin') ||
            $usuario->hasAnyCargo([
                'coordinador_academico',
                'asistente_academico'
            ]),
            403
        );

        $curso = Curso::findOrFail($id_curso);

        // Solicitudes del curso
        $consulta = SolicitudCertificado::whereHas(
            'cursoEstudiante',
            function ($query) use ($id_curso) {
                $query->where('id_curso', $id_curso);
            }
        );

        $totalSolicitudes = (clone $consulta)->count();

        $digitales = (clone $consulta)
            ->where('tipo_certificado', 'digital')
            ->count();

        $fisicos = (clone $consulta)
            ->where('tipo_certificado', 'fisico')
            ->count();

        $solicitudes = (clone $consulta)
            ->with([
                'cursoEstudiante.estudiante',
                'comprobantes'
            ])
            ->orderByDesc('created_at')
            ->paginate(10)
            ->withQueryString();

        return view('certificados.index', compact(
            'usuario',
            'curso',
            'solicitudes',
            'totalSolicitudes',
            'digitales',
            'fisicos'
        ));
    }

    public function participantesPdf($id_curso)
    {
        $usuario = auth()->user();

        abort_unless(
            $usuario->hasRole('super_admin') ||
            $usuario->hasAnyCargo([
                'coordinador_academico',
                'asistente_academico'
            ]),
            403
        );

        $curso = Curso::findOrFail($id_curso);

        // Obtener TODOS los estudiantes inscritos en el curso.
        $estudiantes = DB::table('curso_estudiante')
            ->join(
                'estudiante',
                'curso_estudiante.id_estudiante',
                '=',
                'estudiante.id_estudiante'
            )
            ->where('curso_estudiante.id_curso', $id_curso)
            ->where('curso_estudiante.estado', 'inscrito')
            ->select([
                'estudiante.nombre',
                'estudiante.apellido_p',
                'estudiante.apellido_m',
                'estudiante.ci',
            ])
            ->orderByRaw('LOWER(estudiante.apellido_p) ASC')
            ->orderByRaw('LOWER(estudiante.apellido_m) ASC')
            ->orderByRaw('LOWER(estudiante.nombre) ASC')
            ->get();

        $pdf = Pdf::loadView('certificados.participantes-pdf', compact(
            'curso',
            'estudiantes'
        ));

        $pdf->setPaper('a4', 'portrait');

        return $pdf->stream(
            'lista_participantes_' . $curso->id_curso . '.pdf'
        );
    }


    public function verificar($id_curso)
    {
        $curso = Curso::findOrFail($id_curso);

        session()->forget(
            'certificado_inscripcion_' . $curso->id_curso
        );

        return view('certificados.verificar', compact('curso'));
    }

    /**
     * Verificar carnet e inscripción del estudiante.
     */
    public function validar(Request $request, $id_curso)
    {
        $curso = Curso::findOrFail($id_curso);

        $request->validate([
            'ci' => ['required', 'string', 'max:30'],
        ], [
            'ci.required' => 'Debes ingresar tu número de carnet.',
            'ci.max' => 'El número de carnet no es válido.',
        ]);

        $ci = trim($request->ci);

        // Buscar estudiante por carnet.
        $estudiante = Estudiante::where('ci', $ci)->first();

        // Comprobar inscripción en el curso.
        $inscripcion = null;

        if ($estudiante) {
            $inscripcion = CursoEstudiante::where('id_curso', $curso->id_curso)
                ->where('id_estudiante', $estudiante->id_estudiante)
                ->first();
        }

        // Cualquier estado de inscripción es válido.
        if (!$estudiante || !$inscripcion) {
            session()->forget(
                'certificado_inscripcion_' . $curso->id_curso
            );

            return back()
                ->withInput()
                ->with('error', 'No encontramos una inscripción asociada a este carnet en el curso seleccionado. Verifica tus datos o comunícate con el área académica.');
        }

        // Guardar inscripción verificada en la sesión.
        session([
            'certificado_inscripcion_' . $curso->id_curso => $inscripcion->id,
        ]);

        $configuracion = ConfiguracionCertificado::where(
            'id_curso',
            $curso->id_curso
        )->first();

        return view('certificados.solicitar', compact(
            'curso',
            'estudiante',
            'inscripcion',
            'configuracion'
        ));
    }


    /**
     * Registrar una solicitud de certificado.
     */

    /**
     * Registrar una solicitud de certificado.
     */
    public function solicitar(Request $request, $id_curso)
    {
        $curso = Curso::findOrFail($id_curso);

        // Recuperar la inscripción previamente verificada.
        $idInscripcion = session(
            'certificado_inscripcion_' . $curso->id_curso
        );

        if (!$idInscripcion) {
            return redirect()
                ->route('certificados.verificar', $curso->id_curso)
                ->with('error', 'Primero debes verificar tu carnet.');
        }

        // Volver a comprobar la inscripción en el servidor.
        $inscripcion = CursoEstudiante::with('estudiante')
            ->where('id', $idInscripcion)
            ->where('id_curso', $curso->id_curso)
            ->first();

        if (!$inscripcion || !$inscripcion->estudiante) {
            session()->forget(
                'certificado_inscripcion_' . $curso->id_curso
            );

            return redirect()
                ->route('certificados.verificar', $curso->id_curso)
                ->with('error', 'No pudimos verificar tu inscripción. Ingresa nuevamente tu carnet.');
        }

        $configuracion = ConfiguracionCertificado::where(
            'id_curso',
            $curso->id_curso
        )->first();

        $request->validate([
            'tipo_certificado' => [
                'required',
                'in:digital,fisico'
            ],

            'correo_destino' => [
                'required_if:tipo_certificado,digital',
                'nullable',
                'email',
                'max:255'
            ],

            'nombre_destinatario' => [
                'required_if:tipo_certificado,fisico',
                'nullable',
                'string',
                'max:255'
            ],

            'departamento' => [
                'required_if:tipo_certificado,fisico',
                'nullable',
                'string',
                'max:100'
            ],

            'ciudad' => [
                'required_if:tipo_certificado,fisico',
                'nullable',
                'string',
                'max:100'
            ],

            'telefono_contacto' => [
                'required_if:tipo_certificado,fisico',
                'nullable',
                'string',
                'max:30'
            ],

            // El comprobante ahora es opcional.
            'comprobante' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120'
            ],
        ], [
            'tipo_certificado.required' => 'Selecciona el tipo de certificado.',
            'correo_destino.required_if' => 'Ingresa el correo donde recibirás tu certificado.',
            'correo_destino.email' => 'Ingresa un correo electrónico válido.',
            'nombre_destinatario.required_if' => 'Ingresa el nombre del destinatario.',
            'departamento.required_if' => 'Selecciona el departamento.',
            'ciudad.required_if' => 'Ingresa la ciudad.',
            'telefono_contacto.required_if' => 'Ingresa un teléfono de contacto.',
            'comprobante.mimes' => 'El comprobante debe ser JPG, PNG o PDF.',
            'comprobante.max' => 'El comprobante no debe superar los 5 MB.',
        ]);

        DB::transaction(function () use ($request, $inscripcion, $configuracion) {
            $esFisico = $request->tipo_certificado === 'fisico';
            $tieneComprobante = $esFisico && $request->hasFile('comprobante');

            $solicitud = SolicitudCertificado::create([
                'id_curso_estudiante' => $inscripcion->id,
                'tipo_certificado' => $request->tipo_certificado,

                'correo_destino' => $esFisico
                    ? null
                    : $request->correo_destino,

                'nombre_destinatario' => $esFisico
                    ? $request->nombre_destinatario
                    : null,

                'departamento' => $esFisico
                    ? $request->departamento
                    : null,

                'ciudad' => $esFisico
                    ? $request->ciudad
                    : null,

                // Ya no solicitamos dirección ni agencia.
                'direccion_entrega' => null,

                'telefono_contacto' => $esFisico
                    ? $request->telefono_contacto
                    : null,

                'estado' => !$esFisico
                    ? 'solicitado'
                    : ($tieneComprobante
                        ? 'pago_en_revision'
                        : 'pago_pendiente'),
            ]);

            // Guardar comprobante únicamente si fue adjuntado.

            if ($tieneComprobante) {
                $archivo = $request->file('comprobante');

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
                    $archivo->getRealPath(),
                    [
                        'folder' => 'comprobantes_certificados',
                        'resource_type' => 'auto',
                    ]
                );

                ComprobanteCertificado::create([
                    'id_solicitud_certificado' => $solicitud->id,
                    'archivo' => $upload['secure_url'],
                    'nombre_original' => $archivo->getClientOriginalName(),
                    'monto_declarado' => $configuracion->precio_fisico ?? 50,
                    'estado' => 'pendiente',
                ]);
            }


            session()->forget(
                'certificado_inscripcion_' . $inscripcion->id_curso
            );

            session([
                'certificado_solicitud_registrada' => $solicitud->id
            ]);
        });

        $solicitud = SolicitudCertificado::with('cursoEstudiante.curso')
            ->findOrFail(session('certificado_solicitud_registrada'));

        return view('certificados.confirmacion', compact(
            'curso',
            'solicitud'
        ));
    }


    /**
     * Mostrar configuración de certificados de un curso.
     */
    public function configuracion($id_curso)
    {
        $usuario = auth()->user();

        $tienePermiso = $usuario->hasRole('super_admin')
            || $usuario->hasAnyCargo([
                'coordinador_academico',
                'asistente_academico'
            ]);

        abort_unless(
            $tienePermiso,
            403,
            'No tienes permiso para configurar los certificados.'
        );

        $curso = Curso::findOrFail($id_curso);

        // Recuperar la configuración global anterior como referencia.
        $anterior = ConfiguracionCertificado::whereNull('id_curso')
            ->first();

        // Crear configuración independiente para este curso.
        $configuracion = ConfiguracionCertificado::firstOrCreate(
            [
                'id_curso' => $curso->id_curso,
            ],
            [
                'precio_fisico' => $anterior?->precio_fisico ?? 50,
                'qr_pago' => $anterior?->qr_pago,
                'whatsapp_contacto' => $anterior?->whatsapp_contacto,
                'instrucciones_pago' => $anterior?->instrucciones_pago,
                'instrucciones_envio' => $anterior?->instrucciones_envio,
                'activo' => true,
            ]
        );

        return view('certificados.configuracion', compact(
            'configuracion',
            'usuario',
            'curso'
        ));
    }

    /**
     * Actualizar configuración de certificados de un curso.
     */
    public function actualizarConfiguracion(Request $request, $id_curso)
    {
        $usuario = auth()->user();

        $tienePermiso = $usuario->hasRole('super_admin')
            || $usuario->hasAnyCargo([
                'coordinador_academico',
                'asistente_academico'
            ]);

        abort_unless(
            $tienePermiso,
            403,
            'No tienes permiso para modificar la configuración.'
        );

        $curso = Curso::findOrFail($id_curso);

        $request->validate([
            'precio_fisico' => [
                'required',
                'numeric',
                'min:0',
                'max:99999.99'
            ],

            'whatsapp_contacto' => [
                'nullable',
                'string',
                'max:30'
            ],

            'qr_pago' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png',
                'max:2048'
            ],

            'instrucciones_pago' => [
                'nullable',
                'string',
                'max:2000'
            ],

            'instrucciones_envio' => [
                'nullable',
                'string',
                'max:2000'
            ],
        ]);

        $configuracion = ConfiguracionCertificado::firstOrCreate(
            [
                'id_curso' => $curso->id_curso,
            ],
            [
                'precio_fisico' => 50,
                'activo' => true,
            ]
        );

        $datos = $request->only([
            'precio_fisico',
            'whatsapp_contacto',
            'instrucciones_pago',
            'instrucciones_envio',
        ]);

        // Subir QR a Cloudinary si se seleccionó uno nuevo.
        if ($request->hasFile('qr_pago')) {
            try {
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
                    $request->file('qr_pago')->getRealPath(),
                    [
                        'folder' => 'certificados_qr',
                        'resource_type' => 'image'
                    ]
                );

                $datos['qr_pago'] = $upload['secure_url'];

            } catch (\Exception $e) {
                return back()
                    ->withInput()
                    ->withErrors([
                        'qr_pago' => 'No se pudo subir el QR a Cloudinary: ' . $e->getMessage()
                    ]);
            }
        }

        $configuracion->update($datos);

        return redirect()
            ->route('certificados.configuracion', $curso->id_curso)
            ->with(
                'success',
                'La configuración de certificados del curso se actualizó correctamente.'
            );
    }
}
