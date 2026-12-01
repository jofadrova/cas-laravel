@php($editing = isset($institution))
<div class="institution-form-intro"><div><p class="eyebrow">Identidad institucional</p><h2>Datos generales</h2><p>Esta información identificará a la institución en documentos y hojas de ruta.</p></div></div>
<div class="form-grid institution-fields">
    <div class="form-field form-span-2"><label for="name">Nombre de la institución</label><input id="name" name="name" value="{{ old('name', $institution->name ?? '') }}" autofocus placeholder="Ej. Ministerio de Gestión Institucional">@error('name')<p class="field-error">{{ $message }}</p>@enderror</div>
    <div class="form-field"><label for="full_acronym">Sigla completa</label><input id="full_acronym" name="full_acronym" value="{{ old('full_acronym', $institution->full_acronym ?? '') }}" placeholder="Ej. MGI">@error('full_acronym')<p class="field-error">{{ $message }}</p>@enderror</div>
    <div class="form-field"><label for="route_code">Código de hoja de ruta</label><input id="route_code" name="route_code" value="{{ old('route_code', $institution->route_code ?? '') }}" autocapitalize="characters" placeholder="MGI"><small>Exactamente 3 letras o números. Se guardará en mayúsculas.</small>@error('route_code')<p class="field-error">{{ $message }}</p>@enderror</div>
    <div class="form-field form-span-2"><label for="address">Dirección</label><input id="address" name="address" value="{{ old('address', $institution->address ?? '') }}" placeholder="Calle, número, zona y ciudad">@error('address')<p class="field-error">{{ $message }}</p>@enderror</div>
    <div class="form-field"><label for="phones">Teléfonos</label><input id="phones" name="phones" value="{{ old('phones', $institution->phones ?? '') }}" placeholder="Ej. +591 2 2123456, interno 101">@error('phones')<p class="field-error">{{ $message }}</p>@enderror</div>
    <div class="form-field"><label for="active">Estado</label><select id="active" name="active"><option value="1" @selected((string)old('active', (int)($institution->active ?? true)) === '1')>Activa</option><option value="0" @selected((string)old('active', (int)($institution->active ?? true)) === '0')>Inactiva</option></select>@error('active')<p class="field-error">{{ $message }}</p>@enderror</div>
</div>
<div class="form-divider"></div>
<div class="logo-upload-section">
    <div><p class="eyebrow">Identidad visual</p><h2>Logo institucional</h2><p>PNG, JPG o WebP de hasta 2 MB. Recomendado: fondo transparente y formato cuadrado.</p></div>
    <div class="logo-control">
        @if($editing && $institution->logo_path)<img class="logo-preview" src="{{ Storage::url($institution->logo_path) }}" alt="Logo actual de {{ $institution->name }}">@else<span class="logo-placeholder">LOGO</span>@endif
        <div><input class="file-input" id="logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp"><label class="file-button" for="logo">Seleccionar imagen</label>@if($editing && $institution->logo_path)<label class="remove-check"><input type="checkbox" name="remove_logo" value="1"> Eliminar logo actual</label>@endif @error('logo')<p class="field-error">{{ $message }}</p>@enderror</div>
    </div>
</div>
<div class="form-actions"><a href="{{ $editing ? route('correspondencia.admin.institutions.show', $institution) : route('correspondencia.admin.institutions.index') }}">Cancelar</a><button class="primary-action" type="submit"><i class="bi bi-save me-1" aria-hidden="true"></i>{{ $editing ? 'Guardar cambios' : 'Crear institución' }}</button></div>
