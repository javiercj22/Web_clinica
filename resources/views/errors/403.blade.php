@extends('errors.layout')
@section('code', '403')
@section('title', 'No tienes acceso a esta sección')
@section('message', 'Tu usuario no tiene permiso para ver este contenido. Si crees que es un error, consulta con el administrador del panel.')
@section('actions')<a href="{{ url('/admin') }}" class="btn-primary">Ir al panel</a><a href="{{ url('/') }}" class="btn-ghost">Ir al sitio</a>@endsection