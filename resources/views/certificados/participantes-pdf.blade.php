<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">

    <title>Lista de participantes</title>

    <style>
        @page {
            margin: 25px 35px;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            color: #222;
            font-size: 10px;
        }

        .footer-imagen {
            position: fixed;
            bottom: -100px;
            left: -35px;
            height: 100px;
        }

        .header-contenedor {
            position: relative;
            height: 120px;
            margin-top: -30px;
            margin-left: -35px;
        }

        .header-fondo {
            position: absolute;
            top: 0;
            left: 0;
            height: 80px;
        }

        .logo-empresa {
            position: absolute;
            top: 30px;
            left: 45px;
            width: 200px;
            height: auto;
        }

        .verde {
            background-color: #072e2c;
            height: 38px;
            width: 55%;
            color: white;
            text-align: center;
            font-size: 17px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .dorado {
            background-color: #ccb463;
            height: 38px;
            width: 45%;
        }

        .titulo {
            text-align: center;
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
            line-height: 1.5;
        }

        .nombre-curso {
            text-align: center;
            font-size: 12px;
            font-weight: bold;
            text-transform: uppercase;
            margin: 0 0 15px;
        }

        .tabla {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .tabla td {
            border: 1px solid #555;
            padding: 7px 8px;
            vertical-align: middle;
        }

        .numero {
            width: 11%;
            text-align: center;
            font-weight: bold;
            font-size: 11px;
        }

        .estudiante {
            width: 63%;
            text-transform: uppercase;
            font-size: 9px;
            padding-left: 12px !important;
        }

        .ci {
            width: 26%;
            text-align: center;
            font-size: 9px;
        }

        .tabla tr {
            page-break-inside: avoid;
        }

        .pie {
            margin-top: 12px;
            text-align: right;
            font-size: 8px;
            color: #666;
        }

        .validacion {
            width: 100%;
            margin-top: 35px;
            page-break-inside: avoid;
            border-collapse: collapse;
        }

        .validacion td {
            border: none;
            vertical-align: middle;
        }

        .validacion-label {
            width: 20%;
            text-align: right;
            padding-right: 5px;
        }

        .validacion-firma {
            width: 42%;
            text-align: center;
        }

        .validacion-sello {
            width: 25%;
            text-align: left;
            padding-left: 0;
        }

        .firma-imagen {
            width: 145px;
            height: 75px;
        }

        .sello-imagen {
            width: 100px;
            height: 100px;
        }

        .nombre-firmante {
            font-size: 10px;
            font-weight: bold;
            text-align: center;
            margin-top: -5px;
        }

        .cargo-firmante {
            font-size: 9px;
            font-weight: bold;
            text-align: center;
        }

        .fecha-emision {
            font-size: 9px;
            margin-top: 25px;
            margin-left: 10px;
        }
    </style>
</head>

<body>

    <div class="header-contenedor">

        <img src="{{ public_path('img/certificado_header.png') }}" class="header-fondo">

        <img src="{{ public_path('img/logoblanco.png') }}" class="logo-empresa">

    </div>

    <div class="titulo">
        LISTA DE PARTICIPANTES DEL CURSO:
    </div>

    <div class="nombre-curso">
        {{ $curso->nombre }}
    </div>

    <table class="tabla">

        <tbody>

            @forelse ($estudiantes as $index => $estudiante)

                        <tr>

                            <td class="numero">
                                {{ str_pad($index + 1, 2, '0', STR_PAD_LEFT) }}
                            </td>

                            <td class="estudiante">
                                {{ trim(
                    $estudiante->apellido_p . ' ' .
                    $estudiante->apellido_m . ' ' .
                    ($estudiante->nombre ?? '')

                ) }}
                            </td>

                            <td class="ci">
                                {{ $estudiante->ci ?: '-' }}
                            </td>

                        </tr>

            @empty

                <tr>
                    <td colspan="3" style="text-align: center;">
                        No existen estudiantes inscritos en este curso.
                    </td>
                </tr>

            @endforelse

        </tbody>

    </table>

    <table class="validacion">
        <tr>
            <td class="validacion-label">
                VALIDADO POR:
            </td>

            <td class="validacion-firma">
                <img src="{{ public_path('img/firma_mayra.jpg') }}" class="firma-imagen">

                <div class="nombre-firmante">
                    LIC. MAYRA PEREZ A.
                </div>

                <div class="cargo-firmante">
                    COORDINADORA ACADÉMICA
                </div>
            </td>

            <td class="validacion-sello">
                <img src="{{ public_path('img/sello_posicionate.jpg') }}" class="sello-imagen">
            </td>
        </tr>
    </table>

    <div class="fecha-emision">
        Fecha de emisión: {{ now()->format('d/m/y') }}
    </div>

    <img src="{{ public_path('img/certificado_footer.png') }}" class="footer-imagen">

</body>

</html>