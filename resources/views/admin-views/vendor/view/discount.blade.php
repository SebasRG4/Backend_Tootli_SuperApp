@extends('layouts.admin.app')

@section('title', $store->name . "'s " . translate('messages.discount'))

@push('css_or_js')
    <!-- Custom styles for this page -->
    <link href="{{ asset('public/assets/admin/css/croppie.css') }}" rel="stylesheet">
@endpush

@section('content')
    <div class="content container-fluid">
        @include('admin-views.vendor.view.partials._header', ['store' => $store])
        <!-- Page Heading -->
        <div class="tab-content">
            <div class="tab-pane fade show active" id="vendor">
                <div class="card">
                    <div class="card-header border-0">
                        <div>
                            <h5 class="card-title">
                                <i class="tio-info-circle"></i>
                                <span>{{ translate('messages.discount_management') }}</span>
                            </h5>
                             <div class="text--info mb-3">
                                {{translate('* When this discount is available, is applied on all the items in this stores.')}}
                            </div>
                        </div>
                        <div class="btn--container justify-content-end">
                            <button type="button" class="btn btn--primary" onclick="addDiscount()">
                                <i class="tio-add"></i> {{ translate('messages.add_new_discount') }}
                            </button>
                        </div>
                    </div>
                    <div class="card-body">
                        @php
                            $delivery_discount = $store->discounts()->where('coupon_type', 'delivery')->first();
                            $dineout_discounts = $store->discounts()->where('coupon_type', 'dine_out')->latest()->get();
                        @endphp

                        {{-- Delivery Discount Section --}}
                        <div class="card-body-section">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <h6 class="mb-0">{{ translate('messages.delivery_discount') }} <small class="text-danger">({{ translate('messages.only_one_allowed') }})</small></h6>
                                @if ($delivery_discount)
                                    <button type="button" class="btn btn-sm btn-outline-primary" onclick="editDiscount({{ $delivery_discount->toJson() }})">
                                        <i class="tio-edit"></i> {{ translate('messages.edit') }}
                                    </button>
                                @endif
                            </div>

                            @if ($delivery_discount)
                                <div class="row gy-3 p-3 border rounded">
                                    @include('admin-views.vendor.view.partials._discount_details', ['discount' => $delivery_discount])
                                </div>
                            @else
                                <div class="text-center p-4">
                                    <p class="card-subtitle">{{ translate('no_delivery_discount_created_yet') }}</p>
                                </div>
                            @endif
                        </div>

                        <hr>

                        {{-- Dine-Out Discounts Section --}}
                        <div class="card-body-section mt-4">
                            <h6 class="mb-3">{{ ('Descuentos de DineOut') }} <small class="text-success">({{ ('Multiples descuentos') }})</small></h6>
                            @forelse($dineout_discounts as $discount)
                                <div class="row gy-3 p-3 border rounded mb-3">
                                    @include('admin-views.vendor.view.partials._discount_details', ['discount' => $discount])
                                    <div class="col-12 text-right mt-2">
                                         <button type="button" class="btn btn-sm btn-outline-primary" onclick="editDiscount({{ $discount->toJson() }})">
                                            <i class="tio-edit"></i> {{ translate('messages.edit') }}
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger form-alert" data-id="delete-discount-{{$discount->id}}" data-message="{{translate('Want to delete this discount?')}}">
                                            <i class="tio-delete"></i> {{ translate('messages.delete') }}
                                        </button>
                                        <form action="{{route('admin.store.clear-discount',[$discount->id])}}" method="post" id="delete-discount-{{$discount->id}}">
                                            @csrf @method('delete')
                                        </form>
                                    </div>
                                </div>
                            @empty
                                <div class="text-center p-4">
                                    <p class="card-subtitle">{{ translate('no_dine_out_discount_created_yet') }}</p>
                                </div>
                            @endforelse
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para Añadir/Editar Descuentos -->
    <div class="modal fade" id="updatesettingsmodal" tabindex="-1" role="dialog" aria-labelledby="modal-title-label"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
            <div class="modal-content">
                <div class="modal-header shadow py-3">
                    <h5 class="modal-title" id="modal-title-label"></h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body pb-4 pt-4">
                    <form action="{{ route('admin.store.discount', [$store['id']]) }}" method="post" id="discount-form">
                        @csrf
                        <input type="hidden" name="discount_id" id="discount_id">

                        <div class="row gx-2">
                            <div class="col-md-4 col-6">
                                <div class="form-group">
                                    <label class="input-label" for="discount">{{ translate('messages.discount_amount') }} (%)</label>
                                    <input type="number" min="0" max="100" step="0.01" name="discount" id="discount" class="form-control" required placeholder="Ex: 10">
                                </div>
                            </div>
                            <div class="col-md-4 col-6">
                                <div class="form-group">
                                    <label class="input-label" for="min_purchase">{{ translate('messages.min_purchase') }} ({{\App\CentralLogics\Helpers::currency_symbol()}})</label>
                                    <input type="number" name="min_purchase" id="min_purchase" step="0.01" min="0" max="999999999" class="form-control" placeholder="Ex: 100">
                                </div>
                            </div>
                            <div class="col-md-4 col-12">
                                <div class="form-group">
                                    <label class="input-label" for="max_discount">{{ translate('messages.max_discount') }} ({{\App\CentralLogics\Helpers::currency_symbol()}})</label>
                                    <input type="number" min="0" max="999999999" step="0.01" name="max_discount" id="max_discount" class="form-control" placeholder="Ex: 500">
                                </div>
                            </div>
                        </div>

                        <div class="row gx-2">
                             <div class="col-12">
                                <div class="form-group">
                                    <label class="input-label" for="coupon_type">{{translate('messages.discount_type')}}</label>
                                    <select name="coupon_type" class="form-control" id="coupon_type">
                                        <option value="delivery">{{translate('messages.delivery')}}</option>
                                        <option value="dine_out">Dine-Out (Comer en Restaurante)</option>
                                    </select>
                                </div>
                            </div>
                        </div>

                        {{-- NUEVOS CAMPOS PARA DINE OUT --}}
                        <div id="dine_out_fields" style="display: none;">
                            <div class="row gx-2">
                                <div class="col-12">
                                    <div class="form-group">
                                        <label class="input-label" for="title">{{translate('messages.promotion_title')}}</label>
                                        <input type="text" name="title" id="title" class="form-control" placeholder="{{translate('Ex: Lunes de 2x1 en Pizzas')}}">
                                    </div>
                                </div>
                                <div class="col-12">
                                    <div class="form-group">
                                        <label class="input-label" for="description">{{translate('messages.description')}}</label>
                                        <textarea name="description" id="description" class="form-control" rows="3" placeholder="{{translate('messages.Ex: Válido solo en consumo en el local...')}}"></textarea>
                                    </div>
                                </div>
                            </div>
                        </div>
                        {{-- FIN DE NUEVOS CAMPOS --}}

                        <div class="row gx-2">
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="input-label" for="start_date">{{ translate('messages.start_date') }}</label>
                                    <input type="date" id="start_date" class="form-control" required name="start_date">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="input-label" for="end_date">{{ translate('messages.end_date') }}</label>
                                    <input type="date" id="end_date" class="form-control" required name="end_date">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group">
                                    <label class="input-label" for="start_time">{{ translate('messages.start_time') }}</label>
                                    <input type="time" id="start_time" class="form-control" required name="start_time">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="input-label" for="end_time">{{ translate('messages.end_time') }}</label>
                                <input type="time" id="end_time" class="form-control" required name="end_time">
                            </div>
                        </div>
                        <div class="btn--container justify-content-end">
                            <button type="reset" class="btn btn--reset" data-dismiss="modal">{{ translate('reset') }}</button>
                            <button type="submit" class="btn btn--primary" id="submit-button"></button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('script_2')
    <script>
        "use strict";
        $(document).on('ready', function() {
            // Lógica para el selector de fechas
            $('#start_date').attr('min', (new Date()).toISOString().split('T')[0]);
            $('#end_date').attr('min', (new Date()).toISOString().split('T')[0]);

            $("#start_date").on("change", function() {
                $('#end_date').attr('min', $(this).val());
            });

            $("#end_date").on("change", function() {
                $('#start_date').attr('max', $(this).val());
            });

            // --- LÓGICA PARA MOSTRAR/OCULTAR CAMPOS DE DINE-OUT ---
            $('#coupon_type').on('change', function() {
                if ($(this).val() === 'dine_out') {
                    $('#dine_out_fields').slideDown();
                } else {
                    $('#dine_out_fields').slideUp();
                }
            });
        });

        // Función para abrir el modal en modo "Añadir"
        function addDiscount() {
            $('#discount-form')[0].reset();
            $('#discount_id').val('');
            $('#modal-title-label').text('{{ translate('messages.add_new_discount') }}');
            $('#submit-button').text('{{ translate('messages.add') }}');
            $('#coupon_type').prop('disabled', false).trigger('change');
            $('#dine_out_fields').hide(); // Ocultar por defecto al añadir
            $('#updatesettingsmodal').modal('show');
        }

        // Función para abrir el modal en modo "Editar"
        function editDiscount(discount) {
            $('#discount-form')[0].reset();
            
            // Llenamos el formulario con los datos del cupón
            $('#discount_id').val(discount.id);
            $('#discount').val(discount.discount);
            $('#min_purchase').val(discount.min_purchase);
            $('#max_discount').val(discount.max_discount);
            $('#coupon_type').val(discount.coupon_type);
            $('#start_date').val(discount.start_date);
            $('#end_date').val(discount.end_date);
            $('#start_time').val(discount.start_time);
            $('#end_time').val(discount.end_time);

            // --- RELLENAR CAMPOS DE TÍTULO Y DESCRIPCIÓN ---
            $('#title').val(discount.title);
            $('#description').val(discount.description);

            // Mostrar/ocultar los campos según el tipo
            if (discount.coupon_type === 'dine_out') {
                $('#dine_out_fields').show();
            } else {
                $('#dine_out_fields').hide();
            }

            // Deshabilitamos cambiar el tipo de cupón al editar
            $('#coupon_type').prop('disabled', true);

            $('#modal-title-label').text('{{ translate('messages.update_discount') }}');
            $('#submit-button').text('{{ translate('messages.update') }}');
            $('#updatesettingsmodal').modal('show');
        }

        // Lógica para enviar el formulario con AJAX
        $('#discount-form').on('submit', function(e) {
            e.preventDefault();

            // Habilitar el tipo de cupón antes de enviar para que se incluya en el form data
            $('#coupon_type').prop('disabled', false);
            let formData = new FormData(this);

            $.ajax({
                url: '{{ route('admin.store.discount', [$store['id']]) }}',
                type: 'POST',
                data: formData,
                cache: false,
                contentType: false,
                processData: false,
                success: function(data) {
                    if (data.errors) {
                        for (let i = 0; i < data.errors.length; i++) {
                            toastr.error(data.errors[i].message, {
                                CloseButton: true,
                                ProgressBar: true
                            });
                        }
                    } else {
                        toastr.success(data.message, {
                            CloseButton: true,
                            ProgressBar: true
                        });
                        setTimeout(function() {
                            location.reload();
                        }, 1500);
                    }
                },
                error: function (xhr) {
                    if (xhr.status === 422) {
                        let errors = xhr.responseJSON.errors;
                        for (let key in errors) {
                            toastr.error(errors[key][0], {
                                CloseButton: true,
                                ProgressBar: true
                            });
                        }
                    } else {
                        toastr.error('{{ translate("An unexpected error occurred") }}', {
                            CloseButton: true,
                            ProgressBar: true
                        });
                    }
                }
            });
        });
    </script>
@endpush