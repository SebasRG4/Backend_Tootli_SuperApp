@extends('layouts.admin.app')

@section('title','Update restaurant info')
@push('css_or_js')
    {{-- <link rel="stylesheet" href="{{asset('/public/assets/admin/css/intlTelInput.css')}}" /> --}}
    <link rel="stylesheet" href="//code.jquery.com/ui/1.13.2/themes/base/jquery-ui.css">
@endpush

@section('content')
    <div class="content container-fluid">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-header-title">
                <span class="page-header-icon">
                    <img src="{{asset('public/assets/admin/img/edit.png')}}" class="w--26" alt="">
                </span>
                <span>{{translate('messages.update_store')}}</span>
            </h1>
        </div>
        @php
        $delivery_time_start = preg_match('([0-9]+[\-][0-9]+\s[min|hours|days])', $store->delivery_time??'')?explode('-',$store->delivery_time)[0]:10;
        $delivery_time_end = preg_match('([0-9]+[\-][0-9]+\s[min|hours|days])', $store->delivery_time??'')?explode(' ',explode('-',$store->delivery_time)[1])[0]:30;
        $delivery_time_type = preg_match('([0-9]+[\-][0-9]+\s[min|hours|days])', $store->delivery_time??'')?explode(' ',explode('-',$store->delivery_time)[1])[1]:'min';
    @endphp
        @php($language=\App\Models\BusinessSetting::where('key','language')->first())
        @php($language = $language->value ?? null)
        @php($defaultLang = 'en')
        <!-- End Page Header -->
        <form action="{{route('admin.store.update',[$store['id']])}}" method="post" class="js-validate"
                enctype="multipart/form-data" id="vendor_form">
            @csrf

            <div class="row g-2">
                <div class="col-lg-6">
                    <div class="card shadow--card-2">
                        <div class="card-body">
                            @if($language)
                            <ul class="nav nav-tabs mb-4">
                                <li class="nav-item">
                                    <a class="nav-link lang_link active"
                                    href="#"
                                    id="default-link">{{ translate('Default') }}</a>
                                </li>
                                @foreach (json_decode($language) as $lang)
                                    <li class="nav-item">
                                        <a class="nav-link lang_link"
                                            href="#"
                                            id="{{ $lang }}-link">{{ \App\CentralLogics\Helpers::get_language_name($lang) . '(' . strtoupper($lang) . ')' }}</a>
                                    </li>
                                @endforeach
                            </ul>
                            @endif
                            @if ($language)
                            <div class="lang_form"
                            id="default-form">
                                <div class="form-group">
                                    <label class="input-label"
                                        for="default_name">{{ translate('messages.name') }}
                                        ({{ translate('messages.Default') }})
                                    </label>
                                    <input type="text" name="name[]" id="default_name"
                                        class="form-control" placeholder="{{ translate('messages.store_name') }}" value="{{$store->getRawOriginal('name')}}"
                                        required
                                         >
                                </div>
                                <input type="hidden" name="lang[]" value="default">
                                <div class="form-group mb-0">
                                    <label class="input-label"
                                        for="exampleFormControlInput1">{{ translate('messages.address') }} ({{ translate('messages.default') }})</label>
                                    <textarea type="text" name="address[]" placeholder="{{translate('messages.store')}}" class="form-control min-h-90px ckeditor">{{$store->getRawOriginal('address')}}</textarea>
                                </div>
                            </div>
                                @foreach (json_decode($language) as $lang)
                                <?php
                                    if(count($store['translations'])){
                                        $translate = [];
                                        foreach($store['translations'] as $t)
                                        {
                                            if($t->locale == $lang && $t->key=="name"){
                                                $translate[$lang]['name'] = $t->value;
                                            }
                                            if($t->locale == $lang && $t->key=="address"){
                                                $translate[$lang]['address'] = $t->value;
                                            }
                                        }
                                    }
                                ?>
                                    <div class="d-none lang_form"
                                        id="{{ $lang }}-form">
                                        <div class="form-group">
                                            <label class="input-label"
                                                for="{{ $lang }}_name">{{ translate('messages.name') }}
                                                ({{ strtoupper($lang) }})
                                            </label>
                                            <input type="text" name="name[]" id="{{ $lang }}_name"
                                                class="form-control" value="{{ $translate[$lang]['name']??'' }}" placeholder="{{ translate('messages.store_name') }}"
                                                 >
                                        </div>
                                        <input type="hidden" name="lang[]" value="{{ $lang }}">
                                        <div class="form-group mb-0">
                                            <label class="input-label"
                                                for="exampleFormControlInput1">{{ translate('messages.address') }} ({{ strtoupper($lang) }})</label>
                                            <textarea type="text" name="address[]" placeholder="{{translate('messages.store')}}" class="form-control min-h-90px ckeditor">{{ $translate[$lang]['address']??'' }}</textarea>
                                        </div>
                                    </div>
                                @endforeach
                            @else
                                <div id="default-form">
                                    <div class="form-group">
                                        <label class="input-label"
                                            for="exampleFormControlInput1">{{ translate('messages.name') }} ({{ translate('messages.default') }})</label>
                                        <input type="text" name="name[]" class="form-control"
                                            placeholder="{{ translate('messages.store_name') }}" required>
                                    </div>
                                    <input type="hidden" name="lang[]" value="default">
                                    <div class="form-group mb-0">
                                        <label class="input-label"
                                            for="exampleFormControlInput1">{{ translate('messages.address') }}
                                        </label>
                                        <textarea type="text" name="address[]" placeholder="{{translate('messages.store')}}" class="form-control min-h-90px ckeditor"></textarea>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="col-lg-6">
                    <div class="card shadow--card-2">
                        <div class="card-header">
                            <h5 class="card-title">
                                <span class="card-header-icon mr-1"><i class="tio-dashboard"></i></span>
                                <span>{{translate('Logo y Portada')}}</span>
                            </h5>
                        </div>
                        <div class="card-body">
                            <div class="d-flex flex-wrap flex-sm-nowrap __gap-12px">
                                <div class="__custom-upload-img mr-lg-5">
                                    @php($logo = \App\Models\BusinessSetting::where('key', 'logo')->first())
                                    @php($logo = $logo->value ?? '')
                                    <label class="form-label">
                                        {{ translate('logo') }} <span class="text--primary">({{ translate('1:1') }})</span>
                                    </label>
                                    <label class="text-center position-relative">
                                        <img class="img--110 min-height-170px min-width-170px onerror-image image--border" id="viewer"
                                        data-onerror-image="{{ asset('public/assets/admin/img/upload-img.png') }}"
                                        src="{{ $store->logo_full_url ?? asset('public/assets/admin/img/upload-img.png') }}"
                                            alt="logo image" />
                                        <div class="icon-file-group">
                                            <div class="icon-file">
                                                <i class="tio-edit"></i>
                                        <input type="file" name="logo" id="customFileEg1" class="custom-file-input"
                                        accept=".webp, .jpg, .png, .jpeg, .gif, .bmp, .tif, .tiff|image/*" required>
                                            </div>
                                        </div>
                                    </label>
                                </div>

                                <div class="__custom-upload-img">
                                    @php($icon = \App\Models\BusinessSetting::where('key', 'icon')->first())
                                    @php($icon = $icon->value ?? '')
                                    <label class="form-label">
                                        {{ translate('Store Cover') }}  <span class="text--primary">({{ translate('2:1') }})</span>
                                    </label>
                                    <label class="text-center position-relative">
                                        <img class="img--vertical min-height-170px min-width-170px onerror-image image--border" id="coverImageViewer"
                                        data-onerror-image="{{ asset('public/assets/admin/img/upload-img.png') }}"
                                        src="{{ $store->cover_photo_full_url ?? asset('public/assets/admin/img/upload-img.png') }}"
                                            alt="Fav icon" />
                                        <div class="icon-file-group">
                                            <div class="icon-file">
                                                <i class="tio-edit"></i>
                                                <input type="file" name="cover_photo" id="coverImageUpload"  class="custom-file-input"
                                                    accept=".webp, .jpg, .png, .jpeg, .gif, .bmp, .tif, .tiff|image/*">
                                            </div>
                                        </div>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title m-0 d-flex align-items-center">
                                <img class="mr-2 align-self-start w--20" src="{{asset('public/assets/admin/img/resturant.png')}}" alt="instructions">
                                <span>{{translate('store_information')}}</span>
                            </h4>
                        </div>
                        <div class="card-body">
                            <div class="row g-3 my-0">
                                <div class="col-md-6">
                                    <div class="form-group mb-0">
                                        <label class="input-label" for="tax">{{translate('messages.vat/tax')}} (%)</label>
                                        <input type="number" name="tax" class="form-control" placeholder="{{translate('messages.vat/tax')}}" min="0" step=".01" required value="{{$store->tax}}">
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="position-relative">
                                        <label class="input-label" for="tax">{{translate('Estimated Delivery Time ( Min & Maximum Time)')}}</label>
                                        <input type="text" id="time_view" value="{{$delivery_time_start}} to {{$delivery_time_end}} {{$delivery_time_type}}" class="form-control" readonly>
                                        <a href="javascript:void(0)" class="floating-date-toggler">&nbsp;</a>
                                        <span class="offcanvas"></span>
                                        <div class="floating--date" id="floating--date">
                                            <div class="card shadow--card-2">
                                                <div class="card-body">
                                                    <div class="floating--date-inner">
                                                        <div class="item">
                                                            <label class="input-label"
                                                                for="minimum_delivery_time">{{ translate('Minimum Time') }}</label>
                                                            <input id="minimum_delivery_time" type="number" name="minimum_delivery_time" value="{{$delivery_time_start}}" class="form-control h--45px" placeholder="{{ translate('messages.Ex :') }} 30"
                                                                pattern="^[0-9]{2}$" required value="{{ old('minimum_delivery_time') }}">
                                                        </div>
                                                        <div class="item">
                                                            <label class="input-label"
                                                                for="maximum_delivery_time">{{ translate('Maximum Time') }}</label>
                                                            <input id="maximum_delivery_time" type="number" name="maximum_delivery_time" value="{{$delivery_time_end}}" class="form-control h--45px" placeholder="{{ translate('messages.Ex :') }} 60"
                                                                pattern="[0-9]{2}" required value="{{ old('maximum_delivery_time') }}">
                                                        </div>
                                                        <div class="item smaller">
                                                            <select name="delivery_time_type" id="delivery_time_type" class="custom-select">
                                                                <option value="min" {{$delivery_time_type=='min'?'selected':''}}>{{translate('messages.minutes')}}</option>
                                                                <option value="hours" {{$delivery_time_type=='hours'?'selected':''}}>{{translate('messages.hours')}}</option>
                                                                <option value="days" {{$delivery_time_type=='days'?'selected':''}}>{{translate('messages.days')}}</option>
                                                            </select>
                                                        </div>
                                                        <div class="item smaller">
                                                            <button type="button" class="btn btn--primary delivery-time">{{ translate('done') }}</button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="row g-3 my-0">
                                <div class="col-lg-4">
                                    <div class="form-group">
                                        <label class="input-label" for="choice_zones">{{translate('messages.zone')}}<span
                                                class="form-label-secondary" data-toggle="tooltip" data-placement="right"
                            data-original-title="{{translate('messages.select_zone_for_map')}}"><img src="{{asset('/public/assets/admin/img/info-circle.svg')}}" alt="{{translate('messages.select_zone_for_map')}}"></span></label>
                                        <select name="zone_id" id="choice_zones" data-placeholder="{{translate('messages.select_zone')}}"
                                                class="form-control js-select2-custom get_zone_data">
                                            @foreach(\App\Models\Zone::active()->get() as $zone)
                                                @if(isset(auth('admin')->user()->zone_id))
                                                    @if(auth('admin')->user()->zone_id == $zone->id)
                                                        <option value="{{$zone->id}}" {{$store->zone_id == $zone->id? 'selected': ''}}>{{$zone->name}}</option>
                                                    @endif
                                                @else
                                                    <option value="{{$zone->id}}" {{$store->zone_id == $zone->id? 'selected': ''}}>{{$zone->name}}</option>
                                                @endif
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label class="input-label" for="latitude">{{translate('messages.latitude')}}
                                            <span
                                                class="form-label-secondary" data-toggle="tooltip" data-placement="right"
                                                data-original-title="{{translate('messages.store_lat_lng_warning')}}">
                                                <img src="{{asset('/public/assets/admin/img/info-circle.svg')}}" alt="{{translate('messages.store_lat_lng_warning')}}">
                                            </span>
                                        </label>
                                        <input type="text" id="latitude"
                                                name="latitude" class="form-control"
                                                placeholder="{{ translate('messages.Ex:') }} -94.22213" value="{{$store->latitude}}" required readonly>
                                    </div>
                                    <div class="form-group mb-5">
                                        <label class="input-label" for="longitude">{{translate('messages.longitude')}}
                                            <span
                                                class="form-label-secondary" data-toggle="tooltip" data-placement="right"
                                                data-original-title="{{translate('messages.store_lat_lng_warning')}}">
                                                <img src="{{asset('/public/assets/admin/img/info-circle.svg')}}" alt="{{translate('messages.store_lat_lng_warning')}}">
                                            </span>
                                        </label>
                                        <input type="text"
                                                name="longitude" class="form-control"
                                                placeholder="{{ translate('messages.Ex:') }} 103.344322" id="longitude" value="{{$store->longitude}}" required readonly>
                                    </div>
                                </div>
                                <div class="col-lg-8">
                                    <input id="pac-input" class="controls rounded"
                                        data-toggle="tooltip" data-placement="right" data-original-title="{{ translate('messages.search_your_location_here') }}" type="text" placeholder="{{ translate('messages.search_here') }}" />
                                    <div id="map"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-12">
    <div class="card">
        <div class="card-header">
            <h4 class="card-title m-0 d-flex align-items-center">
                <img class="mr-2 align-self-start w--20" src="{{asset('public/assets/admin/img/resturant.png')}}" alt="instructions">
                <span>{{translate('Sabores de la ciudad')}}</span>
            </h4>
        </div>
        <div class="card-body">
            {{-- ======================================================================= --}}
            {{-- ============== INICIO DE NUEVOS CAMPOS PARA TIENDA ================ --}}
            {{-- ======================================================================= --}}

            @php($store_category_ids = $store->categories->pluck('id')->toArray())
            <div class="row">
                <div class="col-md-4 col-sm-6">
                    <div class="form-group">
                        <label class="input-label" for="category_ids">{{__('Categorias')}}</label>
                        <select name="category_ids[]" id="category_ids" class="form-control js-select2-custom" multiple="multiple" required>
                            <option value="" disabled>{{__('messages.select_categories')}}</option>
                            @foreach(\App\Models\Category::where(['position'=>0,'status'=>1])->get() as $category)
                                <option value="{{$category->id}}" {{ in_array($category->id, $store_category_ids) ? 'selected' : '' }}>{{$category->name}}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                
                <div class="col-md-4 col-sm-6">
                    <div class="form-group">
                        <label class="input-label" for="serves_alcohol">{{__('Sirves alcohol')}}</label>
                        <select name="serves_alcohol" class="form-control">
                            <option value="1" {{$store->serves_alcohol ? 'selected' : ''}}>{{__('messages.yes')}}</option>
                            <option value="0" {{!$store->serves_alcohol ? 'selected' : ''}}>{{__('messages.no')}}</option>
                        </select>
                    </div>
                </div>
                <div class="col-md-4 col-sm-6">
                    <div class="form-group">
                        <label class="input-label" for="average_cost_per_person">{{__('Costo por persona')}} ($)</label>
                        <input type="number" name="average_cost_per_person" class="form-control" placeholder="Ej: 250" value="{{ old('average_cost_per_person') }}" step="0.01" min="0">
                    </div>
                </div>
            </div>
            <div class="form-group">
                <label class="input-label" for="description">{{ __('Descripción del negocio') }}</label>
                <textarea name="description" id="description" class="form-control" rows="5" maxlength="1000" required>{{ old('description', $store->description ?? '') }}</textarea>
                <small class="form-text text-muted">
                    Describe tu negocio. Para una buena presentacion usa maximo 4 lineas
                </small>
                @error('description')
                    <div class="text-danger mt-1">{{ $message }}</div>
                @enderror
            </div>
            @if(auth('admin')->user()->role_id == 1)
            <div class="row">
                <div class="col-md-4">
                    <div class="form-group">
                        <label class="input-label text-danger" for="has_guarantee_seal">{{__('Sello de garantia')}} (Solo el administrador puede cambiar el estado)</label>
                        <select name="has_guarantee_seal" class="form-control">
                            <option value="1" {{$store->has_guarantee_seal ? 'selected' : ''}}>{{__('messages.yes')}}</option>
                            <option value="0" {{!$store->has_guarantee_seal ? 'selected' : ''}}>{{__('messages.no')}}</option>
                        </select>
                    </div>
                </div>
            </div>
            
            @endif
            {{-- ================== INICIO: GALERÍA Y MENÚ (CÓDIGO CORREGIDO E INTEGRADO) ================= --}}
