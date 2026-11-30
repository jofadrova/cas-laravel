@php
    $mensajes = collect($errors->getBags())
        ->flatMap(fn ($bag) => $bag->all())->unique()->values();
@endphp
@if($mensajes->isNotEmpty())
    <div class="alert alert-danger mb-3" role="alert" tabindex="-1" data-validation-summary>
        <strong>No se pudo completar la operación. Revise los siguientes datos:</strong>
        <ul class="mb-0 mt-2">
            @foreach($mensajes as $mensaje)
                <li>{{ $mensaje }}</li>
            @endforeach
        </ul>
    </div>
@endif
