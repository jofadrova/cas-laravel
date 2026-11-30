@props(['name', 'label', 'value' => null, 'required' => false, 'showErrors' => true])

<div class="mb-3 position-relative scas-papeleta">
    <label for="papeleta-{{ $name }}" class="form-label">{{ $label }}</label>
     <input type="hidden" name="{{ $name }}" class="scas-id" value="{{ old($name, $value) }}">
<small class="text-danger">
</small>
    <input
        type="text"
        id="papeleta-{{ $name }}"
        class="form-control scas-papeleta-input @error($name) is-invalid @enderror"
        autocomplete="off"
        spellcheck="false"
        placeholder="Ingrese la papeleta..."
        data-url="{{ route('socios.buscar') }}"
        >
        @if($showErrors)
        @error($name)
        <div class="invalid-feedback d-block">
            {{ $message }}
        </div>
        @enderror
        @endif
    <div class="list-group position-absolute w-100 shadow scas-resultados"
         style="z-index:1055;display:none;">
    </div>

    <div class="form-text scas-nombre fw-semibold text-primary mt-1">

    </div>


</div>
