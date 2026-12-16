<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ConfiguracionCertificado;

class ConfiguracionCertificadosSeeder extends Seeder
{
    public function run(): void
    {
        if (!ConfiguracionCertificado::exists()) {
            ConfiguracionCertificado::create([
                'precio_fisico' => 50.00,
                'activo' => true,
                'whatsapp_contacto' => null,
                'qr_pago' => null,
                'instrucciones_pago' => 'Realiza el pago de 50 Bs y adjunta tu comprobante.',
                'instrucciones_envio' => 'Los datos de envío deben ser completos y correctos.',
            ]);
        }
    }
}
