<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Boletín de Notas - {{ $data->student->full_name }}</title>
    <style>
        @page {
            size: letter portrait;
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

        .t-header {
            margin-bottom: 10px;
        }

        .logo-cell {
            width: 56px;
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
            text-transform: uppercase;
            margin-bottom: 2px;
        }

        .title-cell h2 {
            font-size: 9px;
            color: #475569;
            margin-bottom: 2px;
        }

        .title-cell p {
            font-size: 8px;
            color: #64748b;
        }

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
        }

        .val {
            font-size: 10px;
            font-weight: bold;
            color: #334155;
        }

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
            padding: 4px;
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
        }

        .obs-text {
            font-style: italic;
            color: #475569;
            font-size: 8px;
        }

        .summary-box,
        .escala-box {
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            padding: 7px 9px;
            font-size: 8.5px;
        }

        .promocion-status {
            font-weight: bold;
            font-size: 10px;
            text-align: center;
            margin-top: 8px;
        }

        .bottom-section {
            position: fixed;
            bottom: 0;
            left: 0.42in;
            right: 0.42in;
        }

        .obs-label {
            display: block;
            font-size: 7.5px;
            text-transform: uppercase;
            font-weight: bold;
            margin-bottom: 4px;
        }

        .t-obs-lines td {
            border-bottom: 1px solid #cbd5e1;
            height: 16px;
        }

        .t-signs {
            margin-top: 5px;
            margin-bottom: 8px;
        }

        .t-signs td {
            border: none;
            text-align: center;
            padding-top: 20px;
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
        }

        .sign-role {
            display: block;
            font-size: 7.5px;
            color: #64748b;
        }

        .footer {
            text-align: center;
            font-size: 7.5px;
            color: #94a3b8;
            border-top: 1px solid #f1f5f9;
        }
    </style>
</head>

