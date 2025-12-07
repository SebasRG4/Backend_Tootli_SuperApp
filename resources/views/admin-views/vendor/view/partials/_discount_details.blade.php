{{-- Muestra el título y descripción si es un cupón de dine_out y tiene esos datos --}}
@if($discount->coupon_type == 'dine_out' && ($discount->title || $discount->description))
<div class="col-12 mb-3">
    @if($discount->title)
        <h5 class="card-title text-primary">{{$discount->title}}</h5>
    @endif
    @if($discount->description)
        <p class="card-text">{{$discount->description}}</p>
    @endif
</div>
@endif

<div class="col-md-4 align-self-center text-center">
    <div class="discount-item text-center">
        <h5 class="subtitle">{{translate('messages.discount_amount')}}</h5>
        <h4 class="amount">{{round($discount->discount)}}%</h4>
    </div>
</div>
<div class="col-md-4">
    <div class="discount-item">
        <h5 class="subtitle">{{translate('messages.duration')}}</h5>
        <ul class="list-unstyled list-unstyled-py-3 text-dark">
            <li class="p-0 pt-1">
                <span>{{translate('messages.start_date')}}:</span>
                <strong>{{date('Y-m-d',strtotime($discount->start_date))}} {{date(config('timeformat'), strtotime($discount->start_time))}}</strong>
            </li>
            <li class="p-0 pt-1">
                <span>{{translate('messages.end_date')}}:</span>
                <strong>{{date('Y-m-d', strtotime($discount->end_date))}} {{date(config('timeformat'), strtotime($discount->end_time))}}</strong>
            </li>
        </ul>
    </div>
</div>
<div class="col-md-4">
    <h5 class="subtitle">{{translate('purchase_conditions')}}</h5>
    <ul class="list-unstyled list-unstyled-py-3 text-dark">
        <li class="p-0 pt-1">
            <span>{{translate('messages.max_discount')}}:</span>
            <strong>{{\App\CentralLogics\Helpers::format_currency($discount->max_discount)}}</strong>
        </li>
        <li class="p-0 pt-1">
            <span>{{translate('messages.min_purchase')}}:</span>
            <strong>{{\App\CentralLogics\Helpers::format_currency($discount->min_purchase)}}</strong>
        </li>
    </ul>
</div>