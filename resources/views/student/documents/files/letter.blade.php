<!DOCTYPE html>
<html lang="{{ $language }}">
<head>
    <meta charset="utf-8">
    <title>{{ $language === 'ms' ? 'Surat Permohonan' : 'Application Letter' }} – {{ $company['name'] }}</title>
    <style>
        @page { margin: 2.5cm 2.2cm; }
        body { font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 11pt; line-height: 1.55; color: #0f172a; }
        .letter p, .letter address { margin: 0 0 8pt; }
        address { font-style: normal; }
        .uppercase { text-transform: uppercase; }
        .font-semibold { font-weight: bold; }
        .text-caption, .text-small { font-size: 9pt; color: #475569; }
        .pt-2\.5 { padding-top: 6pt; }
    </style>
</head>
<body>
    @include('student.documents.partials.letter-body')
</body>
</html>
