@extends('layouts.admin.app')

@section('title', 'Editar Sección Dinámica')

@section('content')
<div class="content container-fluid">
    <!-- Page Header -->
    <div class="page-header">
        <div class="row align-items-center">
            <div class="col-sm mb-2 mb-sm-0">
                <h1 class="page-header-title"><i class="tio-edit"></i> Editar Sección: {{ $dynamicSection->title }}</h1>
            </div>
        </div>
    </div>
    <!-- End Page Header -->

    <div class="card">
        <div class="card-body">
            {{-- LA MODIFICACIÓN TAMBIÉN VA AQUÍ --}}
            <form action="{{ route('admin.dynamic-section.update', $dynamicSection->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                @include('admin-views.dynamic-section._form', ['buttonText' => 'Actualizar Sección'])
            </form>
        </div>
    </div>
</div>
@endsection

@push('script_2')
<script>
    $(document).on('ready', function () {
        $('.js-select2-custom').each(function () {
            var select2 = $.HSCore.components.HSSelect2.init($(this));
        });

        // Script para previsualizar la imagen seleccionada
        function readURL(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    // Actualiza la imagen existente o crea una nueva si no hay
                    if ($('#viewer').length) {
                        $('#viewer').attr('src', e.target.result);
                    } else {
                        $('#image_viewer').html('<div class="col-6"><img id="viewer" src="' + e.target.result + '" style="height: 200px; border: 1px solid #ddd; border-radius: 10px;"/></div>');
                    }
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