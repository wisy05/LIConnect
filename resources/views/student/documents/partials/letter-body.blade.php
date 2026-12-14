{{--
    Faculty application letter body: used by the on-screen preview and the generated PDF.
    $language is "en" (English) or "ms" (Bahasa Melayu).
--}}
@php
    $isMalay = ($language ?? 'en') === 'ms';
@endphp

<article class="letter flex flex-col gap-2.5 rounded-md border border-line-strong bg-surface px-6 py-8 text-body text-fg sm:px-12 sm:py-10">
    <p class="text-caption font-semibold text-fg-secondary uppercase">
        {{ $faculty['name'] }}
    </p>
    <p class="font-semibold">Universiti Teknikal Malaysia Melaka</p>
    <p class="pt-2.5 text-small font-medium text-fg-secondary">{{ $isMalay ? 'Ruj. Kami' : 'Ref' }}: {{ $letter['reference'] }} · {{ $letter['date'] }}</p>

    <address class="pt-2.5 not-italic">
        {{ $letter['addressee'] }}<br>
        {{ $company['name'] }}<br>
        {{ $company['address'] }}
    </address>

    @if ($isMalay)
        <p class="pt-2.5">Tuan/Puan,</p>
        <p class="font-semibold uppercase">Permohonan Latihan Industri – {{ $letter['position'] }}</p>
        <p>
            Dengan hormatnya perkara di atas adalah dirujuk. Sukacita dimaklumkan bahawa {{ $student['name'] }} ({{ $student['matric_no'] }}),
            pelajar program {{ $letter['programme'] }}, dikehendaki menjalani latihan industri dari {{ $letter['period'] }}.
        </p>
        <p>
            Sehubungan itu, kami amat berbesar hati sekiranya pihak tuan/puan dapat mempertimbangkan pelajar ini untuk penempatan latihan industri
            di organisasi tuan/puan. Kerjasama pihak tuan/puan didahului dengan ucapan terima kasih.
        </p>

        <p class="pt-2.5">Sekian, terima kasih.</p>
        <p>Yang benar,</p>
        <p class="font-semibold">Penyelaras Latihan Industri, {{ $faculty['code'] }}</p>
    @else
        <p class="pt-2.5">Dear Sir/Madam,</p>
        <p class="font-semibold uppercase">Application for Industrial Training – {{ $letter['position'] }}</p>
        <p>
            We are pleased to introduce {{ $student['name'] }} ({{ $student['matric_no'] }}), a student of {{ $letter['programme'] }}.
            The student is required to undergo industrial training from {{ $letter['period'] }}.
        </p>
        <p>We would be grateful if your organisation could consider the student for an internship placement. Thank you.</p>

        <p class="pt-2.5">Yours faithfully,</p>
        <p class="font-semibold">Industrial Training Coordinator, {{ $faculty['code'] }}</p>
    @endif
</article>
