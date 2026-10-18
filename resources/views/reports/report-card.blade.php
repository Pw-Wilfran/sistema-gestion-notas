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

        .header-wrapper {
            width: 100%;
            margin-bottom: 8px;
            padding-bottom: 10px;
        }

        .header-table {
            width: 100%;
        }

        .header-logo {
            width: 10%;
            text-align: left;
            vertical-align: middle;
            padding-right: 6px;
        }

        .header-logo img {
            max-width: 52px;
            max-height: 52px;
            border-radius: 3px;
        }

        .header-text {
            width: 80%;
            text-align: center;
            vertical-align: middle;
        }

        .header-empty {
            width: 10%;
        }

        .header-label {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 2.5px;
            color: #313233;
            margin-bottom: 1px;
        }

        .header-title {
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            line-height: 1.15;
            color: #0f172a;
            margin-bottom: 3px;
        }

        .header-line {
            font-size: 8px;
            color: #475569;
            line-height: 1.4;
            margin-bottom: 1px;
        }

        .header-line .sep {
            color: #cbd5e1;
            margin: 0 5px;
        }

        .header-codes {
            font-size: 7.8px;
            font-weight: bold;
            color: #334155;
            margin-top: 2px;
            letter-spacing: 0.2px;
        }

        .header-codes .sep {
            color: #94a3b8;
            margin: 0 6px;
        }

        .student-card {
            border: 1px solid #e2e8f0;
            border-radius: 5px;
            margin-bottom: 10px;
        }

        .t-student {
            table-layout: fixed;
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
            font-size: 9px;
        }

        .prof {
            display: block;
            font-size: 8px;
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

        .card-header-title {
            font-size: 8px;
            font-weight: bold;
            color: #0f172a;
            padding-bottom: 2px;
            margin-bottom: 3px;
            border-bottom: 1px solid #f1f5f9;
        }

        .promo-card {
            border: 1px solid #cbd5e1;
            background-color: #f1f5f9;
            border-radius: 5px;
            padding: 4px 6px;
            font-size: 7.5px;
            margin-top: 4px;
        }

        .promo-card .card-header-title {
            border-bottom: 1px solid #e2e8f0;
        }

        .summary-box-final {
            height: 112px;
        }

        .escala-box-final {
            height: 48px;
            overflow: hidden;
        }

        .promo-card-final {
            height: 50px;
            margin-top: 4px;
            overflow: hidden;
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

        .t-obs-lines {
            width: 100%;
            border-collapse: collapse;
            table-layout: fixed;
        }

        .t-obs-lines td {
            border-bottom: 1px solid #cbd5e1;
            height: 14px;
            max-height: 14px;
            vertical-align: bottom;
            padding-top: 4px;
            padding-bottom: 1px;
            padding-left: 2px;
            padding-right: 2px;
            font-size: 8px;
            font-style: italic;
            color: #1e293b;
            line-height: 1.15;
            overflow: hidden;
        }

        .obs-general-text {
            font-size: 9px;
            font-style: italic;
            color: #1e293b;
            line-height: 1.15;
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
    <div class="header-wrapper">
        <table class="header-table">
            <tr>
                <td class="header-logo">
                    @if (!empty($data->logoBase64))
                        <img src="{{ $data->logoBase64 }}" alt="Logo">
                    @endif
                </td>
                <td class="header-text">
                    <div class="header-label">Boletín de Notas</div>
                    <div class="header-title">{{ $data->institution->name ?? 'Institución Educativa' }}</div>

                    @php
                        $infoLine1Parts = array_filter([
                            !empty($data->institution->resolution) ? 'Res. ' . $data->institution->resolution : null,
                        ]);
                        $locParts = array_filter([
                            $data->institution->city ?? null,
                            $data->institution->district ?? null,
                            $data->institution->address ?? null,
                            $data->institution->department ?? null,
                        ]);
                        $codeParts = array_filter([
                            !empty($data->institution->nit) ? 'NIT: ' . $data->institution->nit : null,
                            !empty($data->institution->dane_code) ? 'DANE: ' . $data->institution->dane_code : null,
                            !empty($data->institution->icfes_code) ? 'ICFES: ' . $data->institution->icfes_code : null,
                        ]);
                    @endphp

                    @if (!empty($infoLine1Parts) || !empty($locParts))
                        <div class="header-line">
                            @if (!empty($infoLine1Parts))
                                {{ implode('', $infoLine1Parts) }}
                            @endif
                            @if (!empty($infoLine1Parts) && !empty($locParts))
                                <br>
                            @endif
                            @if (!empty($locParts))
                                {{ implode(', ', $locParts) }}
                            @endif
                        </div>
                    @endif

                    @if (!empty($codeParts))
                        <div class="header-codes">
                            @foreach ($codeParts as $i => $part)
                                @if ($i > 0)
                                    <span class="sep">|</span>
                                @endif{{ $part }}
                            @endforeach
                        </div>
                    @endif
                </td>
                <td class="header-empty"></td>
            </tr>
        </table>
    </div>

    <div class="student-card">
        <table class="t-student">
            <colgroup>
                <col style="width: 22%;">
                <col style="width: 12%;">
                <col style="width: 20%;">
                <col style="width: 23%;">
                <col style="width: 23%;">
            </colgroup>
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
                <td>
                    <span class="lbl">Tipo de Reporte</span>
                    <span class="val">{{ $data->reportType->value }}</span>
                </td>
            </tr>
            <tr>
                <td>
                    <span class="lbl">Grado</span>
                    <span class="val">{{ strtoupper($data->section->course_name) }}</span>
                </td>
                <td>
                    <span class="lbl">Grupo</span>
                    <span class="val">{{ $data->section->name }}</span>
                </td>
                <td>
                    <span class="lbl">Jornada</span>
                    <span
                        class="val">{{ is_object($data->section->shift) && method_exists($data->section->shift, 'label') ? $data->section->shift->label() : $data->section->shift?->value ?? $data->section->shift }}</span>
                </td>
                <td colspan="2">
                    <span class="lbl">Director de Grupo</span>
                    <span class="val">{{ $data->section->director_name }}</span>
                </td>
            </tr>
            @if (!empty($data->student->list_number) || !empty($data->section->academic_program))
                <tr>
                    <td colspan="3">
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
            @endforeach
            @if (!empty($data->discipline))
                <tr>
                    <td class="asig" style="padding-left:8px;">
                        {{ $data->discipline->name }}
                        <span class="prof">Director: {{ $data->discipline->teacherName }}</span>
                    </td>
                    @foreach ($data->periods as $period)
                        <td class="tc">
                            {{ isset($data->discipline->scores[$period->id]) && $data->discipline->scores[$period->id] !== null ? number_format($data->discipline->scores[$period->id], 1) : '—' }}
                        </td>
                    @endforeach

                    @if ($data->reportType->isFinal())
                        <td class="final-note">
                            @if ($data->discipline->finalScore !== null)
                                {{ number_format($data->discipline->finalScore, 1) }}
                            @else
                                <span style="font-size: 6.5px; font-weight: normal; color: #64748b;">Pendiente</span>
                            @endif
                        </td>
                    @endif

                    <td class="tc">—</td>
                    <td class="obs-text" style="padding-left:8px;">{{ $data->discipline->observation ?? '' }}</td>
                </tr>
            @endif
        </tbody>
    </table>

    @if ($data->reportType->isFinal())
        <table style="width:100%; border-collapse:collapse; table-layout:fixed;">
            <tr>
                <td style="width:50%; vertical-align:top; padding-right:5px;">
                    <div class="summary-box summary-box-final">
                        <div class="card-header-title">Resumen académico</div>
                        <p style="margin-bottom:2px;"><strong>Promedio:</strong> {{ number_format($data->summary->average, 2) }}</p>
                        <p style="margin-bottom:2px;"><strong>Número de asignaturas:</strong> {{ $data->summary->total_subjects }}</p>
                        <p style="margin-bottom:2px;"><strong>Desempeño:</strong> {{ $data->summary->performance }}</p>
                        @if (!is_null($data->summary->ranking_position))
                            <p style="margin-bottom:2px;"><strong>Puesto del estudiante:</strong> {{ $data->summary->ranking_position }} entre
                                {{ $data->summary->total_students }} estudiantes</p>
                        @endif
                        <p style="margin-bottom:2px;"><strong>Promedio del grupo:</strong> {{ number_format($data->summary->group_average, 2) }}</p>
                        <p style="margin-bottom:2px;"><strong>Desempeño general del grupo:</strong> {{ $data->summary->group_performance }}</p>
                    </div>
                </td>
                <td style="width:50%; vertical-align:top; padding-left:5px;">
                    <div class="escala-box escala-box-final">
                        <div class="card-header-title">ESCALA DE VALORACIÓN</div>
                        @php
                            $scales = $data->gradingScales->sortByDesc(fn($s) => (float) $s->min_score)->values();
                            $half = (int) ceil($scales->count() / 2);
                            $leftScales = $scales->slice(0, $half);
                            $rightScales = $scales->slice($half);
                        @endphp
                        <table style="width:100%; border-collapse:collapse;">
                            <tr>
                                <td style="width:50%; vertical-align:top;">
                                    @foreach ($leftScales as $scale)
                                        <p style="margin-bottom:1px;"><strong>{{ number_format($scale->min_score, 1) }} –
                                                {{ number_format($scale->max_score, 1) }}:</strong> {{ $scale->name }}</p>
                                    @endforeach
                                </td>
                                <td style="width:50%; vertical-align:top;">
                                    @foreach ($rightScales as $scale)
                                        <p style="margin-bottom:1px;"><strong>{{ number_format($scale->min_score, 1) }} –
                                                {{ number_format($scale->max_score, 1) }}:</strong> {{ $scale->name }}</p>
                                    @endforeach
                                </td>
                            </tr>
                        </table>
                    </div>

                    <div class="promo-card promo-card-final">
                        <div class="card-header-title">Resultado de promoción</div>
                        <p style="font-weight:bold; font-size:7.5px; margin-bottom:2px; color:#0f172a;">
                            {{ $data->summary->is_promoted ? 'EL ESTUDIANTE ES PROMOVIDO DE GRADO' : 'EL ESTUDIANTE NO ES PROMOVIDO' }}
                        </p>
                        @if ($data->summary->is_promoted)
                            <p style="margin-bottom:1px;"><strong>Grado siguiente:</strong> {{ $data->summary->next_grade_name }}</p>
                        @else
                            <p style="margin-bottom:1px;"><strong>Estado:</strong> No Promocionado</p>
                        @endif
                    </div>
                </td>
            </tr>
        </table>
    @else
        <table width="100%">
            <tr>
                <td style="width:50%; vertical-align:top; padding-right:10px;">
                    <div class="summary-box">
                        <p><strong>Promedio:</strong> {{ number_format($data->summary->average, 2) }}</p>
                        <p><strong>Número de asignaturas:</strong> {{ $data->summary->total_subjects }}</p>
                        <p><strong>Desempeño:</strong> {{ $data->summary->performance }}</p>
                        @if (!is_null($data->summary->ranking_position))
                            <p><strong>Puesto del estudiante:</strong> {{ $data->summary->ranking_position }} de
                                {{ $data->summary->ranking_total }}</p>
                        @endif
                        <p><strong>Promedio del grupo:</strong> {{ number_format($data->summary->group_average, 2) }}</p>
                        <p><strong>Desempeño general del grupo:</strong> {{ $data->summary->group_performance }}</p>
                    </div>
                </td>
                <td style="width:50%; vertical-align:top;">
                    <div class="escala-box">
                        @foreach ($data->gradingScales->sortByDesc(fn($s) => (float) $s->min_score) as $scale)
                            <p><strong>{{ number_format($scale->min_score, 1) }} -
                                    {{ number_format($scale->max_score, 1) }}</strong>: {{ $scale->name }}</p>
                        @endforeach
                    </div>
                </td>
            </tr>
        </table>
    @endif

    <div class="bottom-section">
        <span class="obs-label">Observaciones Generales</span>
        @php
            $obsText = trim($data->generalObservation ?? '');
            $obsLines = ['', '', ''];
            if ($obsText !== '') {
                $rawLines = preg_split('/\r\n|\r|\n/', $obsText);
                $formattedLines = [];
                foreach ($rawLines as $rawLine) {
                    $rawTrimmed = trim($rawLine);
                    if ($rawTrimmed === '') {
                        $formattedLines[] = '';
                        continue;
                    }
                    $wrapped = explode("\n", wordwrap($rawTrimmed, 165, "\n", false));
                    foreach ($wrapped as $wLine) {
                        if (count($formattedLines) < 3) {
                            $formattedLines[] = trim($wLine);
                        }
                    }
                }
                for ($i = 0; $i < 3; $i++) {
                    $obsLines[$i] = $formattedLines[$i] ?? '';
                }
            }
        @endphp
        <table class="t-obs-lines">
            <tr>
                <td>@if(!empty($obsLines[0]))<span class="obs-general-text">{{ $obsLines[0] }}</span>@endif</td>
            </tr>
            <tr>
                <td>@if(!empty($obsLines[1]))<span class="obs-general-text">{{ $obsLines[1] }}</span>@endif</td>
            </tr>
            <tr>
                <td>@if(!empty($obsLines[2]))<span class="obs-general-text">{{ $obsLines[2] }}</span>@endif</td>
            </tr>
        </table>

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
            style="text-align: center; font-size: 6.8px; color: #475569; margin-top: 3px; padding-top: 4px; line-height: 1.35;">
            @php
                $footLine1 = array_values(
                    array_filter([$data->institution->address ?? null, $data->institution->district ?? null]),
                );
                $footLine2 = array_values(
                    array_filter([
                        !empty($data->institution->phone) ? 'Tel: ' . $data->institution->phone : null,
                        !empty($data->institution->nit) ? 'NIT: ' . $data->institution->nit : null,
                    ]),
                );
            @endphp
            @if (!empty($footLine1))
                <div>
                    @foreach ($footLine1 as $i => $item)
                        @if ($i > 0)
                            <span style="color: #cbd5e1; margin: 0 4px;">•</span>
                        @endif
                        <span>{{ $item }}</span>
                    @endforeach
                </div>
            @endif
            @if (!empty($footLine2))
                <div style="font-size: 6.3px; color: #64748b; margin-top: 1px;">
                    @foreach ($footLine2 as $i => $item)
                        @if ($i > 0)
                            <span style="color: #cbd5e1; margin: 0 4px;">|</span>
                        @endif
                        <span>{{ $item }}</span>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</body>

</html>
