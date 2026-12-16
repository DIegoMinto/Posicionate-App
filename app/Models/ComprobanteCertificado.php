<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComprobanteCertificado extends Model
{
    protected $table = 'comprobantes_certificados';

    protected $fillable = [
        'id_solicitud_certificado',
        'archivo',
        'nombre_original',
        'monto_declarado',
        'estado',
        'revisado_por',
        'fecha_revision',
        'observacion_revision',
    ];

    protected $casts = [
        'monto_declarado' => 'decimal:2',
        'fecha_revision' => 'datetime',
    ];

    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(
            SolicitudCertificado::class,
            'id_solicitud_certificado',
            'id'
        );
    }

    public function revisor(): BelongsTo
    {
        return $this->belongsTo(
            Personal::class,
            'revisado_por',
            'id_personal'
        );
    }
}
