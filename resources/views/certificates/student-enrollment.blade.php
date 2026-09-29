<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Certificado de Matrícula</title>
    <style>
        @page {
            margin: 40px 50px;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 13px;
            line-height: 1.6;
            color: #000;
        }

        .header-table {
            width: 100%;
        }

        .header-logo {
            width: 15%;
            text-align: left;
            vertical-align: middle;
        }

        .header-logo img {
            max-width: 90px;
            max-height: 90px;
            border-radius: 25px
        }

        .header-text {
            width: 70%;
            text-align: center;
            vertical-align: middle;
        }

        .header-empty {
            width: 15%;
        }

        .header-title {
            font-size: 16px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 0px; /* Reduced margin */
        }

        .header-info {
            font-size: 10px; /* Smaller info text */
            line-height: 1.1; /* Tighter line height */
        }

        .header-codes {
            text-align: center;
            font-size: 13px; /* Medium sized bottom codes */
            font-weight: bold;
            margin-top: 0px; /* Reduced margin */
            margin-bottom: 20px;
        }

        .center {
            text-align: center;
        }

        .content {
            margin-top: 30px;
            text-align: justify;
        }

        .signature {
            margin-top: 100px;
            text-align: center;
        }

        .footer {
            position: fixed;
            bottom: -10px;
            width: 100%;
            text-align: center;
            font-size: 10px;
            color: #444;
            border-top: 1px solid #ccc;
            padding-top: 5px;
        }

        .uppercase {
            text-transform: uppercase;
        }
    </style>
</head>

<body>

    <table class="header-table">
        <tr>
            <td class="header-logo">
                @if(!empty($logoBase64))
                    <img src="{{ $logoBase64 }}" alt="Logo">
                @else
                    <div style="width: 80px; height: 80px; background: #eee; border: 1px solid #ccc; text-align: center; line-height: 80px; font-size: 10px; color: #999;">LOGO</div>
                @endif
            </td>
            <td class="header-text">
                <div class="header-title">
                    {{ $institution->name ?? 'INSTITUCIÓN EDUCATIVA' }}
                </div>
                <div class="header-info">
                    Resolución Vigente {{ $institution->resolution ?? 'N/A' }}, {{ $institution->nature ?? 'Naturaleza Oficial' }}<br>
                    {{ $institution->city ?? 'Santander de Quilichao' }}, {{ $institution->district ?? 'Resguardo Indígena de Canoas' }}, {{ $institution->address ?? 'Vereda Las Vueltas' }}<br>
                    NIT: {{ $institution->nit ?? 'N/A' }} &nbsp;&nbsp; DANE: {{ $institution->dane_code ?? 'N/A' }} &nbsp;&nbsp; ICFES: {{ $institution->icfes_code ?? 'N/A' }}
                </div>
            </td>
            <td class="header-empty"></td>
        </tr>
    </table>
    
    <div class="header-codes">
        NIT: {{ $institution->nit ?? 'N/A' }} &nbsp;&nbsp;&nbsp; DANE: {{ $institution->dane_code ?? 'N/A' }} &nbsp;&nbsp;&nbsp; ICFES: {{ $institution->icfes_code ?? 'N/A' }}
    </div>

    <div class="content">
        <p>
            El Suscrito Rector(a) de la Institución Educativa,
            <strong>{{ $institution->rector_name ?? 'EL RECTOR' }}</strong>,
        </p>

        <h2 class="center">CERTIFICA:</h2>

        <p>
            Que,
            <strong class="uppercase">
                {{ $student->user->first_name }} {{ $student->user->last_name }}
            </strong>,
            identificado(a) con {{ $student->user->document_type?->label() ?? 'Documento' }} número
            <strong>{{ $student->document }}</strong>,
            se encuentra <strong>MATRICULADO(A)</strong> en el grado
            <strong>{{ $course->name }}</strong> ({{ $section->name }}), en la 
            {{ $institution->name ?? 'educativa' }}, de 
            <strong>{{ $course->academic_stage?->label() ?? 'Educación Básica/Media' }}</strong> 
            correspondiente al año lectivo <strong>{{ $year->year }}</strong>.
        </p>

        <p>
            La Institución es de carácter oficial, jornada 
            {{ is_object($section->shift) && method_exists($section->shift, 'shortLabel') ? $section->shift->shortLabel() : ($section->shift?->value ?? ($section->shift ?? 'Completa')) }}, correspondiente a la intensidad horaria semanal establecida.
        </p>

        <p>
            Dada en {{ $institution->city ?? 'Santander de Quilichao' }}, {{ $institution->department ?? 'Cauca' }}, a los
            <strong>{{ $date->day }}</strong>
            días del mes de
            <strong>{{ $date->translatedFormat('F') }}</strong>
            del año
            <strong>{{ $date->year }}</strong>.
        </p>
    </div>

    <div class="signature">
        __________________________________________<br>
        <strong>{{ $institution->rector_name ?? 'EL RECTOR' }}</strong><br>
        Rector(a)
    </div>

    <div class="footer">
        {{ $institution->city ?? 'Santander de Quilichao' }}, 
        {{ $institution->district ?? 'Resguardo Indígena de Canoas' }},
        {{ $institution->address ?? 'Vereda Las Vueltas' }}
        <br>
        Correo: {{ $institution->email ?? 'N/A' }}
        &nbsp;&nbsp;
        Celular: {{ $institution->phone ?? 'N/A' }}
    </div>

</body>
</html>
