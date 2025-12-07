@extends('layouts.admin.app')

@section('title', 'Secciones Dinámicas')

@section('content')
<div class="content container-fluid">
    <!-- Page Header -->
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col-sm mb-2 mb-sm-0">
                <h1 class="page-header-title">Secciones Dinámicas <span class="badge badge-soft-dark ml-2">{{ $sections->total() }}</span></h1>
            </div>
            <div class="col-sm-auto">
                <a class="btn btn-primary" href="{{ route('admin.dynamic-section.create') }}">
                    <i class="tio-add-circle"></i> Nueva Sección
                </a>
            </div>
        </div>
    </div>
    <!-- End Page Header -->

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-borderless table-thead-bordered table-nowrap table-align-middle card-table">
                    <thead class="thead-light">
                        <tr>
                            <th>Título</th>
                            <th>Módulo</th>
                            <th>Productos</th>
                            <th>Prioridad</th>
                            <th>Estado</th>
                            <th class="text-center">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($sections as $section)
                        <tr>
                            <td>
                                <span class="d-block font-size-sm text-body">
                                    {{ Str::limit($section->title, 30) }}
                                </span>
                            </td>
                            <td>{{ $section->module->module_name ?? 'N/A' }}</td>
                            <td><span class="badge badge-info">{{ $section->items_count }}</span></td>
                            <td>{{ $section->priority }}</td>
                            <td>
                                @if($section->is_active)
                                    <span class="badge badge-soft-success">Activa</span>
                                @else
                                    <span class="badge badge-soft-danger">Inactiva</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <a class="btn btn-sm btn-white" href="{{ route('admin.dynamic-section.edit', $section->id) }}" title="Editar">
                                    <i class="tio-edit"></i>
                                </a>
                                <form action="{{ route('admin.dynamic-section.destroy', $section->id) }}" method="POST" style="display:inline-block;" onsubmit="return confirm('¿Estás seguro de que quieres eliminar esta sección?');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-danger" title="Eliminar">
                                        <i class="tio-delete-outlined"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center">No hay secciones dinámicas creadas.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="card-footer">
                {!! $sections->links() !!}
            </div>
        </div>
    </div>
</div>
@endsection