@extends('layouts.admin.app')

@section('title', 'DineOut Dashboard')

@push('css_or_js')
    <meta name="csrf-token" content="{{ csrf_token() }}">
@endpush

@section('content')
    <div class="content container-fluid">
        @if(auth('admin')->user()->role_id == 1)
        @php($mod = \App\Models\Module::find(Config::get('module.current_module_id')))
        <!-- Page Header -->
        <div class="page-header">
            <div class="row align-items-center py-2">
                <div class="col-sm mb-2 mb-sm-0">
                    <div class="d-flex align-items-center">
                        <img class="onerror-image" data-onerror-image="{{asset('/public/assets/admin/img/parcel.svg')}}" src="{{$mod->icon_full_url }}"
                        width="38" alt="img">
                        <div class="w-0 flex-grow pl-2">
                            <h1 class="page-header-title mb-0">{{translate($mod->module_name)}} {{translate('messages.Dashboard')}}.</h1>
                            <p class="page-header-text m-0">{{translate('Hello, Here You Can Manage Your')}} {{translate($mod->module_name)}} {{-- 'orders' se puede cambiar por 'reservations' --}} {{translate('by Zone.')}}</p>
                        </div>
                    </div>
                </div>

                <div class="col-sm-auto min--280">
                    <select name="zone_id" class="form-control js-select2-custom fetch_data_zone_wise">
                        <option value="all">{{ translate('messages.All_Zones') }}</option>
                        @foreach(\App\Models\Zone::orderBy('name')->get() as $zone)
                            <option
                                value="{{$zone['id']}}" {{$params['zone_id'] == $zone['id']?'selected':''}}>
                                {{$zone['name']}}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
        <!-- End Page Header -->

        <!-- Stats -->
        <div class="card mb-3">
            <div class="card-body pt-0">
                <div class="d-flex flex-wrap align-items-center justify-content-between statistics--title-area">
                    <div class="statistics--title pr-sm-3" id="stat_zone">
                        @include('admin-views.partials._zone-change',['data'=>$data])
                    </div>
                    <div class="statistics--select">
                        <select class="custom-select border-0 order_stats_update" name="statistics_type">
                            <option value="overall" {{$params['statistics_type'] == 'overall'?'selected':''}}>{{translate('messages.Overall Statistics')}}</option>
                            <option value="today" {{$params['statistics_type'] == 'today'?'selected':''}}>{{translate("messages.Today's Statistics")}}</option>
                        </select>
                    </div>
                </div>
                <div class="row g-4" id="order_stats">
                        {{-- ESTAS TARJETAS AHORA SON PARA DINE-OUT --}}
                        <div class="col-lg-3">
                            {{-- TODO: Cambiar la ruta a la lista de reservas/órdenes de DineOut --}}
                            <a class="__card-1 bg-E6F6EE h-100" href="#">
                                <img src="{{asset('/public/assets/admin/img/report/new/total.png')}}" class="icon" alt="report/new">
                                <h3 class="title text-success">{{$data['total_orders']}}</h3>
                                <h6 class="subtitle font-regular">{{ translate('Total de Reservas') }}</h6>
                            </a>
                        </div>
                        <div class="col-lg-9">
                            <div class="row g-2" >
                                <div class="col-sm-6">
                                    {{-- TODO: Cambiar la ruta si aplica, o cambiar la tarjeta --}}
                                    <a class="resturant-card dashboard--card __dashboard-card card--bg-1" href="#">
                                        <h4 class="title">{{$data['searching_for_dm']}}</h4>
                                        <span class="subtitle font-regular">{{translate('Reservas Pendientes')}}</span>
                                        <img src="{{asset('/public/assets/admin/img/dashboard/1.png')}}" alt="img" class="resturant-icon top-50px">
                                    </a>
                                </div>
                                <div class="col-sm-6">
                                    {{-- TODO: Cambiar la ruta si aplica, o cambiar la tarjeta --}}
                                    <a class="resturant-card dashboard--card __dashboard-card card--bg-2" href="#">
                                        <h4 class="title">{{$data['picked_up']}}</h4>
                                        <span class="subtitle font-regular">{{translate('Clientes en Sitio')}}</span>
                                        <img src="{{asset('/public/assets/admin/img/dashboard/4.png')}}" alt="img" class="resturant-icon top-50px">
                                    </a>
                                </div>
                                <div class="col-sm-6">
                                    {{-- TODO: Cambiar la ruta si aplica, o cambiar la tarjeta --}}
                                    <a class="resturant-card dashboard--card __dashboard-card bg-F1E8FA" href="#">
                                        <h4 class="title text-success">{{$data['delivered']}}</h4>
                                        <span class="subtitle font-regular">{{translate('Reservas Completadas')}}</span>
                                        <img src="{{asset('/public/assets/admin/img/dashboard/2.png')}}" alt="img" class="resturant-icon top-50px">
                                    </a>
                                </div>
                                <div class="col-sm-6">
                                    {{-- TODO: Cambiar la ruta si aplica, o cambiar la tarjeta --}}
                                    <a class="resturant-card dashboard--card __dashboard-card card--bg-4" href="#">
                                        <h4 class="title">{{$data['refund_requested']}}</h4>
                                        <span class="subtitle font-regular">{{translate('Reservas Canceladas')}}</span>
                                        <img src="{{asset('/public/assets/admin/img/dashboard/5.png')}}" alt="img" class="resturant-icon top-50px">
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
            </div>
        </div>
        <!-- End Stats -->

        {{-- Los gráficos y otras secciones se mantendrán, pero mostrarán los datos de placeholder --}}
        <div class="row g-2">
            <div class="col-lg-8 col--xl-8">
                <div class="card h-100">
                    <div class="card-body">
                        <div class="d-flex flex-wrap justify-content-between align-items-center __gap-12px">
                            <div class="__gross-amount" id="gross_sale">
                                <h6>{{\App\CentralLogics\Helpers::format_currency(array_sum($total_sell))}}</h6>
                                <span>{{ translate('messages.Gross Sale') }}</span>
                            </div>
                            <div class="chart--label __chart-label p-0 move-left-100 ml-auto">
                                <span class="indicator chart-bg-2"></span>
                                <span class="info">{{ translate('sale') }} ({{ date("Y") }})</span>
                            </div>
                            <select class="custom-select border-0 text-center w-auto ml-auto commission_overview_stats_update" name="commission_overview">
                                <option value="this_year" {{$params['commission_overview'] == 'this_year'?'selected':''}}>{{translate('This year')}}</option>
                                <option value="this_month" {{$params['commission_overview'] == 'this_month'?'selected':''}}>{{translate('This month')}}</option>
                                <option value="this_week" {{$params['commission_overview'] == 'this_week'?'selected':''}}>{{translate('This week')}}</option>
                            </select>
                        </div>
                        <div id="commission-overview-board"><div id="grow-sale-chart"></div></div>
                    </div>
                </div>
            </div>
            <div class="col-lg-4 col--xl-4">
                <div class="card h-100">
                    <div class="card-header border-0">
                        <h5 class="card-header-title">{{translate('User Statistics')}}</h5>
                        <div id="stat_zone">@include('admin-views.partials._zone-change',['data'=>$data])</div>
                        <select class="custom-select border-0 text-center w-auto user_overview_stats_update" name="user_overview">
                            <option value="this_year" {{$params['user_overview'] == 'this_year'?'selected':''}}>{{translate('This year')}}</option>
                            <option value="this_month" {{$params['user_overview'] == 'this_month'?'selected':''}}>{{translate('This month')}}</option>
                            <option value="this_week" {{$params['user_overview'] == 'this_week'?'selected':''}}>{{translate('This week')}}</option>
                            <option value="overall" {{$params['user_overview'] == 'overall'?'selected':''}}>{{translate('messages.Overall')}}</option>
                        </select>
                    </div>
                    <div class="card-body" id="user-overview-board">
                        <div class="position-relative pie-chart">
                            <div id="dognut-pie"></div>
                            <div class="total--orders">
                                <h3 class="text-uppercase mb-xxl-2">{{ $data['customer'] + $data['stores'] }}</h3>
                                <span class="text-capitalize">{{translate('messages.total_users')}}</span>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap justify-content-center mt-4">
                            <div class="chart--label"><span class="indicator chart-bg-1"></span><span class="info">{{translate('messages.customer')}} {{$data['customer']}}</span></div>
                            <div class="chart--label"><span class="indicator chart-bg-3"></span><span class="info">{{translate('messages.store')}} {{$data['stores']}}</span></div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Como DineOut no tiene DeliveryMan, he comentado esa sección --}}
            {{-- <div class="col-lg-4 col-md-6">
                <div class="card h-100" id="top-deliveryman-view">
                    @include('admin-views.partials._top-deliveryman',['top_deliveryman'=>$data['top_deliveryman']])
                </div>
            </div> --}}

            <div class="col-lg-6 col-md-6">
                <div class="card h-100" id="top-customer-view">
                    @include('admin-views.partials._top-customer',['top_customers'=>$data['top_customers']])
                </div>
            </div>
        </div>
        @else
        <div class="page-header">
            <div class="row align-items-center">
                <div class="col-sm mb-2 mb-sm-0">
                    <h1 class="page-header-title">{{translate('messages.welcome')}}, {{auth('admin')->user()->f_name}}.</h1>
                    <p class="page-header-text">{{translate('messages.employee_welcome_message')}}</p>
                </div>
            </div>
        </div>
        @endif
    </div>
