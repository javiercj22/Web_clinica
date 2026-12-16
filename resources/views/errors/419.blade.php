@extends('errors.layout')
@section('code', '419')
@section('title', 'La sesión expiró')
@section('message', 'Por seguridad, el formulario caducó tras un tiempo sin actividad. Recarga la página e inténtalo de nuevo.')
@section('actions')<a href="{{ url()->previous() }}" class="btn-primary">Volver e intentarlo de nuevo</a>@endsection