<body>
    <table class="t-header">
        <tr>
            <td class="logo-cell">
                @if ($data->logoBase64)
                    <img src="{{ $data->logoBase64 }}" class="logo-img">
                @else
                    <div class="logo-placeholder"></div>
                @endif
            </td>
            <td class="title-cell">
                <div style="font-size: 11px; font-weight: bold; margin-bottom: 3px;">BOLETÍN DE NOTAS</div>
                <h1>{{ $data->institution->name }}</h1>
                <p style="line-height: 1.4;">
                    <strong>DANE:</strong> {{ $data->institution->dane_code }} | 
                    <strong>Resolución vigente:</strong> {{ $data->institution->resolution ?? 'N.º 01108 de febrero 17 de 2010' }}<br>
                    <strong>Naturaleza:</strong> Oficial | 
                    <strong>Municipio:</strong> {{ $data->institution->city ?? 'Santander de Quilichao' }}<br>
                    <strong>Resguardo:</strong> {{ $data->institution->district ?? 'Indígena de Canoas' }} | 
                    <strong>Vereda:</strong> {{ $data->institution->address ?? 'Las vueltas' }}<br>
                    <strong>NIT:</strong> {{ $data->institution->nit }} | 
                    <strong>Celular:</strong> {{ $data->institution->phone }}
                </p>
            </td>
        </tr>
    </table>

    <div class="student-card">
        <table class="t-student">
            <tr>
                <td colspan="2">
                    <span class="lbl">Estudiante</span>
                    <span class="val">{{ $data->student->full_name }}</span>
                </td>
                <td>
                    <span class="lbl">Documento</span>
                    <span class="val">{{ $data->student->document }}</span>
                </td>
                <td>
                    <span class="lbl">Calendario</span>
                    <span class="val">{{ $data->academicYear->year }}</span>
                </td>
            </tr>
            <tr>
                <td>
                    <span class="lbl">Grado</span>
                    <span class="val">{{ strtoupper($data->section->course_name) }}</span>
                </td>
                <td>
                    <span class="lbl">Grupo / Jornada</span>
                    <span class="val">{{ $data->section->name }} / {{ $data->section->shift }}</span>
                </td>
                <td>
                    <span class="lbl">Tipo de Reporte</span>
                    <span class="val">{{ $data->reportType->value }}</span>
                </td>
                <td>
                    <span class="lbl">Director de Grupo</span>
                    <span class="val">{{ $data->section->director_name }}</span>
                </td>
            </tr>
            @if (!empty($data->student->list_number) || !empty($data->section->academic_program))
                <tr>
                    <td colspan="2">
                        <span class="lbl">Programa</span>
                        <span class="val">{{ $data->section->academic_program ?? 'N/A' }}</span>
                    </td>
                    <td colspan="2">
                        <span class="lbl">Número de Lista</span>
                        <span class="val">{{ $data->student->list_number ?? 'N/A' }}</span>
                    </td>
                </tr>
            @endif
        </table>
    </div>

    <table class="t-grades">
        <thead>
            <tr>
                <th rowspan="2" style="width:35%; text-align:left; padding-left:8px;">Asignaturas</th>
                <th colspan="{{ count($data->periods) }}">Periodos</th>
                @if ($data->reportType->isFinal())
                    <th rowspan="2" style="width:8%;">Definitiva</th>
                @endif
                <th rowspan="2" style="width:6%;">Faltas</th>
                <th rowspan="2" style="width:30%; text-align:left; padding-left:8px;">Observaciones</th>
            </tr>
            <tr>
                @foreach ($data->periods as $period)
                    <th style="width:6%;">{{ $period->name }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @foreach ($data->subjects as $row)
                <tr>
                    <td class="asig" style="padding-left:8px;">
                        {{ $row->subjectName }}
                        <span class="prof">Prof: {{ $row->teacherName }}</span>
                    </td>
                    @foreach ($data->periods as $period)
                        <td class="tc">
                            {{ isset($row->scores[$period->id]) ? number_format($row->scores[$period->id], 1) : '-' }}
                        </td>
                    @endforeach

                    @if ($data->reportType->isFinal())
                        <td class="final-note">{{ number_format($row->finalScore, 1) }}</td>
                    @endif

                    <td class="tc">{{ $row->absences }}</td>
                    <td class="obs-text" style="padding-left:8px;">{{ $row->observation }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table width="100%">
        <tr>
            <td style="width:50%; vertical-align:top; padding-right:10px;">
                <div class="summary-box">
                    <p><strong>Promedio:</strong> {{ number_format($data->summary->average, 2) }}</p>
                    <p><strong>Número de asignaturas:</strong> {{ $data->summary->total_subjects }}</p>
                    <p><strong>Desempeño:</strong> {{ $data->summary->performance }}</p>
                    @if ($data->reportType->isFinal())
                        <p><strong>Puesto del estudiante:</strong> {{ $data->summary->ranking_position }} entre {{ $data->summary->total_students }} estudiantes</p>
                    @endif
                    <p><strong>Promedio del grupo:</strong> {{ number_format($data->summary->group_average, 2) }}</p>
                    <p><strong>Desempeño general del grupo:</strong> {{ $data->summary->group_performance }}</p>
                    
                    @if ($data->reportType->isFinal())
                        <p><strong>Estado Final:</strong> {{ $data->summary->status }}</p>
                    @endif
                </div>
            </td>
            <td style="width:50%; vertical-align:top;">
                <div class="escala-box">
                    @foreach ($data->gradingScales as $scale)
                        <p><strong>{{ number_format($scale->min_score, 1) }} -
                                {{ number_format($scale->max_score, 1) }}</strong>: {{ $scale->name }}</p>
                    @endforeach
                </div>
            </td>
        </tr>
    </table>

    @if($data->reportType->isFinal())
        <div class="promocion-status" style="border: 1px solid #e2e8f0; border-radius: 5px; padding: 8px; margin-top: 10px; text-align: left;">
            <p style="text-align: center; font-size: 10px; margin-bottom: 5px;">
                {{ $data->summary->is_promoted ? 'EL ESTUDIANTE ES PROMOVIDO DE GRADO' : 'EL ESTUDIANTE NO ES PROMOVIDO' }}
            </p>
            <p style="font-size: 9px; font-weight: normal; margin-left: 10px;">
                <strong>Estado:</strong> {{ $data->summary->is_promoted ? 'Promocionado' : 'No Promocionado' }} <br>
                @if($data->summary->is_promoted)
                    <strong>Grado siguiente:</strong> {{ $data->summary->next_grade_name }}
                @endif
            </p>
        </div>
    @endif

    <div class="bottom-section">
        <span class="obs-label">Observaciones Generales</span>
        @if (!empty($data->generalObservation))
            <p style="font-size:9px; min-height:32px;">{{ $data->generalObservation }}</p>
        @else
            <table class="t-obs-lines">
                <tr>
                    <td></td>
                </tr>
                <tr>
                    <td></td>
                </tr>
            </table>
        @endif

        <table class="t-signs">
            <tr>
                <td>
                    <div class="sign-wrap">
                        <div class="sign-line"></div>
                        <span class="sign-name">{{ $data->institution->rector_name }}</span>
                        <span class="sign-role">Rector(a)</span>
                    </div>
                </td>
                <td>
                    <div class="sign-wrap">
                        <div class="sign-line"></div>
                        <span class="sign-name">{{ $data->section->director_name }}</span>
                        <span class="sign-role">Director de Grupo</span>
                    </div>
                </td>
            </tr>
        </table>
        
        <div style="text-align: center; font-size: 7.5px; color: #475569; margin-top: 10px; border-top: 1px solid #e2e8f0; padding-top: 5px;">
            {{ $data->institution->district ?? 'Resguardo Indígena de Canoas' }}<br>
            {{ $data->institution->address ?? 'Vereda Las vueltas' }}<br>
            NIT: {{ $data->institution->nit }} | Celular: {{ $data->institution->phone }}
        </div>
    </div>
</body>

</html>
