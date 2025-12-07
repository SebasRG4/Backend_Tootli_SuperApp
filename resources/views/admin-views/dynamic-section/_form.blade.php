{{-- Muestra errores de validación si los hay --}}
@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="list-unstyled">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="form-group">
    <label class="input-label" for="title">Título</label>
    <input type="text" name="title" id="title" class="form-control" value="{{ old('title', $dynamicSection->title ?? '') }}" required placeholder="Ej: Ofertas de la Semana">
</div>

<div class="form-group">
    <label class="input-label" for="subtitle">Subtítulo (Opcional)</label>
    <input type="text" name="subtitle" id="subtitle" class="form-control" value="{{ old('subtitle', $dynamicSection->subtitle ?? '') }}" placeholder="Ej: Los mejores precios para ti">
</div>

<div class="form-group">
    <label class="input-label">Imagen de la Sección (Opcional)</label>
    <div>
        <div class="row" id="image_viewer"></div>
    </div>
    <div class="custom-file">
        <input type="file" name="image" id="customFileEg1" class="custom-file-input" accept=".jpg, .png, .jpeg, .gif, .bmp, .tif, .tiff|image/*">
        <label class="custom-file-label" for="customFileEg1">Seleccionar archivo</label>
    </div>
</div>

@if(isset($dynamicSection) && $dynamicSection->image_url)
    <div class="form-group">
        <label>Imagen Actual:</label>
        <div>
            <img height="200" src="{{ \App\CentralLogics\Helpers::get_full_url('dynamic_section', $dynamicSection->image_url, 'public') }}" alt="Imagen de la sección">
        </div>
    </div>
@endif

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label class="input-label" for="module_id">Módulo</label>
            <select name="module_id" id="module_id" class="form-control js-select2-custom" required>
                <option value="" disabled selected>Selecciona un módulo</option>
                @foreach($modules as $module)
                    <option value="{{ $module->id }}" {{ (isset($dynamicSection) && $dynamicSection->module_id == $module->id) ? 'selected' : '' }}>
                        {{ $module->module_name }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label class="input-label" for="priority">Prioridad (número más alto se muestra primero)</label>
            <input type="number" name="priority" id="priority" class="form-control" value="{{ old('priority', $dynamicSection->priority ?? 1) }}" required min="0">
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label class="input-label" for="start_date">Fecha de Inicio</label>
            <input type="datetime-local" name="start_date" id="start_date" class="form-control" value="{{ old('start_date', isset($dynamicSection) && $dynamicSection->start_date ? \Carbon\Carbon::parse($dynamicSection->start_date)->format('Y-m-d\TH:i') : '') }}" required>
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label class="input-label" for="end_date">Fecha de Fin</label>
            <input type="datetime-local" name="end_date" id="end_date" class="form-control" value="{{ old('end_date', isset($dynamicSection) && $dynamicSection->end_date ? \Carbon\Carbon::parse($dynamicSection->end_date)->format('Y-m-d\TH:i') : '') }}" required>
        </div>
    </div>
</div>

<div class="form-group">
    <label class="input-label" for="items">Productos (requerido)</label>
    <select name="items[]" id="items" class="form-control js-select2-custom" multiple="multiple" required data-placeholder="Busca y selecciona productos">
        @foreach ($items as $item)
            <option value="{{ $item->id }}" 
                {{-- Verifica si el item debe estar pre-seleccionado en modo edición --}}
                @if(isset($dynamicSection) && $dynamicSection->items->contains($item->id))
                    selected
                @endif
            >
                {{ $item->name }} (ID: {{ $item->id }})
            </option>
        @endforeach
    </select>
</div>

<div class="form-group">
    <label>Estado</label>
    <div class="d-flex flex-wrap">
        <label class="toggle-switch toggle-switch-sm d-flex justify-content-between border rounded px-4 py-2" for="is_active">
            <span class="pr-2">Activa</span>
            <input type="checkbox" class="toggle-switch-input" name="is_active" value="1" id="is_active" {{ isset($dynamicSection) ? ($dynamicSection->is_active ? 'checked' : '') : 'checked' }}>
            <span class="toggle-switch-label">
                <span class="toggle-switch-indicator"></span>
            </span>
        </label>
    </div>
</div>

<hr>

<div class="d-flex justify-content-end">
    <a href="{{ route('admin.dynamic-section.index') }}" class="btn btn-secondary mr-2">Cancelar</a>
    <button type="submit" class="btn btn-primary">{{ $buttonText }}</button>
</div>