<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ConfiguracionCertificado extends Model
{
    protected $table = 'configuracion_certificados';

    protected $fillable = [
        'id_curso',
        'precio_fisico',
        'qr_pago',
        'whatsapp_contacto',
        'instrucciones_pago',
        'instrucciones_envio',
        'activo',
    ];

    protected $casts = [
        'precio_fisico' => 'decimal:2',
        'activo' => 'boolean',
    ];

    public function curso(): BelongsTo
    {
        return $this->belongsTo(
            Curso::class,
            'id_curso',
            'id_curso'
        );
    }
}
