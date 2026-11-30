@extends('layouts.app')
@section('title','Check-in / Check-out')
@section('subtitle','Registra las llegadas y salidas desde el detalle de cada estadía.')
@section('content')<section class="panel"><form class="filter-bar" method="GET"><div class="flex-grow-1"><label class="form-label" for="q">Buscar reserva o huésped</label><input class="form-control" name="q" id="q" value="{{ request('q') }}" placeholder="Código, nombre o documento"></div><button class="btn btn-primary">Buscar</button><a class="btn btn-light" href="{{ route('estadias.index') }}">Limpiar</a></form>@include('reservas.table'){{ $reservas->links() }}</section>@endsection
