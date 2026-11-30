@extends('layouts.app')
@section('title','Usuarios')
@section('subtitle','Controla quién puede acceder al sistema y sus funciones.')
@section('actions')<a class="btn btn-primary" href="{{ route('usuarios.create') }}"><i aria-hidden="true" class="bi bi-plus-lg"></i> Crear usuario</a>@endsection
@section('content')<section class="panel"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Nombre</th><th>Correo</th><th>Rol</th><th>Estado</th><th></th></tr></thead><tbody>@foreach($usuarios as $u)<tr><td>{{ $u->name }}</td><td>{{ $u->email }}</td><td>{{ ucfirst($u->role) }}</td><td>{{ $u->active?'Activo':'Desactivado' }}</td><td><a class="btn btn-sm btn-light" href="{{ route('usuarios.edit',$u) }}">Editar</a></td></tr>@endforeach</tbody></table></div>{{ $usuarios->links() }}</section>@endsection
