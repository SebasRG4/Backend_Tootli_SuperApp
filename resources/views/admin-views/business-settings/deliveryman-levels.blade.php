@extends('layouts.admin.app')

@section('title', translate('Niveles de Límite de Repartidor'))

@push('css_or_js')
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title">
                <span class="page-header-icon">
                    <img src="{{asset('public/assets/admin/img/delivery-man.png')}}" class="w--26" alt="">
                </span>
                <span>
                    {{translate('Configuración de Niveles de Repartidor')}}
                </span>
            </h1>
        </div>
        <!-- End Page Header -->

        <div class="card mb-3">
            <div class="card-header">
                <h5 class="card-title">
                    <i class="tio-money"></i> {{ translate('Niveles de Límite de Efectivo en Mano Dinámico') }}
                </h5>
            </div>
            <div class="card-body">
                <p>
                    {{ translate('Este sistema actualiza automáticamente el límite máximo de efectivo en mano de un repartidor cuando alcanza un cierto número de pedidos entregados. Si un repartidor tiene un límite manual asignado en su perfil, ese límite tendrá prioridad.') }}
                </p>

                {{-- El formulario ahora apunta a la ruta de actualización correcta --}}
                <form action="{{ route('admin.business-settings.deliveryman-settings-levels-update') }}" method="post">
                    @csrf
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="input-label">{{ translate('Pedidos Requeridos') }}</label>
                                <input type="number" name="orders" class="form-control" placeholder="Ej: 10" min="1" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label class="input-label">{{ translate('Nuevo Límite de Efectivo') }} ({{ \App\CentralLogics\Helpers::currency_symbol() }})</label>
                                <input type="number" step="0.01" name="limit" class="form-control" placeholder="Ej: 300" min="0" required>
                            </div>
                        </div>
                        <div class="col-md-4 align-self-end">
                            <div class="form-group">
                                <button type="submit" name="action" value="add_level" class="btn btn-primary btn-block">{{ translate('Añadir Nivel') }}</button>
                            </div>
                        </div>
                    </div>
                </form>
                <hr>

                {{-- Tabla de niveles existentes --}}
                <h5 class="mt-4 mb-3">{{ translate('Niveles Actuales') }}</h5>
                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead class="thead-light">
                            <tr>
                                <th style="width: 40%;">{{ translate('Si el total de pedidos es mayor o igual a') }}</th>
                                <th style="width: 40%;">{{ translate('El límite de efectivo será') }}</th>
                                <th style="width: 20%;" class="text-center">{{ translate('Acción') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            {{-- La variable $levels_data viene del controlador --}}
                            @forelse ($levels_data as $key => $level)
                                <tr>
                                    <td>{{ $level['orders'] }} {{ translate('pedidos') }}</td>
                                    <td>{{ \App\CentralLogics\Helpers::format_currency($level['limit']) }}</td>
                                    <td class="text-center">
                                        <form action="{{ route('admin.business-settings.deliveryman-settings-levels-update') }}" method="post">
                                            @csrf
                                            <input type="hidden" name="level_key" value="{{ $key }}">
                                            <button type="submit" name="action" value="delete_level" class="btn btn-danger btn-sm">
                                                <i class="tio-delete"></i> {{ translate('Eliminar') }}
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="text-center">{{ translate('No hay niveles definidos.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection