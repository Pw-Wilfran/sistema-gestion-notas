<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <title>Certificado de Matrícula</title>
    <style>
        @page {
            margin: 28px 45px 32px 45px;
        }

        body {
            font-family: Arial, sans-serif;
            font-size: 12.5px;
            line-height: 1.55;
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
            margin-bottom: 0px;
            /* Reduced margin */
        }

        .header-info {
            font-size: 10px;
            /* Smaller info text */
            line-height: 1.1;
            /* Tighter line height */
        }

        .header-codes {
            text-align: center;
            font-size: 13px;
            /* Medium sized bottom codes */
            font-weight: bold;
            margin-top: 0px;
            /* Reduced margin */
            margin-bottom: 20px;
        }

        .center {
            text-align: center;
        }

        .content {
            margin-top: 20px;
            text-align: justify;
        }

        .signature {
            margin-top: 35px;
            text-align: center;
            page-break-inside: avoid;
        }

        .footer {
            position: fixed;
            bottom: -12px;
            left: 0;
            right: 0;
            width: 100%;
            text-align: center;
            font-size: 8.5px;
            line-height: 1.25;
            color: #444;
            border-top: 1px solid #ccc;
            padding-top: 4px;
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
                @if (!empty($logoBase64))
                    <img src="{{ $logoBase64 }}" alt="Logo">
                @else
                    <div
                        style="width: 80px; height: 80px; background: #eee; border: 1px solid #ccc; text-align: center; line-height: 80px; font-size: 10px; color: #999;">
                        LOGO</div>
                @endif
            </td>
            <td class="header-text">
                @php
                    $institutionName = !empty($institution->name) ? $institution->name : 'INSTITUCIÓN EDUCATIVA';
                    $rawResolution = trim($institution->resolution ?? '');
                    $headerResolution = null;
                    if (!empty($rawResolution)) {
                        if (preg_match('/^resoluci[oó]n(\s+vigente)?/iu', $rawResolution)) {
                            $headerResolution = $rawResolution;
                        } else {
                            $headerResolution = 'Resolución Vigente ' . $rawResolution;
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

                    $headerCodeParts = array_filter([
                        !empty($institution->nit) ? 'NIT: ' . $institution->nit : null,
                        !empty($institution->dane_code) ? 'DANE: ' . $institution->dane_code : null,
                        !empty($institution->icfes_code) ? 'ICFES: ' . $institution->icfes_code : null,
                    ]);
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
                    @if(!empty($headerCodeParts))
                        {!! implode('&nbsp;&nbsp;&nbsp;&nbsp;', $headerCodeParts) !!}
                    @endif
                </div>
            </td>
            <td class="header-empty"></td>
        </tr>
    </table>

    <div class="content">
        @php
            $rectorName = trim($institution->rector_name ?? '');
            $rectorDisplay = $rectorName !== '' ? mb_strtoupper($rectorName) : '__________________________________________';

            $academicStageLabel = null;
            if ($course->academic_stage instanceof \App\Enums\AcademicStage) {
                $academicStageLabel = $course->academic_stage->label();
            } elseif (is_string($course->academic_stage) && !empty($course->academic_stage)) {
                $academicStageLabel = \App\Enums\AcademicStage::tryFrom($course->academic_stage)?->label() ?? $course->academic_stage;
            }

            $jornadaLabel = is_object($section->shift) && method_exists($section->shift, 'shortLabel')
                ? $section->shift->shortLabel()
                : ($section->shift?->value ?? ($section->shift ?? 'Completa'));

            $city = trim($institution->city ?? '');
            $department = trim($institution->department ?? '');
            if ($city !== '' && $department !== '') {
                $location = "{$city}, {$department}";
            } elseif ($city !== '') {
                $location = "{$city}, ____________________";
            } elseif ($department !== '') {
                $location = "____________________, {$department}";
            } else {
                $location = "____________________, ____________________";
            }
        @endphp

        <p style="margin-bottom: 14px;">
            El suscrito rector del {{ $institution->official_name ?? 'esta institución educativa' }}, <strong>{{ $rectorDisplay }}</strong>, identificado con cédula de ciudadanía (C.C) número __________________________,
        </p>

        <h2 class="center" style="margin: 14px 0 16px 0;">CERTIFICA:</h2>

        <p style="margin-bottom: 12px;">
            Que el(la) estudiante <strong class="uppercase">{{ $student->user->first_name }} {{ $student->user->last_name }}</strong>, identificado(a) con documento de identidad número <strong>{{ $student->document }}</strong>, se encuentra debidamente matriculado(a) en el grado <strong>{{ $course->name }}</strong> ({{ $section->name }}), de esta institución educativa{{ $academicStageLabel ? ', correspondiente al nivel de ' . $academicStageLabel : '' }}, durante el año lectivo <strong>{{ $year->year }}</strong>.
        </p>

        <p style="margin-bottom: 6px;">
            @if(!empty($institution->nature))
                La institución es de carácter {{ strtolower($institution->nature) }},
            @else
                La institución educativa ofrece
            @endif
            jornada {{ $jornadaLabel }}.
        </p>

        <p style="margin-top: 6px; margin-bottom: 14px; line-height: 1.8;">
            <strong>Horario:</strong> __________________________________________________<br>
            <strong>Intensidad horaria semanal:</strong> __________ horas.
        </p>

        <p style="margin-bottom: 14px;">
            La presente certificación se expide en {{ $location }}, a los <strong>{{ $date->day }}</strong> días del mes de <strong>{{ $date->locale('es')->translatedFormat('F') }}</strong> del año <strong>{{ $date->year }}</strong>, a solicitud del interesado.
        </p>
    </div>

    <div class="signature">
        __________________________________________<br>
        @if($rectorName !== '')
            <strong>{{ $rectorName }}</strong><br>
        @endif
        Rector(a)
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
