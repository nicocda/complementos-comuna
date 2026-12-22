@extends('public.layout')

@section('title', 'Oblea N° '.$submission->formattedNumber())

@push('styles')
    <style>
        .permit { max-width: 360px; margin: 0 auto; border: 3px solid #111827; border-radius: 12px; padding: 16px; text-align: center; }
        .permit img { width: 220px; height: 220px; image-rendering: pixelated; }
        .status { font-size: 1.3rem; font-weight: 700; border-radius: 8px; padding: 8px; color: #fff; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        .valid { background: #15803d; }
        .void { background: #b91c1c; }
        dl { text-align: left; margin: 12px 0 0; }
        dt { font-size: .8rem; color: #4b5563; }
        dd { margin: 0 0 6px; font-weight: 600; }
    </style>
@endpush

@section('content')
    @php($valid = $submission->status === \App\Enums\SubmissionStatus::Approved)
    <div class="permit">
        <div class="status {{ $valid ? 'valid' : 'void' }}">{{ $valid ? 'OBLEA VIGENTE' : 'OBLEA ANULADA' }}</div>
        <p><strong>N° {{ $submission->formattedNumber() }}</strong><br>{{ $submission->formTitle() }}</p>
        @if ($valid)
            <img src="{{ $qr }}" alt="Código QR de verificación">
        @endif
        <dl>
            @foreach ($details as $label => $value)
                <dt>{{ $label }}</dt>
                <dd>{{ $value }}</dd>
            @endforeach
            <dt>Aprobada el</dt>
            <dd>{{ $submission->reviewed_at?->format('d/m/Y') }}</dd>
        </dl>
    </div>
    @if ($valid)
        <button type="button" onclick="window.print()">Imprimir</button>
    @endif
@endsection
