@extends('public.layout')

@section('title', $form->title())

@section('content')
    <h1>{{ $form->title() }}</h1>
    <p>{{ $form->description() }}</p>

    @if ($errors->any())
        <div class="alert" role="alert">
            Revisá los campos marcados. Los archivos hay que volver a adjuntarlos.
        </div>
    @endif

    <form method="post" action="{{ route('public-forms.store', $form->slug()) }}" enctype="multipart/form-data">
        @csrf
        <div class="trap" aria-hidden="true">
            <label for="website">No completar</label>
            <input type="text" id="website" name="website" tabindex="-1" autocomplete="off">
        </div>

        @foreach ($form->sections() as $section => $fields)
            <h2>{{ $section }}</h2>
            @foreach ($fields as $field)
                <label for="{{ $field->name }}">{{ $field->label }}</label>
                <input
                    type="{{ $field->type }}"
                    id="{{ $field->name }}"
                    name="{{ $field->name }}"
                    @if ($field->isFile()) accept=".pdf,.jpg,.jpeg,.png" @else value="{{ old($field->name) }}" @endif
                    @if ($field->autocomplete) autocomplete="{{ $field->autocomplete }}" @endif
                    @if ($field->inputMode) inputmode="{{ $field->inputMode }}" @endif
                    @required($field->isRequired())
                    @error($field->name) aria-invalid="true" @enderror
                >
                @if ($field->help)
                    <span class="help">{{ $field->help }}</span>
                @endif
                @error($field->name)
                    <span class="error">{{ $message }}</span>
                @enderror
            @endforeach
        @endforeach

        <h2>Datos personales</h2>
        <p class="notice">{{ $form->privacyNotice() }}</p>
        <label class="consent">
            <input type="checkbox" name="consent" value="1" required @checked(old('consent'))>
            <span>Leí el aviso y acepto el uso de mis datos.</span>
        </label>
        @error('consent')
            <span class="error">{{ $message }}</span>
        @enderror

        <button type="submit">Enviar inscripción</button>
    </form>
@endsection
