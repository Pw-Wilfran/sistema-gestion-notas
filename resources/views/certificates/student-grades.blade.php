<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Certificado de Notas</title>
    <style>
        @page {
            size: letter portrait;
            margin: 20px 32px 18px 32px;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 8pt;
            line-height: 1.18;
            color: #111;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 18px;
        }

        .header-logo {
            width: 55px;
            vertical-align: middle;
            text-align: left;
        }

        .header-logo img {
            max-width: 50px;
            max-height: 50px;
            border-radius: 6px;
        }

        .logo-placeholder {
            width: 48px;
            height: 48px;
            background: #f0f0f0;
            border: 1px solid #ccc;
            text-align: center;
            line-height: 48px;
            font-size: 8pt;
            color: #888;
            border-radius: 4px;
        }

        .header-text {
            text-align: center;
            vertical-align: middle;
            padding: 0 8px;
        }

        .header-empty {
            width: 55px;
        }

        .header-title {
            font-size: 11pt;
            font-weight: bold;
            text-transform: uppercase;
            line-height: 1.15;
            margin-bottom: 2px;
            color: #000;
        }

        .header-info {
            font-size: 7.2pt;
            line-height: 1.15;
            color: #222;
        }

        .center {
            text-align: center;
        }

        .content {
            margin-top: 8px;
            text-align: justify;
            font-size: 9.5pt;
            line-height: 1.18;
        }

        .content p {
            margin: 0 0 4px 0;
        }

        .certifican-title {
            text-align: center;
            font-size: 11.5pt;
            font-weight: bold;
            margin: 12px 0;
            letter-spacing: 1px;
            color: #000;
        }

        .grades-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
            margin-bottom: 15px;
            font-size: 9pt;
        }

        .grades-table th {
            border-top: 1px solid #000;
            border-bottom: 1px solid #000;
            font-weight: bold;
            padding: 4px 6px;
            text-align: left;
            background-color: #f8f9fa;
        }

        .grades-table td {
            border-bottom: 1px dotted #ccc;
            padding: 2.2px 6px;
            text-align: left;
            vertical-align: middle;
        }

        .grades-table .area-row td {
            font-weight: bold;
            font-size: 8pt;
            text-transform: uppercase;
            background-color: #f2f3f5;
            border-bottom: 1px solid #ddd;
            padding: 2.8px 6px;
            color: #111;
        }

        .grades-table .subject-row td.subject-name {
            padding-left: 10px;
        }

        .grades-table .center-col {
            text-align: center;
        }

        .grades-table .discipline-row td {
            font-weight: bold;
            border-top: 1px solid #111;
            border-bottom: 1px solid #111;
            background-color: #fbfbfb;
            padding: 2.2px 4px;
        }

        .closing-block {
            page-break-inside: avoid;
            margin-top: 6px;
        }

        .expedition-date {
            padding-top: 6px;
            font-size: 9.4pt;
            line-height: 1.15;
            text-align: justify;
        }

        .signatures-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 12px;
        }

        .signatures-table td {
            width: 50%;
            vertical-align: top;
            text-align: left;
        }

        .signatures-table .sign-line {
            border-top: 1px solid #000;
            width: 78%;
            margin-top: 22px;
            padding-top: 2px;
            font-size: 9.4pt;
            line-height: 1.15;
        }

        .footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            width: 100%;
            text-align: center;
            font-size: 6.6pt;
            color: #444;
            border-top: 1px solid #ccc;
            padding-top: 2px;
            line-height: 1.1;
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
                    <div class="logo-placeholder">LOGO</div>
                @endif
            </td>
            <td class="header-text">
                @php
                    $institutionName = !empty($institution->name) ? $institution->name : ($institution->name ?? 'INSTITUCIÓN EDUCATIVA');
                    $rawResolution = trim($institution->resolution ?? '');
                    $headerResolution = null;
                    $paragraphResolution = null;
                    if (!empty($rawResolution)) {
                        if (preg_match('/^resoluci[oó]n(\s+vigente)?/iu', $rawResolution)) {
                            $headerResolution = $rawResolution;
                            $paragraphResolution = 'según ' . $rawResolution;
                        } else {
                            $headerResolution = 'Resolución Vigente ' . $rawResolution;
                            $paragraphResolution = 'según Resolución vigente ' . $rawResolution;
                        }
                    }

                    $headerLine1Parts = array_filter([
                        $headerResolution,
                        !empty($institution->nature) ? $institution->nature : null,
                    ]);

                    $rawAddress = trim($institution->address ?? '');
                    $rawDistrict = trim($institution->district ?? '');
                    $rawCity = trim($institution->city ?? '');
                    $rawDept = trim($institution->department ?? '');

                    $headerLocParts = [];
                    if (!empty($rawAddress)) {
                        $headerLocParts[] = $rawAddress;
                    }
                    if (!empty($rawDistrict) && (empty($rawAddress) || !str_contains(mb_strtolower($rawAddress), mb_strtolower($rawDistrict)))) {
                        $headerLocParts[] = $rawDistrict;
                    }
                    if (!empty($rawCity) && (empty($rawAddress) || !str_contains(mb_strtolower($rawAddress), mb_strtolower($rawCity)))) {
                        $headerLocParts[] = $rawCity;
                    }
                    if (!empty($rawDept) && (empty($rawAddress) || !str_contains(mb_strtolower($rawAddress), mb_strtolower($rawDept)))) {
                        $headerLocParts[] = $rawDept;
                    }
                @endphp
                <div class="header-title">
                    {{ $institutionName }}
                </div>
                <div class="header-info">
                    @if(!empty($headerLine1Parts))
                        {{ implode(', ', $headerLine1Parts) }}<br>
                    @endif
                    @if(!empty($headerLocParts))
                        {{ implode(', ', $headerLocParts) }}<br>
                    @endif
                    NIT: {{ $institution->nit ?? 'N/A' }} &nbsp;&nbsp; DANE: {{ $institution->dane_code ?? 'N/A' }} &nbsp;&nbsp; ICFES: {{ $institution->icfes_code ?? 'N/A' }}
                </div>
            </td>
            <td class="header-empty"></td>
        </tr>
    </table>

    <div class="content">
        @php
            $paragraphInstitutionName = !empty($institution->official_name) ? $institution->official_name : ($institution->name ?? 'INSTITUCIÓN EDUCATIVA');

            $locIntroParts = [];
            if (!empty($institution->district)) {
                $locIntroParts[] = $institution->district;
            }
            if (!empty($institution->city)) {
                $cityPart = 'Municipio de ' . $institution->city;
                if (!empty($institution->department)) {
                    $cityPart .= ' (' . $institution->department . ')';
                }
                $locIntroParts[] = $cityPart;
            } elseif (!empty($institution->department)) {
                $locIntroParts[] = 'Departamento de ' . $institution->department;
            }
            $introLocation = !empty($locIntroParts) ? implode(', ', $locIntroParts) : '';

            $shiftLabel = is_object($section->shift) && method_exists($section->shift, 'shortLabel')
                ? $section->shift->shortLabel()
                : ($section->shift?->value ?? ($section->shift ?? null));
        @endphp
        <p>
            Los suscritos Rector(a) y secretaria(o) del
            <strong class="uppercase">{{ $paragraphInstitutionName }}</strong>@if(!empty($introLocation)), con sede en {{ $introLocation }}@endif,
            @if(!empty($institution->nature)){{ $institution->nature }}, @endif
            @if(!empty($shiftLabel))Jornada {{ $shiftLabel }}, @endif
            con aprobación nivel de {{ $course->academic_stage?->label() ?? 'Educación Básica Secundaria' }}@if(!empty($paragraphResolution)) {{ $paragraphResolution }}@endif.
        </p>

        <div class="certifican-title">CERTIFICAN:</div>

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
                <th style="width: 63%;">ÁREA / ASIGNATURA</th>
                <th class="center-col" style="width: 10%;">I.H</th>
                <th style="width: 27%;">VALORACIÓN</th>
            </tr>
        </thead>
        <tbody>
            @foreach($areas as $areaData)
                <tr class="area-row">
                    <td colspan="3">{{ $areaData['area'] ? $areaData['area']->name : 'ÁREA GENERAL' }}</td>
                </tr>
                @foreach($areaData['subjects'] as $subjectData)
                    <tr class="subject-row">
                        <td class="subject-name">{{ $subjectData['subject']->name }}</td>
                        <td class="center-col">{{ $subjectData['courseSubject']->weekly_hours ?? '-' }}</td>
                        <td>
                            @php
                                $finalAvg = $subjectData['final_average'] ?? ($subjectData['result']->final_average ?? null);
                                $scaleObj = $subjectData['result']->gradingScale ?? null;
                                $scaleName = $subjectData['scale_name'] ?? ($scaleObj ? $scaleObj->name : null);
                            @endphp
                            @if($finalAvg !== null && !empty($scaleName))
                                {{ number_format($finalAvg, 1) }} - {{ $scaleName }}
                            @elseif(!empty($scaleName))
                                {{ $scaleName }}
                            @elseif($finalAvg !== null)
                                {{ number_format($finalAvg, 1) }}
                            @else
                                -
                            @endif
                        </td>
                    </tr>
                @endforeach
            @endforeach
            <tr class="discipline-row">
                <td>COMPORTAMIENTO Y DISCIPLINA</td>
                <td class="center-col">-</td>
                <td>
                    @if(!empty($disciplineData) && $disciplineData['score'] !== null)
                        @if(!empty($disciplineData['scale_name']))
                            {{ $disciplineData['formatted'] }} - {{ $disciplineData['scale_name'] }}
                        @else
                            {{ $disciplineData['formatted'] }}
                        @endif
                    @elseif(!empty($disciplineData) && !empty($disciplineData['formatted']) && $disciplineData['formatted'] === 'Pendiente')
                        Pendiente
                    @elseif(!empty($disciplineResult) && $disciplineResult->score !== null)
                        {{ number_format($disciplineResult->score, 1) }}
                    @else
                        -
                    @endif
                </td>
            </tr>
        </tbody>
    </table>

    <div class="closing-block">
        @php
            $expeditionLocation = '';
            if (!empty($institution->city) && !empty($institution->department)) {
                $expeditionLocation = 'en el Municipio de ' . $institution->city . ' (' . $institution->department . ') ';
            } elseif (!empty($institution->city)) {
                $expeditionLocation = 'en el Municipio de ' . $institution->city . ' ';
            } elseif (!empty($institution->department)) {
                $expeditionLocation = 'en el Departamento de ' . $institution->department . ' ';
            }
        @endphp
        <div class="expedition-date">
            Se expide {{ $expeditionLocation }}a los
            ({{ $date->day }}) días del mes de {{ $date->translatedFormat('F') }} del año {{ $date->year }}.
        </div>

        <table class="signatures-table">
            <tr>
                <td>
                    <div class="sign-line">
                        <strong class="uppercase">{{ $institution->rector_name ?? 'EL RECTOR' }}</strong><br>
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
        @php
            $footerLocParts = [];
            if (!empty($rawAddress)) {
                $footerLocParts[] = $rawAddress;
            }
            if (!empty($rawDistrict) && (empty($rawAddress) || !str_contains(mb_strtolower($rawAddress), mb_strtolower($rawDistrict)))) {
                $footerLocParts[] = $rawDistrict;
            }
            if (!empty($rawCity) && (empty($rawAddress) || !str_contains(mb_strtolower($rawAddress), mb_strtolower($rawCity)))) {
                $footerLocParts[] = $rawCity;
            }
            if (!empty($rawDept) && (empty($rawAddress) || !str_contains(mb_strtolower($rawAddress), mb_strtolower($rawDept)))) {
                $footerLocParts[] = $rawDept;
            }

            $contactParts = array_filter([
                !empty($institution->email) ? 'Correo: ' . $institution->email : null,
                !empty($institution->phone) ? 'Celular: ' . $institution->phone : null,
            ]);
        @endphp
        @if(!empty($footerLocParts))
            <div>{{ implode(', ', $footerLocParts) }}</div>
        @endif
        @if(!empty($contactParts))
            <div>{!! implode('&nbsp;&nbsp;|&nbsp;&nbsp;', $contactParts) !!}</div>
        @endif
    </div>

</body>
</html>