@endsection

@push('script')
    <script src="{{asset('public/assets/admin')}}/vendor/chart.js/dist/Chart.min.js"></script>
    <script src="{{asset('public/assets/admin')}}/vendor/chart.js.extensions/chartjs-extensions.js"></script>
    <script src="{{asset('public/assets/admin')}}/vendor/chartjs-plugin-datalabels/dist/chartjs-plugin-datalabels.min.js"></script>
    <script src="{{asset('/public/assets/admin/js/apex-charts/apexcharts.js')}}"></script>
@endpush

@push('script_2')
    {{-- El Javascript es el mismo, pero ahora usará los datos de placeholder del controlador --}}
    <script>
    "use strict";
    let options;
    let chart;
    options = {
        series: [{{ $data['customer']}}, {{$data['stores']}}],
        chart: { width: 320, type: 'donut', },
        labels: ['{{ translate('Customer') }}', '{{ translate('Store') }}'],
        dataLabels: { enabled: false, style: { colors: ['#005555', '#b9e0e0',] } },
        responsive: [{ breakpoint: 1650, options: { chart: { width: 250 }, } }],
        colors: ['#005555','#111'],
        fill: { colors: ['#005555','#b9e0e0'] },
        legend: { show: false },
    };
    chart = new ApexCharts(document.querySelector("#dognut-pie"), options);
    chart.render();

    options = {
        series: [{ name: '{{ translate('Gross Sale') }}', data: [{{ implode(",",$total_sell) }}] },
                 { name: '{{ translate('Admin Comission') }}', data: [{{ implode(",",$commission) }}] }],
        chart: { height: 350, type: 'area', toolbar: { show:false }, colors: ['#76ffcd','#ff6d6d'], },
        colors: ['#76ffcd','#ff6d6d'],
        dataLabels: { enabled: false, colors: ['#76ffcd','#ff6d6d'] },
        stroke: { curve: 'smooth', width: 2, colors: ['#76ffcd','#ff6d6d'] },
        fill: { type: 'gradient', colors: ['#76ffcd','#ff6d6d'] },
        xaxis: { categories: [{!! implode(",",$label) !!}] },
        tooltip: { x: { format: 'dd/MM/yy HH:mm' }, },
    };
    chart = new ApexCharts(document.querySelector("#grow-sale-chart"), options);
    chart.render();

    Chart.plugins.unregister(ChartDataLabels);
    $('.js-chart').each(function () { $.HSCore.components.HSChartJS.init($(this)); });
    let updatingChart = $.HSCore.components.HSChartJS.init($('#updatingData'));

    // --- El resto del Javascript de AJAX se mantiene igual ---
    // ... (código de order_stats_update, fetch_data_zone_wise, etc.) ...
    </script>
@endpush