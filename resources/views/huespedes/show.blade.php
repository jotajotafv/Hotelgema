@extends('layouts.app')
@section('title',$huesped->nombre)
@section('subtitle','Ficha del huésped e historial de reservas.')
@section('actions')<a class="btn btn-primary" href="{{ route('huespedes.edit',$huesped) }}">Editar datos</a>@endsection
@section('content')<div class="panel mb-4"><dl class="detail-grid">@foreach(['Documento'=>$huesped->documento,'Teléfono'=>$huesped->telefono,'Correo'=>$huesped->email,'Dirección'=>$huesped->direccion] as $label=>$value)<div><dt>{{ $label }}</dt><dd>{{ $value??'—' }}</dd></div>@endforeach</dl><form method="POST" action="{{ route('huespedes.destroy',$huesped) }}" data-confirm="¿Eliminar este huésped? Solo es posible si no tiene reservas.">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">Eliminar huésped</button></form></div><section class="panel"><h2 class="section-title">Historial de reservas</h2>@include('reservas.table'){{ $reservas->links() }}</section>@endsection