<div class="col-lg-12">
    <div class="card shadow--card-2 mt-2">
        <div class="card-header">
            <h5 class="card-title">
                <span class="card-header-icon mr-1"><i class="tio-dashboard"></i></span>
                <span>{{translate('Galeria & Menu')}}</span>
            </h5>
        </div>
        <div class="card-body">
            <div class="row">
                {{-- SECCIÓN DE GALERÍA --}}
                <div class="col-md-6">
                    <h5 class="mb-3">Galería</h5>
                    <div class="form-group mb-4">
                        <label class="form-label">Añadir nuevas imágenes (múltiples):</label>
                        {{-- Este input es parte del formulario principal --}}
                        <input type="file" name="gallery[]" class="form-control" multiple>
                    </div>
                    @if($store->galleryMedia && $store->galleryMedia->count() > 0)
                        <div class="mb-3">
                            <label>Imágenes actuales (arrastra para reordenar, clic en la X para borrar):</label>
                            <div id="gallery-sortable" class="d-flex flex-wrap" style="gap:10px;" data-vendor-id="{{ $store->vendor_id }}">
                                @foreach($store->galleryMedia->sortBy('display_order') as $image)
                                    <div class="gallery-item" data-id="{{ $image->id }}" style="position:relative; margin: 8px; cursor:move; border: 1px solid #ddd; border-radius: 8px; overflow: hidden;">
                                        <img src="{{ $image->full_url }}" alt="Imagen de galería" width="110" height="110" style="object-fit:cover;">
                                        <button type="button" class="delete-gallery-img btn btn-danger btn-sm" data-id="{{ $image->id }}" style="position:absolute; top:2px; right:2px; background:rgba(255,0,0,0.7); color:white; border:none; border-radius:50%; width:24px; height:24px; line-height:1; padding:0; font-size: 14px; font-weight: bold;">×</button>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <p>Esta tienda aún no tiene imágenes en la galería.</p>
                    @endif
                </div>

                {{-- SECCIÓN DE MENÚ --}}
                <div class="col-md-6">
                    <h5 class="mb-3">Menú</h5>
                    <div class="form-group mb-4">
                        <label class="form-label">Añadir imagen del menú: (multiples)</label>
                         {{-- Este input es parte del formulario principal --}}
                        <input type="file" name="menu_photo[]" class="form-control" multiple>
                    </div>
                    @if($store->menuMedia && $store->menuMedia->count() > 0)
                        <div class="mb-3">
                            <label>Imagen actual del menú:</label>
                            <div id="menu-container" class="d-flex flex-wrap" style="gap:10px;" data-vendor-id="{{ $store->vendor_id }}">
                                @foreach($store->menuMedia as $image)
                                    <div class="menu-item" data-id="{{ $image->id }}" style="position:relative; margin: 8px; border: 1px solid #ddd; border-radius: 8px; overflow: hidden;">
                                        <img src="{{ $image->full_url }}" width="180" height="90" style="object-fit:cover;">
                                        <button type="button" class="delete-menu-img btn btn-danger btn-sm" data-id="{{ $image->id }}" style="position:absolute; top:2px; right:2px; background:rgba(255,0,0,0.7); color:white; border:none; border-radius:50%; width:24px; height:24px; line-height:1; padding:0; font-size: 14px; font-weight: bold;">×</button>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @else
                        <p>Esta tienda aún no tiene una imagen de menú.</p>
                    @endif
                </div>
            </div>
            <div id="gallery-feedback" class="mt-3"></div>
        </div>
    </div>
