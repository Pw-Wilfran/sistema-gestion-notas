<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Boletín de Notas - {{ $data->student->full_name }}</title>
    <style>
        @page {
            size: 8.5in 11in;
            margin: 0.25in 0.35in 1.20in 0.35in;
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
            max-width: 80px;
            max-height: 80px;
            border-radius: 25px;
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
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 0px;
            /* Reduced margin */
            color: #0f172a;
        }

        .header-info {
            font-size: 9px;
            /* Smaller info text */
            line-height: 1.0;
            /* Tighter line height */
            color: #1e293b;
        }

        .header-codes {
            text-align: center;
            font-size: 12px;
            font-weight: bold;
            margin-top: 0px;
            margin-bottom: 5px;
            color: #0f172a;
        }

        .student-card {
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            margin-bottom: 10px;
        }

        .t-student td {
            padding: 3px 5px;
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
            font-size: 6px;
            text-transform: uppercase;
            color: #94a3b8;
            font-weight: bold;
        }

        .val {
            font-size: 9px;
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
            font-size: 6px;
            border: 1px solid #cbd5e1;
            padding: 1px;
            text-align: center;
        }

        .t-grades td {
            border: 1px solid #e2e8f0;
            padding: 1px 2px;
            font-size: 7.5px;
        }

        .asig {
            font-weight: bold;
            color: #1e293b;
            font-size: 7px;
        }

        .prof {
            display: block;
            font-size: 5.5px;
            color: #64748b;
            font-weight: normal;
            margin-top: 0px;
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
            font-size: 6.5px;
        }

        .summary-box,
        .escala-box {
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            padding: 4px 6px;
            font-size: 7.5px;
        }

        .promocion-status {
            font-weight: bold;
            font-size: 9px;
            text-align: center;
            margin-top: 5px;
        }

        .bottom-section {
            position: fixed;
            bottom: 0;
            left: 0.35in;
            right: 0.35in;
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
            height: 15px;
        }

        .obs-general-text {
            font-size: 8px;
            min-height: 45px;
            line-height: 1.35;
            white-space: pre-line;
        }

        .t-signs {
            margin-top: 20px;
            margin-bottom: 6px;
        }

        .t-signs td {
            border: none;
            text-align: center;
            padding-top: 10px;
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
    <div
        style="text-align: center; font-size: 11px; font-weight: bold; text-transform: uppercase; margin-bottom: 2px; color: #0f172a; letter-spacing: 1px;">
        BOLETÍN DE NOTAS
    </div>
    <table class="header-table">
        <tr>
            <td class="header-logo">
                @if (!empty($data->logoBase64))
                    <img src="{{ $data->logoBase64 }}" alt="Logo">
                @else
                    <div style="width: 65px; height: 65px; background: #eee; border: 1px solid #ccc; text-align: center; line-height: 65px; font-size: 9px; color: #999; border-radius: 20px;">LOGO</div>
                @endif
            </td>
            <td class="header-text">
                <div class="header-title">
                    {{ $data->institution->name ?? 'INSTITUCIÓN EDUCATIVA' }}
                </div>
                <div class="header-info">
                    @if (!empty($data->institution->resolution))
                        Resolución Vigente No. {{ $data->institution->resolution }}, Naturaleza Oficial<br>
                    @endif
                    @php
                        $locParts = array_filter([
                            $data->institution->city ?? null,
                            !empty($data->institution->district) ? 'Resguardo ' . $data->institution->district : null,
                            !empty($data->institution->address) ? 'Vereda ' . $data->institution->address : null,
                        ]);
                    @endphp
                    @if (!empty($locParts))
                        {{ implode(', ', $locParts) }}<br>
                    @endif
                    NIT: {{ $data->institution->nit ?? 'N/A' }} &nbsp;&nbsp; DANE: {{ $data->institution->dane_code ?? 'N/A' }}
                    @if (!empty($data->institution->icfes_code))
                        &nbsp;&nbsp; ICFES: {{ $data->institution->icfes_code }}
                    @endif
                </div>
            </td>
            <td class="header-empty"></td>
        </tr>
    </table>

    <div class="header-codes">
        NIT: {{ $data->institution->nit ?? 'N/A' }} &nbsp;&nbsp;&nbsp; DANE: {{ $data->institution->dane_code ?? 'N/A' }}
        @if (!empty($data->institution->icfes_code))
            &nbsp;&nbsp;&nbsp; ICFES: {{ $data->institution->icfes_code }}
        @endif
    </div>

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
                        @if (!is_null($data->summary->ranking_position))
                            <p><strong>Puesto del estudiante:</strong> {{ $data->summary->ranking_position }} entre
                                {{ $data->summary->total_students }} estudiantes</p>
                        @endif
                    @elseif ($data->reportType->isPeriod() && !is_null($data->summary->ranking_position))
                        <p><strong>Puesto del estudiante:</strong> {{ $data->summary->ranking_position }} entre
                            {{ $data->summary->total_students }} estudiantes</p>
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

    @if ($data->reportType->isFinal())
        <div class="promocion-status"
            style="border: 1px solid #e2e8f0; border-radius: 5px; padding: 4px; margin-top: 5px; text-align: left;">
            <p style="text-align: center; font-size: 9px; margin-bottom: 3px;">
                {{ $data->summary->is_promoted ? 'EL ESTUDIANTE ES PROMOVIDO DE GRADO' : 'EL ESTUDIANTE NO ES PROMOVIDO' }}
            </p>
            <p style="font-size: 8px; font-weight: normal; margin-left: 10px;">
                <strong>Estado:</strong> {{ $data->summary->is_promoted ? 'Promocionado' : 'No Promocionado' }} <br>
                @if ($data->summary->is_promoted)
                    <strong>Grado siguiente:</strong> {{ $data->summary->next_grade_name }}
                @endif
            </p>
        </div>
    @endif

    <div class="bottom-section">
        <span class="obs-label">Observaciones Generales</span>
        @if (!empty($data->generalObservation))
            <div class="obs-general-text">{{ $data->generalObservation }}</div>
        @else
            <table class="t-obs-lines">
                <tr>
                    <td></td>
                </tr>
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

        <div
            style="text-align: center; font-size: 6.5px; color: #475569; margin-top: 3px; border-top: 1px solid #e2e8f0; padding-top: 5px;">
            @if (!empty($data->institution->address))
                {{ $data->institution->address }}<br>
            @endif
            NIT: {{ $data->institution->nit ?? 'N/A' }}
            @if (!empty($data->institution->phone))
                | Celular / Teléfono: {{ $data->institution->phone }}
            @endif
        </div>
    </div>
</body>

</html>
