@extends('layouts.admin.app')

@section('title',translate('messages.Delivery Man Preview'))

@push('css_or_js')

@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title text-break">
                <span class="page-header-icon">
                    <img src="{{asset('public/assets/admin/img/delivery-man.png')}}" class="w--26" alt="">
                </span>
                <span>{{$deliveryMan['f_name'].' '.$deliveryMan['l_name']}}</span>
            </h1>
            <div class="">
                @include('admin-views.delivery-man.partials._tab_menu')
            </div>
        </div>
        <!-- End Page Header -->

        <!-- Card -->
        <div class="card mb-3 mb-lg-5 mt-2">
            <div class="card-header flex-wrap py-2 border-0 gap-2">
                <div class="search--button-wrapper">
                    <h4 class="card-title">{{ translate('messages.transaction_history')}}</h4>
                    <div class="min--260">
                        <input type="date" class="form-control set-filter" placeholder="{{ translate('mm/dd/yyyy') }}" data-url="{{route('admin.users.delivery-man.preview',['id'=>$deliveryMan->id, 'tab'=> 'transaction'])}}" data-filter="date" value="{{$date}}">
                    </div>
                </div>
                <!-- Unfold -->
                <div class="hs-unfold mr-2">
                    <a class="js-hs-unfold-invoker btn btn-sm btn-white dropdown-toggle min-height-40" href="javascript:;"
                        data-hs-unfold-options='{
                                "target": "#usersExportDropdown",
                                "type": "css-animation"
                            }'>
                        <i class="tio-download-to mr-1"></i> {{ translate('messages.export') }}
                    </a>

                    <div id="usersExportDropdown"
                        class="hs-unfold-content dropdown-unfold dropdown-menu dropdown-menu-sm-right">
                        <span class="dropdown-header">{{ translate('messages.download_options') }}</span>
                        <a id="export-excel" class="dropdown-item" href="{{route('admin.users.delivery-man.earning-export', ['type'=>'excel','id'=>$deliveryMan->id,request()->getQueryString()])}}">
                            <img class="avatar avatar-xss avatar-4by3 mr-2"
                                src="{{ asset('public/assets/admin') }}/svg/components/excel.svg"
                                alt="Image Description">
                            {{ translate('messages.excel') }}
                        </a>
                        <a id="export-csv" class="dropdown-item" href="{{route('admin.users.delivery-man.earning-export', ['type'=>'csv','id'=>$deliveryMan->id,request()->getQueryString()])}}">
                            <img class="avatar avatar-xss avatar-4by3 mr-2"
                                src="{{ asset('public/assets/admin') }}/svg/components/placeholder-csv-format.svg"
                                alt="Image Description">
                            .{{ translate('messages.csv') }}
                        </a>
                    </div>
                </div>
                <!-- End Unfold -->
            </div>
            <!-- Body -->
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table id="datatable"
                        class="table table-borderless table-thead-bordered table-nowrap justify-content-between table-align-middle card-table">
                        <thead class="thead-light">
                            <tr>
                                <th class="border-0">{{translate('sl')}}</th>
                                <th class="border-0">{{translate('messages.transaction_id')}}</th>
                                <th class="border-0">{{translate('messages.type')}}</th>
                                <th class="border-0">{{translate('messages.reference')}}</th>
                                <th class="border-0 text-right">{{translate('messages.amount')}}</th>
                                <th class="border-0">{{translate('messages.date')}}</th>
                            </tr>
                        </thead>
                        <tbody>
                        {{-- La variable $transactions ahora viene del controlador --}}
                        @foreach($transactions as $k=>$transaction)
                            <tr>
                                <td scope="row">{{$k+$transactions->firstItem()}}</td>
                                <td>
                                    {{-- Si es un pedido, muestra el ID del pedido, si no, el ID de la transacción --}}
                                    @if(isset($transaction->order_id))
                                        <a href="{{route((isset($transaction->order) && $transaction->order->order_type=='parcel')?'admin.parcel.order.details':'admin.order.details',[$transaction->order_id,'module_id'=>$transaction->order->module_id])}}">{{$transaction->order_id}}</a>
                                    @else
                                        {{ $transaction->transaction_id }}
                                    @endif
                                </td>
                                <td>
                                    {{-- Lógica para mostrar el tipo de transacción --}}
                                    @if(isset($transaction->transaction_type) && $transaction->transaction_type == 'add_fund_by_admin')
                                        @if($transaction->credit > 0)
                                            <span class="badge badge-soft-success">{{ translate('Bono de Administrador') }}</span>
                                        @else
                                            <span class="badge badge-soft-danger">{{ translate('Cargo de Administrador') }}</span>
                                        @endif
                                    @else
                                        <span class="badge badge-soft-info">{{ translate('messages.order_earning') }}</span>
                                    @endif
                                </td>
                                <td>
                                    {{-- Muestra la referencia si es un ajuste manual --}}
                                    {{ $transaction->reference ?? '' }}
                                </td>
                                <td class="text-right">
                                    {{-- Lógica para mostrar el monto correcto --}}
                                    @if(isset($transaction->transaction_type) && $transaction->transaction_type == 'add_fund_by_admin')
                                        @if($transaction->credit > 0)
                                            <span class="text-success font-weight-bold">+ {{ \App\CentralLogics\Helpers::format_currency($transaction->credit) }}</span>
                                        @else
                                            <span class="text-danger font-weight-bold">- {{ \App\CentralLogics\Helpers::format_currency($transaction->debit) }}</span>
                                        @endif
                                    @else
                                        {{-- Para ganancias de pedidos, sumamos la tarifa y la propina --}}
                                        <span class="text-success font-weight-bold">+ {{ \App\CentralLogics\Helpers::format_currency($transaction->original_delivery_charge + $transaction->dm_tips) }}</span>
                                    @endif
                                </td>
                               <td> {{\App\CentralLogics\Helpers::date_format($transaction->created_at )}}</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            <!-- End Body -->
            @if(count($transactions) === 0)
            <div class="card-footer">
                <div class="empty--data">
                    <img src="{{asset('/public/assets/admin/svg/illustrations/sorry.svg')}}" alt="public">
                    <h5>
                        {{translate('no_data_found')}}
                    </h5>
                </div>
            </div>
            @endif
            <div class="card-footer">
                {!!$transactions->links()!!}
            </div>
        </div>
        <!-- End Card -->
    </div>
@endsection

@push('script_2')

@endpush