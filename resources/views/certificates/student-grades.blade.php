<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Certificado de Notas</title>
    <style>
        @page {
            margin: 30px 40px; /* Reduced margins to fit more content */
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 12px; /* Smaller font to fit more content */
            line-height: 1.4; /* Tighter line height */
            color: #000;
        }

        .header-table {
            width: 100%;
            margin-bottom: 5px;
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
            margin-top: 2px; /* Reduced margin */
            margin-bottom: 20px;
        }

        .center {
            text-align: center;
        }

        .content {
            margin-top: 20px;
            text-align: justify;
        }

        .grades-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            margin-bottom: 20px;
            font-size: 12px;
        }

        .grades-table th, .grades-table td {
            border-bottom: 1px dotted #999;
            padding: 3px 5px; /* Tighter padding for rows */
            text-align: left;
        }

        .grades-table th {
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            font-weight: bold;
        }

        .grades-table .area-row td {
            font-weight: bold;
            text-transform: uppercase;
            border-bottom: none;
            padding-top: 8px; /* Tighter spacing */
        }

        .grades-table .subject-row td {
            padding-left: 15px;
        }

        .grades-table .center-col {
            text-align: center;
        }

        .signatures {
            margin-top: 30px; /* Reduced space before signatures */
            width: 100%;
        }

        .signatures table {
            width: 100%;
        }

        .signatures td {
            width: 50%;
            text-align: left;
        }

        .signatures .sign-line {
            border-top: 1px solid #000;
            width: 80%;
            margin-top: 40px;
            padding-top: 5px;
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
            Los suscritos Rector(a) y secretaria(o) del 
            <strong>{{ $institution->name ?? 'INSTITUCIÓN EDUCATIVA' }}</strong>, 
            del {{ $institution->district ?? 'Resguardo Indígena de Canoas' }}, Municipio de {{ $institution->city ?? 'Santander de Quilichao' }} ({{ $institution->department ?? 'Cauca' }}), 
            {{ $institution->nature ?? 'Naturaleza Oficial' }}, Mixto, Calendario A, Jornada {{ is_object($section->shift) && method_exists($section->shift, 'shortLabel') ? $section->shift->shortLabel() : ($section->shift?->value ?? ($section->shift ?? 'Mañana')) }}, Especialidad Agropecuaria e Industrial, con aprobación nivel de {{ $course->academic_stage?->label() ?? 'Educación Básica Secundaria' }} y el Nivel de Educación Media Técnica según Resolución vigente {{ $institution->resolution ?? 'N/A' }}. Emanada por la Secretaría de Educación del Cauca.
        </p>

        <h2 class="center">CERTIFICAN:</h2>

        <p>
            Que 
            <strong class="uppercase">
                {{ $student->user->first_name }} {{ $student->user->last_name }}
            </strong>, 
            identificado(a) con documento número <strong>{{ $student->document }}</strong>, 
            de acuerdo con el decreto 1290 del 2009, cursó y 
            <strong>
                {{ $finalResult && $finalResult->is_promoted ? 'APROBÓ' : 'NO APROBÓ' }}
            </strong>
            el grado 
            <strong>{{ $course->name }}</strong> 
            durante el año lectivo <strong>{{ $year->year }}</strong>, en este establecimiento educativo las áreas obligatorias y fundamentales y las áreas optativas en el plan de estudio, obteniendo los siguientes resultados.
        </p>
    </div>

    <table class="grades-table">
        <thead>
            <tr>
                <th>ÁREA/ASIGNATURA</th>
                <th class="center-col">I.H</th>
                <th>VALORACIÓN</th>
            </tr>
        </thead>
        <tbody>
            @foreach($areas as $areaData)
                <tr class="area-row">
                    <td colspan="3">{{ $areaData['area'] ? $areaData['area']->name : 'ÁREA GENERAL' }}</td>
                </tr>
                @foreach($areaData['subjects'] as $subjectData)
                    <tr class="subject-row">
                        <td>{{ $subjectData['subject']->name }}</td>
                        <td class="center-col">{{ $subjectData['courseSubject']->weekly_hours ?? '-' }}</td>
                        <td>
                            @if($subjectData['result']->gradingScale)
                                {{ $subjectData['result']->gradingScale->name }}
                            @else
                                {{ number_format($subjectData['result']->final_average, 1) }}
                            @endif
                        </td>
                    </tr>
                @endforeach
            @endforeach
            @if($finalResult)
                <tr class="area-row">
                    <td colspan="2">COMPORTAMIENTO Y DISCIPLINA</td>
                    <td>
                        {{ $finalResult->gradingScale ? $finalResult->gradingScale->name : '-' }}
                    </td>
                </tr>
            @endif
        </tbody>
    </table>

    <div class="content">
        <p style="border-top: 1px solid #000; padding-top: 10px;">
            Se expide en la {{ $institution->address ?? 'Vereda las Vueltas' }}, Municipio de {{ $institution->city ?? 'Santander de Quilichao' }}, {{ $institution->department ?? 'Cauca' }} a los 
            ({{ $date->day }}) días del mes de {{ $date->translatedFormat('F') }} del año {{ $date->year }}.
        </p>
    </div>

    <div class="signatures">
        <table>
            <tr>
                <td>
                    <div class="sign-line">
                        <strong>{{ $institution->rector_name ?? 'EL RECTOR' }}</strong><br>
                        Rector(a)<br>
                        CC. ____________________
                    </div>
                </td>
                <td>
                    <div class="sign-line">
                        <strong>________________________________</strong><br>
                        Secretaria(o)<br>
                        CC. ____________________
                    </div>
                </td>
            </tr>
        </table>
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
