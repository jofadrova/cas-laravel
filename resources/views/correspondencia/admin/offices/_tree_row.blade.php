<div class="hierarchy-row {{ $depth === 0 ? 'hierarchy-root' : '' }}" style="--depth: {{ $depth }}">
    <div class="hierarchy-main"><span class="hierarchy-node">{{ $depth === 0 ? 'C' : $depth }}</span><span><strong>{{ $office->name }}</strong><small>{{ $office->acronym ?: 'Sin sigla' }} · Código {{ $office->document_code }}</small></span></div>
    <span class="status-pill {{ $office->active ? 'status-active' : 'status-inactive' }}">{{ $office->active ? 'Activa' : 'Inactiva' }}</span>
    <span class="hierarchy-order">Orden {{ $office->sort_order }}</span>
    <div class="actions-cell"><a href="{{ route('correspondencia.admin.offices.show', [$institution, $office]) }}">Ver</a><a href="{{ route('correspondencia.admin.offices.edit', [$institution, $office]) }}">Editar</a><a href="{{ route('correspondencia.admin.offices.create', [$institution, 'parent_id' => $office->id]) }}">＋ Dependencia</a></div>
</div>
@foreach($office->treeChildren as $child)@include('correspondencia.admin.offices._tree_row', ['office' => $child, 'depth' => $depth + 1])@endforeach