</div>
{{-- ================== FIN: GALERÍA Y MENÚ (CÓDIGO CORREGIDO E INTEGRADO) ================= --}}
        </div>
    </div>
</div>

                <div class="col-lg-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title m-0 d-flex align-items-center">
                                <span class="card-header-icon mr-2"><i class="tio-user"></i></span>
                                <span>{{translate('messages.owner_information')}}</span>
                            </h4>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-4 col-sm-6">
                                    <div class="form-group mb-0">
                                        <label class="input-label" for="f_name">{{translate('messages.first_name')}}</label>
                                        <input type="text" name="f_name" class="form-control" placeholder="{{translate('messages.first_name')}}"
                                                value="{{$store->vendor->f_name}}"  required>
                                    </div>
                                </div>
                                <div class="col-md-4 col-sm-6">
                                    <div class="form-group mb-0">
                                        <label class="input-label" for="l_name">{{translate('messages.last_name')}}</label>
                                        <input type="text" name="l_name" class="form-control" placeholder="{{translate('messages.last_name')}}"
                                        value="{{$store->vendor->l_name}}"  required>
                                    </div>
                                </div>
                                <div class="col-md-4 col-sm-6">
                                    <div class="form-group mb-0">
                                        <label class="input-label" for="phone">{{translate('messages.phone')}}</label>
                                        <input type="tel" id="phone" name="phone" class="form-control"
                                        placeholder="{{ translate('messages.Ex:') }} 017********" value="{{$store->vendor->phone}}"
                                        required>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-12">
                    <div class="card">
                        <div class="card-header">
                            <h4 class="card-title m-0 d-flex align-items-center">
                                <span class="card-header-icon mr-2"><i class="tio-user"></i></span>
                                <span>{{translate('messages.account_information')}}</span>
                            </h4>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-md-4 col-sm-6">
                                    <div class="form-group mb-0">
                                        <label class="input-label" for="exampleFormControlInput1">{{translate('messages.email')}}</label>
                                        <input type="email" name="email" class="form-control" placeholder="{{ translate('messages.Ex:') }} ex@example.com" value="{{$store->email}}" required>
                                    </div>
                                </div>
                                <div class="col-md-4 col-sm-6">
                                    <div class="js-form-message form-group mb-0">
                                        <label class="input-label" for="signupSrPassword">{{ translate('password') }}<span class="form-label-secondary" data-toggle="tooltip" data-placement="right"
                                 data-original-title="{{ translate('messages.Must_contain_at_least_one_number_and_one_uppercase_and_lowercase_letter_and_symbol,_and_at_least_8_or_more_characters') }}"><img src="{{ asset('/public/assets/admin/img/info-circle.svg') }}" alt="{{ translate('messages.Must_contain_at_least_one_number_and_one_uppercase_and_lowercase_letter_and_symbol,_and_at_least_8_or_more_characters') }}"></span></label>

                                        <div class="input-group input-group-merge">
                                            <input type="password" class="js-toggle-password form-control" name="password" id="signupSrPassword" pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}" title="{{ translate('messages.Must_contain_at_least_one_number_and_one_uppercase_and_lowercase_letter_and_symbol,_and_at_least_8_or_more_characters') }}"
                                            placeholder="{{ translate('messages.password_length_placeholder', ['length' => '8+']) }}"
                                            aria-label="8+ characters required"
                                            data-msg="Your password is invalid. Please try again."
                                            data-hs-toggle-password-options='{
                                            "target": [".js-toggle-password-target-1", ".js-toggle-password-target-2"],
                                            "defaultClass": "tio-hidden-outlined",
                                            "showClass": "tio-visible-outlined",
                                            "classChangeTarget": ".js-toggle-passowrd-show-icon-1"
                                            }'>
                                            <div class="js-toggle-password-target-1 input-group-append">
                                                <a class="input-group-text" href="javascript:;">
                                                    <i class="js-toggle-passowrd-show-icon-1 tio-visible-outlined"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-4 col-sm-6">
                                    <div class="js-form-message form-group mb-0">
                                        <label class="input-label" for="signupSrConfirmPassword">{{ translate('messages.Confirm Password') }}</label>

                                        <div class="input-group input-group-merge">
                                        <input type="password" class="js-toggle-password form-control" name="confirmPassword" id="signupSrConfirmPassword" pattern="(?=.*\d)(?=.*[a-z])(?=.*[A-Z]).{8,}" title="{{ translate('messages.Must_contain_at_least_one_number_and_one_uppercase_and_lowercase_letter_and_symbol,_and_at_least_8_or_more_characters') }}"
                                        placeholder="{{ translate('messages.password_length_placeholder', ['length' => '8+']) }}"
                                        aria-label="8+ characters required"                                      data-msg="Password does not match the confirm password."
                                                data-hs-toggle-password-options='{
                                                "target": [".js-toggle-password-target-1", ".js-toggle-password-target-2"],
                                                "defaultClass": "tio-hidden-outlined",
                                                "showClass": "tio-visible-outlined",
                                                "classChangeTarget": ".js-toggle-passowrd-show-icon-2"
                                                }'>
                                        <div class="js-toggle-password-target-2 input-group-append">
                                            <a class="input-group-text" href="javascript:;">
                                            <i class="js-toggle-passowrd-show-icon-2 tio-visible-outlined"></i>
                                            </a>
                                        </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-12">
                    <div class="btn--container justify-content-end">
                        <button type="reset" id="reset_btn" class="btn btn--reset">{{translate('messages.reset')}}</button>
                        <button type="submit" class="btn btn--primary">{{translate('messages.submit')}}</button>
                    </div>
                </div>
            </div>
        </form>
    </div>

