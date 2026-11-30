<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FacturaPagoEstudiante extends Model
{
    protected $table = 'facturas_pago_estudiante';
    protected $primaryKey = 'id_factura_pago';
    public $timestamps = false;

    protected $fillable = [
        'id_pagos_estudiante',
        'nombre_original',
        'url_pdf',
        'public_id',
        'created_at',
    ];

    public function pago()
    {
        return $this->belongsTo(PagoEstudiante::class, 'id_pagos_estudiante', 'id_pagos_estudiante');
    }
}