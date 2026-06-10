<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Boletín de Notas</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            margin: 20px;
        }
        .header {
            text-align: center;
            margin-bottom: 30px;
        }
        .institution-name {
            font-size: 18px;
            font-weight: bold;
        }
        .student-info {
            margin-bottom: 20px;
        }
        .table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        .table th, .table td {
            border: 1px solid #000;
            padding: 8px;
            text-align: left;
        }
        .table th {
            background-color: #f0f0f0;
        }
        .signatures {
            margin-top: 50px;
            display: flex;
            justify-content: space-around;
        }
        .signature-block {
            text-align: center;
        }
        .signature-line {
            border-top: 1px solid #000;
            width: 150px;
            margin: 0 auto 5px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="institution-name">{{ $data->institution->name }}</div>
        <div>{{ $data->institution->address }}, {{ $data->institution->city }}</div>
        <div>Teléfono: {{ $data->institution->phone }}</div>
        <div>DANE: {{ $data->institution->dane_code }}</div>
        <hr>
        <h2>BOLETÍN DE NOTAS - {{ strtoupper($data->reportType) }}</h2>
        @if($data->period)
            <h3>{{ $data->period->name }}</h3>
        @endif
    </div>

    <div class="student-info">
        <p><strong>Estudiante:</strong> {{ $data->enrollment->student->user->first_name }} {{ $data->enrollment->student->user->last_name }}</p>
        <p><strong>Grado:</strong> {{ $data->enrollment->section->course->name }}</p>
        <p><strong>Sección:</strong> {{ $data->enrollment->section->name }}</p>
        <p><strong>No. Lista:</strong> {{ $data->enrollment->list_number }}</p>
    </div>

    <table class="table">
        <thead>
            <tr>
                <th>Materia</th>
                <th>Nota</th>
                <th>Desempeño</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data->grades as $grade)
                <tr>
                    <td>{{ $grade->courseSubject->subject->name }}</td>
                    <td>{{ number_format($grade->subject_average ?? $grade->final_average, 2) }}</td>
                    <td>{{ $grade->performanceLevel?->name ?? 'N/A' }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    @if($data->observations->isNotEmpty())
        <div class="observations">
            <h4>Observaciones</h4>
            @foreach($data->observations as $observation)
                <p><strong>{{ $observation->type }}:</strong> {{ $observation->observation }}</p>
            @endforeach
        </div>
    @endif

    <div class="signatures">
        @foreach($data->signatures as $signature)
            <div class="signature-block">
                <div class="signature-line"></div>
                <div>{{ $signature->user->first_name }} {{ $signature->user->last_name }}</div>
                <div>{{ $signature->role }}</div>
            </div>
        @endforeach
    </div>
</body>
</html>