@endsection

@push('script_2')
    {{-- Scripts originales de tu plantilla --}}
    <script src="{{asset('public/assets/admin/js/spartan-multi-image-picker.js')}}"></script>
    <script src="https://polyfill.io/v3/polyfill.min.js?features=default"></script>
    <script src="https://maps.googleapis.com/maps/api/js?key={{\App\Models\BusinessSetting::where('key', 'map_api_key')->first()->value}}&libraries=places&callback=initMap&v=3.45.8"></script>
    
    {{-- AÑADIMOS JQUERY UI (necesario para el drag-and-drop). Se asume que jQuery ya está cargado en tu layout principal. --}}
    <script src="https://code.jquery.com/ui/1.13.2/jquery-ui.js"></script>

    <script>
        "use strict";
        
        // Se envuelve todo en $(document).ready() para asegurar que el HTML está cargado antes de ejecutar el JS.
        $(document).ready(function () {
            
            // Tu código original para prevenir el Enter
            $("#vendor_form").on('keydown', function(e){
                if (e.keyCode === 13) { e.preventDefault(); }
            });

            // Tu código original para el toggle de fecha
            $('.offcanvas').on('click', function(){
                $('.offcanvas, .floating--date').removeClass('active');
            });
            $('.floating-date-toggler').on('click', function(){
                $('.offcanvas, .floating--date').toggleClass('active');
            });

            // Tu código original del Spartan Picker
            if ($("#coba").length) { // Se verifica que el elemento exista antes de inicializar
                $("#coba").spartanMultiImagePicker({
                    fieldName: 'identity_image[]', maxCount: 5, rowHeight: '120px', groupClassName: 'col-lg-2 col-md-4 col-sm-4 col-6', maxFileSize: '',
                    placeholderImage: { image: '{{asset('public/assets/admin/img/400x400/img2.jpg')}}', width: '100%' },
                    dropFileLabel: "Drop Here",
                    onExtensionErr: function () { toastr.error('{{translate('messages.please_only_input_png_or_jpg_type_file')}}', { CloseButton: true, ProgressBar: true }); },
                    onSizeErr: function () { toastr.error('{{translate('messages.file_size_too_big')}}', { CloseButton: true, ProgressBar: true }); }
                });
            }

            // ================================================================= //
            // ============== NUEVA LÓGICA PARA LA GALERÍA Y MENÚ ================ //
            // ================================================================= //
            const vendorId = $('#gallery-sortable').data('vendor-id') || $('#menu-container').data('vendor-id');
            const feedbackDiv = $('#gallery-feedback');

            if (vendorId) {
                // Lógica de borrado de imagen de galería
                $('#gallery-sortable').on('click', '.delete-gallery-img', function () {
                    if (!confirm('¿Estás seguro de que quieres eliminar esta imagen?')) return;
                    const button = $(this);
                    const mediaId = button.data('id');
                    const galleryItem = button.closest('.gallery-item');
                    const url = `/admin/vendor/${vendorId}/gallery/${mediaId}`;
                    $.ajax({
                        type: 'DELETE', url: url, data: { '_token': '{{ csrf_token() }}' },
                        success: function (response) {
                            if (response.success) {
                                galleryItem.fadeOut(300, function() { $(this).remove(); });
                                feedbackDiv.html('<div class="alert alert-success mt-2">Imagen eliminada.</div>').fadeIn().delay(3000).fadeOut();
                            }
                        }
                    });
                });

                // Lógica de borrado de imagen de menú
                $('#menu-container').on('click', '.delete-menu-img', function () {
                    if (!confirm('¿Estás seguro de que quieres eliminar esta imagen?')) return;
                    const button = $(this);
                    const mediaId = button.data('id');
                    const menuItem = button.closest('.menu-item');
                    const url = `/admin/vendor/${vendorId}/menu/${mediaId}`;
                    $.ajax({
                        type: 'DELETE', url: url, data: { '_token': '{{ csrf_token() }}' },
                        success: function (response) {
                            if (response.success) {
                                menuItem.fadeOut(300, function() { $(this).remove(); });
                                feedbackDiv.html('<div class="alert alert-success mt-2">Imagen de menú eliminada.</div>').fadeIn().delay(3000).fadeOut();
                            }
                        }
                    });
                });

                // Lógica de reordenamiento de galería (Drag & Drop con jQuery UI)
                if ($('#gallery-sortable').length > 0) {
                    $('#gallery-sortable').sortable({
                        update: function (event, ui) {
                            const order = $(this).sortable('toArray', { attribute: 'data-id' });
                            const url = `/admin/vendor/${vendorId}/gallery/reorder`;
                            $.ajax({
                                type: 'POST', url: url, data: { '_token': '{{ csrf_token() }}', 'order': order },
                                success: function(response){
                                    if(response.status === 'ok'){
                                        feedbackDiv.html('<div class="alert alert-success mt-2">Orden guardado.</div>').fadeIn().delay(2000).fadeOut();
                                    }
                                }
                            });
                        }
                    });
                }
            }
        }); // Fin de $(document).ready()

        // Tu código original para previsualizar imágenes (fuera de document.ready está bien)
        function readURL(input, viewer) {
            if (input.files && input.files[0]) {
                let reader = new FileReader();
                reader.onload = function (e) { $('#'+viewer).attr('src', e.target.result); }
                reader.readAsDataURL(input.files[0]);
            }
        }
        $("#customFileEg1").change(function () { readURL(this, 'viewer'); });
        $("#coverImageUpload").change(function () { readURL(this, 'coverImageViewer'); });
        
        // Tu código original del mapa de Google
        let map;
        let zonePolygon = null;
        function initMap() {
            let myLatlng = { lat: {{$store->latitude}}, lng: {{$store->longitude}} };
            map = new google.maps.Map(document.getElementById("map"), { zoom: 13, center: myLatlng });
            new google.maps.Marker({ position: myLatlng, map, title: "{{$store->name}}" });
            const input = document.getElementById("pac-input");
            const searchBox = new google.maps.places.SearchBox(input);
            map.controls[google.maps.ControlPosition.TOP_CENTER].push(input);
            searchBox.addListener("places_changed", () => {
                const places = searchBox.getPlaces();
                if (places.length == 0) return;
                const bounds = new google.maps.LatLngBounds();
                places.forEach((place) => {
                    if (!place.geometry || !place.geometry.location) return;
                    document.getElementById('latitude').value = place.geometry.location.lat();
                    document.getElementById('longitude').value = place.geometry.location.lng();
                    if (place.geometry.viewport) { bounds.union(place.geometry.viewport); } else { bounds.extend(place.geometry.location); }
                });
                map.fitBounds(bounds);
            });
            let initial_zone_id = $('#choice_zones').val();
            if(initial_zone_id) drawZone(initial_zone_id);
        }

        function drawZone(zone_id){
            $.get({
                url: '{{url('/')}}/admin/zone/get-coordinates/'+zone_id,
                dataType: 'json',
                success: function (data) {
                    if(zonePolygon) zonePolygon.setMap(null);
                    zonePolygon = new google.maps.Polygon({ paths: data.coordinates, strokeColor: "#FF0000", strokeOpacity: 0.8, strokeWeight: 2, fillColor: 'white', fillOpacity: 0 });
                    zonePolygon.setMap(map);
                    map.setCenter(data.center);
                },
            });
        }
        $('.get_zone_data').on('change',function (){
            drawZone($(this).val());
        });

        // Tu código original que faltaba
        $('#reset_btn').click(function(){ /* tu código de reset */ });
        $('#module_id').select2({ /* tu código de select2 */ });
        $('.delivery-time').on('click',function (){ /* tu código de delivery time */ });
    </script>
@endpush