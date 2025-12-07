{{-- resources/views/admin-views/dineout/category-index.blade.php --}}

@extends('layouts.admin.app')

@section('title', 'Categorías de DineOut')

@section('content')
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title">
                <span class="page-header-icon">
                    <img src="{{asset('public/assets/admin/img/categories.png')}}" class="w--20" alt="">
                </span>
                <span>
                    Gestión de Categorías para DineOut
                </span>
            </h1>
        </div>
        <!-- End Page Header -->

        <div class="card">
            <div class="card-body">
                <p>¡Página de categorías para DineOut funcionando!</p>
                <p>Próximamente: aquí se mostrará la tabla con las categorías.</p>
            </div>
        </div>
    </div>
@endsection