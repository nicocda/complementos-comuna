@extends('public.layout')

@section('title', 'Inscripción enviada')

@section('content')
    <h1>Inscripción enviada</h1>
    @if (session('submission_number'))
        <p>Tu número de inscripción es <strong>{{ session('submission_number') }}</strong>. Anotalo.</p>
    @endif
    <p>La Comuna va a revisar los datos y te va a responder al email que cargaste.</p>
    <p><a href="{{ route('public-forms.show', $form->slug()) }}">Cargar otra inscripción</a></p>
@endsection
