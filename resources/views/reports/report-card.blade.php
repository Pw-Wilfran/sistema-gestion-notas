<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Boletín de Notas - {{ $data->enrollment->student->user->last_name ?? '' }}</title>
    <style>
        /*
         * ================================================================
         *  DOMPDF-COMPATIBLE — Técnica probada:
         *  - @page con margen inferior reservado para la sección fija
         *  - position:fixed; bottom:0 ancla al borde inferior del @page
         *    (DomPDF interpreta fixed relativo al área de la página, no al viewport)
         *  - Sin flexbox, sin grid — todo layout con <table>
         * ================================================================
         */

        @page {
            size: letter portrait;
            /* top | right | bottom | left
                El margen inferior (~2.1in) reserva el espacio exacto para
               observaciones + firmas + footer */
            margin: 0.38in 0.42in 2.10in 0.42in;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: DejaVu Sans, sans-serif;
            color: #1e293b;
            font-size: 9px;
            line-height: 1.35;
            padding: 20px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        td,
        th {
            vertical-align: middle;
        }

        /* ── ENCABEZADO ── */
        .t-header {
            margin-bottom: 10px;
        }

        .logo-cell {
            width: 56px;
            vertical-align: middle;
        }

        .logo-img {
            width: 50px;
            height: 50px;
            border-radius: 25px;
        }

        .logo-placeholder {
            width: 50px;
            height: 50px;
            background-color: #f1f5f9;
            border: 1px solid #e2e8f0;
            border-radius: 25px;
        }

        .title-cell {
            text-align: center;
            padding-right: 56px;
        }

        .title-cell h1 {
            font-size: 13px;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.3px;
            margin-bottom: 2px;
        }

        .title-cell h2 {
            font-size: 9px;
            font-weight: bold;
            color: #475569;
            margin-bottom: 2px;
        }

        .title-cell p {
            font-size: 8px;
            color: #64748b;
        }

        /* ── TARJETA ESTUDIANTE ── */
        .student-card {
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            margin-bottom: 10px;
        }

        .t-student td {
            padding: 5px 8px;
            border-bottom: 1px solid #f1f5f9;
            border-right: 1px solid #f1f5f9;
        }

        .t-student tr:last-child td {
            border-bottom: none;
        }

        .t-student td:last-child {
            border-right: none;
        }

        .lbl {
            display: block;
            font-size: 7px;
            text-transform: uppercase;
            color: #94a3b8;
            font-weight: bold;
            margin-bottom: 1px;
        }

        .val {
            font-size: 10px;
            font-weight: bold;
            color: #334155;
        }

        /* ── TABLA CALIFICACIONES ── */
        .t-grades {
            border: 1px solid #cbd5e1;
            margin-bottom: 8px;
        }

        .t-grades th {
            background-color: #f8fafc;
            color: #475569;
            font-weight: bold;
            text-transform: uppercase;
            font-size: 7.5px;
            border: 1px solid #cbd5e1;
            padding: 4px 4px;
            text-align: center;
        }

        .t-grades td {
            border: 1px solid #e2e8f0;
            padding: 4px 5px;
            font-size: 8.5px;
        }

        .asig {
            font-weight: bold;
            color: #1e293b;
        }

        .prof {
            display: block;
            font-size: 7px;
            color: #64748b;
            font-weight: normal;
            margin-top: 1px;
        }

        .tc {
            text-align: center;
        }

        .final-note {
            text-align: center;
            font-weight: bold;
            background-color: #f8fafc;
            color: #0f172a;
        }

        .obs-text {
            font-style: italic;
            color: #475569;
            font-size: 8px;
        }

        /* ── RESUMEN + ESCALA ── */
        .t-metrics {
            margin-bottom: 8px;
        }

        .t-metrics td {
            border: none;
            vertical-align: top;
        }

        .summary-box,
        .escala-box {
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            padding: 7px 9px;
            font-size: 8.5px;
            color: #334155;
            line-height: 1.55;
        }

        .summary-box p strong,
        .escala-box p strong {
            color: #475569;
        }

        .promocion-status {
            font-weight: bold;
            font-size: 10px;
            text-align: center;
            color: #0f172a;
            margin-top: 8px;
        }

        /* ================================================================
         *  SECCIÓN FIJA INFERIOR
         *
         *  En DomPDF, position:fixed se posiciona relativo a la página
         *  (no al viewport). Con bottom:0 queda pegado al borde inferior
         *  del área de contenido definida por el margen de @page.
         *
         *  Usamos padding horizontal igual al margen lateral de @page
         *  para alinear con el resto del contenido.
         * ================================================================ */
        .bottom-section {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            width: 100%;
            padding: 0 0.42in;
        }

        /* Separador superior de la sección fija */
        .bottom-section-inner {
            border-top: 1px solid #e2e8f0;
            padding-top: 8px;
        }

        /* Observaciones */
        .obs-label {
            display: block;
            font-size: 7.5px;
            text-transform: uppercase;
            color: #475569;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .obs-line {
            border-bottom: 1px solid #cbd5e1;
            height: 16px;
            margin-bottom: 5px;
        }

        /* Firmas */
        .t-signs {
            margin-top: 0;
            margin-bottom: 10px;
        }

        .t-signs td {
            border: none;
            text-align: center;
            padding-top: 22px;
            width: 50%;
        }

        .sign-wrap {
            width: 200px;
            margin: 0 auto;
        }

        .sign-line {
            border-top: 1px solid #0f172a;
            margin-bottom: 3px;
        }

        .sign-name {
            display: block;
            font-size: 9px;
            font-weight: bold;
            color: #1e293b;
        }

        .sign-role {
            display: block;
            font-size: 7.5px;
            color: #64748b;
        }

        /* Footer */
        .footer {
            text-align: center;
            font-size: 7.5px;
            color: #94a3b8;
            padding-top: 5px;
            border-top: 1px solid #f1f5f9;
            line-height: 1.5;
        }
    </style>
</head>

<body>

    {{-- ================================================================
     ENCABEZADO
     ================================================================ --}}
    <table class="t-header">
        <tr>
            <td class="logo-cell">
                @if(isset($logoBase64))
                <img src="{{ $logoBase64 }}" class="logo-img" alt="Logo">
                @else
                <div class="logo-placeholder"></div>
                @endif
            </td>
            <td class="title-cell">
                <h1>{{ $data->institution->name ?? 'INSTITUCIÓN EDUCATIVA CHAYUCE YAT JUAN TAMA' }}</h1>
                <h2>
                    DANE: {{ $data->institution->dane_code ?? '419698002329' }}
                    &nbsp;|&nbsp;
                    Resolución Vigente N&ordm; {{ $data->institution->resolution ?? '01108 de Febrero 17 de 2010' }}
                </h2>
                <p>
                    {{ $data->institution->address ?? 'Santander de Quilichao, Resguardo Indígena de Canoas, Vereda las vueltas.' }}
                    @if(!empty($data->institution->nit)) &nbsp;|&nbsp; NIT {{ $data->institution->nit }} @endif
                    @if(!empty($data->institution->phone)) &nbsp;|&nbsp; Celular {{ $data->institution->phone }} @endif
                </p>
            </td>
        </tr>
    </table>

    {{-- ================================================================
     TARJETA ESTUDIANTE
     ================================================================ --}}
    <div class="student-card">
        <table class="t-student">
            <tr>
                <td colspan="2" style="width:50%;">
                    <span class="lbl">Estudiante</span>
                    <span class="val">
                        {{ $data->enrollment->student->user->first_name ?? 'PILCUE PATIÑO' }}
                        {{ $data->enrollment->student->user->last_name ?? 'WILFRAN' }}
                    </span>
                </td>
                <td style="width:25%;">
                    <span class="lbl">Número de Lista</span>
                    <span class="val">{{ $data->enrollment->list_number ?? '18' }}</span>
                </td>
                <td style="width:25%;">
                    <span class="lbl">Calendario / Jornada</span>
                    <span class="val">
                        {{ $data->academicYear->year ?? '2017' }} - {{ $data->enrollment->section->shift ?? 'Completa' }}
                    </span>
                </td>
            </tr>
            <tr>
                <td style="width:25%;">
                    <span class="lbl">Programa</span>
                    <span class="val">{{ strtoupper($data->enrollment->section->course->program ?? 'BÁSICA SECUNDARIA') }}</span>
                </td>
                <td style="width:25%;">
                    <span class="lbl">Grado</span>
                    <span class="val">{{ strtoupper($data->enrollment->section->course->name ?? 'SEXTO') }}</span>
                </td>
                <td style="width:25%;">
                    <span class="lbl">Grupo</span>
                    <span class="val">{{ $data->enrollment->section->name ?? '6-1' }}</span>
                </td>
                <td style="width:25%;">
                    <span class="lbl">Definición</span>
                    <span class="val">{{ (isset($data->reportType) && $data->reportType === 'FINAL') ? 'Final' : 'Final' }}</span>
                </td>
            </tr>
        </table>
    </div>

    {{-- ================================================================
     TABLA DE CALIFICACIONES
     ================================================================ --}}
    <table class="t-grades">
        <thead>
            <tr>
                <th rowspan="2" style="width:37%; text-align:left; padding-left:8px;">Asignaturas</th>
                <th colspan="4" style="width:24%;">Periodos</th>
                <th rowspan="2" style="width:6%;">Faltas</th>
                <th rowspan="2" style="width:33%; text-align:left; padding-left:8px;">Observaciones por Asignatura</th>
            </tr>
            <tr>
                <th style="width:6%;">Primer</th>
                <th style="width:6%;">Segundo</th>
                <th style="width:6%;">Tercer</th>
                <th style="width:6%;">Final</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data->grades as $grade)
            <tr>
                <td class="asig" style="padding-left:8px;">
                    {{ $grade->courseSubject->subject->name ?? 'Producción Agrícola' }}
                    <span class="prof">
                        Prof:
                        {{ $grade->courseSubject->academicAssignments->first()?->teacher?->user?->first_name ?? 'JHORMAN SNAYLER' }}
                        {{ $grade->courseSubject->academicAssignments->first()?->teacher?->user?->last_name ?? 'GONZALEZ OTERO' }}
                    </span>
                </td>
                <td class="tc">{{ $grade->period_1_score ?? '7.1' }}</td>
                <td class="tc">{{ $grade->period_2_score ?? '9.2' }}</td>
                <td class="tc">{{ $grade->period_3_score ?? '8.9' }}</td>
                <td class="final-note">{{ number_format($grade->final_average ?? 8.4, 1) }}</td>
                <td class="tc">{{ $grade->absences ?? 0 }}</td>
                <td class="obs-text" style="padding-left:8px;">{{ $grade->observation ?? '' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    {{-- ================================================================
     RESUMEN + ESCALA
     ================================================================ --}}
    <table class="t-metrics">
        <tr>
            <td style="width:52%; padding-right:5px;">
                <div class="summary-box">
                    <p>
                        <strong>Promedio:</strong> {{ number_format($data->finalResult->final_average ?? 9.03, 2) }}
                        &nbsp;|&nbsp;
                        <strong>Asignaturas:</strong> {{ count($data->grades ?? []) }}
                    </p>
                    <p><strong>Desempeño:</strong> {{ $data->finalResult->performance_level ?? 'Superior' }}</p>
                    <p>
                        <strong>Puesto del estudiante:</strong>
                        {{ $data->finalResult->ranking_position ?? '1' }}
                        entre {{ $data->totalStudentsInSection ?? '26' }} estudiantes.
                    </p>
                    <p>
                        <strong>Promedio del grupo:</strong> {{ number_format($data->finalResult->section_average ?? 7.56, 2) }}
                        &nbsp;|&nbsp;
                        <strong>Desempeño General del Grupo:</strong> {{ $data->finalResult->section_performance ?? 'Básico' }}
                    </p>
                </div>
            </td>
            <td style="width:48%; padding-left:5px;">
                <div class="escala-box">
                    @if(isset($data->gradingSystem) && $data->gradingSystem->gradingScales->isNotEmpty())
                    @foreach($data->gradingSystem->gradingScales as $scale)
                    <p>
                        <strong>{{ number_format($scale->min_score, 2) }} - {{ number_format($scale->max_score, 2) }}</strong>
                        {{ $scale->name }}
                    </p>
                    @endforeach
                    @else
                    <p><strong>9.00 - 10.00</strong> Superior &nbsp;|&nbsp; <strong>8.00 - 8.99</strong> Alto</p>
                    <p><strong>6.00 - 7.99</strong> Básico &nbsp;|&nbsp; <strong>1.00 - 5.99</strong> Bajo</p>
                    @endif
                </div>
            </td>
        </tr>
    </table>

    {{-- Estado de promoción --}}
    <div class="promocion-status">
        {{ $data->finalResult->status ?? 'El estudiante es Promocionado de grado.' }}
    </div>


    {{-- ================================================================
     SECCIÓN INFERIOR FIJA
     ================================================================
     En DomPDF, position:fixed con bottom:0 se ancla al borde inferior
     del área de contenido (descontando el margin-bottom de @page).
     El margin-bottom de @page (2.10in) debe ser >= altura de esta sección.
     ================================================================ --}}
    <div class="bottom-section">
        <div class="bottom-section-inner">

            {{-- Observaciones generales --}}
            <span class="obs-label">Observaciones Generales</span>
            @if(!empty($data->general_observation))
            <p style="font-size:9px; color:#334155; margin-bottom:8px;">{{ $data->general_observation }}</p>
            @else
            <div class="obs-line"></div>
            <div class="obs-line" style="margin-bottom:8px;"></div>
            @endif

            {{-- Firmas --}}
            <table class="t-signs">
                <tr>
                    <td>
                        <div class="sign-wrap">
                            <div class="sign-line"></div>
                            <span class="sign-name">{{ $data->rector_name ?? 'John Jairo Menza Diaz' }}</span>
                            <span class="sign-role">Rector(a)</span>
                        </div>
                    </td>
                    <td>
                        <div class="sign-wrap">
                            <div class="sign-line"></div>
                            <span class="sign-name">{{ $data->director_name ?? 'ROSALBA COLLAZOS TAQUINAS' }}</span>
                            <span class="sign-role">Director(a) de Grupo</span>
                        </div>
                    </td>
                </tr>
            </table>

            {{-- Footer --}}
            <div class="footer">
                &copy; {{ date('Y') }} {{ $data->institution->name ?? 'Institución Educativa Chayuce Yat Juan Tama' }}.
                Todos los derechos reservados.<br>
                {{ $data->institution->address ?? 'Resguardo Indígena de Canoas, Vereda las vueltas.' }}
                @if(!empty($data->institution->nit)) | NIT {{ $data->institution->nit }} @endif
                @if(!empty($data->institution->phone)) | Celular {{ $data->institution->phone }} @endif
            </div>

        </div>
    </div>

</body>

</html>