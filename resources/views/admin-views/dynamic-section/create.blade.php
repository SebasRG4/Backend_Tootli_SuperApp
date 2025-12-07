@extends('layouts.admin.app')

@section('title', 'Crear Sección Dinámica')

@section('content')
<div class="content container-fluid">
    <!-- Page Header -->
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col-sm mb-2 mb-sm-0">
                <h1 class="page-header-title"><i class="tio-add-circle-outlined"></i> Crear Nueva Sección Dinámica</h1>
            </div>
        </div>
    </div>
    <!-- End Page Header -->

    <div class="card">
        <div class="card-body">
            {{-- LA MODIFICACIÓN ESTÁ EN ESTA LÍNEA --}}
            <form action="{{ route('admin.dynamic-section.store') }}" method="POST" enctype="multipart/form-data">
                @csrf
                @include('admin-views.dynamic-section._form', ['buttonText' => 'Crear Sección'])
            </form>
        </div>
    </div>
</div>
@endsection

@push('script_2')
<script>
    // Tu plantilla ya carga Select2, así que esto asegura que se inicialice.
    $(document).on('ready', function () {
        $('.js-select2-custom').each(function () {
            var select2 = $.HSCore.components.HSSelect2.init($(this));
        });

        // Script para previsualizar la imagen seleccionada
        function readURL(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    $('#image_viewer').html('<div class="col-6"><img id="viewer" src="' + e.target.result + '" style="height: 200px; border: 1px solid #ddd; border-radius: 10px;"/></div>');
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        $("#customFileEg1").change(function () {
            readURL(this);
        });
    });
</script>
@endpush