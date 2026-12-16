<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SolicitudCertificado extends Model
{
    protected $table = 'solicitudes_certificados';

    protected $fillable = [
        'id_curso_estudiante',
        'tipo_certificado',
        'correo_destino',
        'nombre_destinatario',
        'departamento',
        'ciudad',
        'direccion_entrega',
        'telefono_contacto',
        'estado',
        'empresa_envio',
        'numero_guia',
        'fecha_envio',
        'observaciones',
    ];

    protected $casts = [
        'fecha_envio' => 'datetime',
    ];

    public function cursoEstudiante(): BelongsTo
    {
        return $this->belongsTo(
            CursoEstudiante::class,
            'id_curso_estudiante',
            'id'
        );
    }

    public function comprobantes(): HasMany
    {
        return $this->hasMany(
            ComprobanteCertificado::class,
            'id_solicitud_certificado',
            'id'
        );
    }
}
