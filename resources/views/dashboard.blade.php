<x-app-layout>
    <x-slot name="header"><h2 class="font-semibold text-xl text-white leading-tight">Dashboard</h2></x-slot>
    <div class="row g-4 mb-4">
    <!-- USD -->
    <div class="col-md-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 h-100 border-top border-4 border-success">
            <div class="card-body">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <div class="text-muted small">DÓLAR (USD)</div>
                        <div class="display-6 fw-bold text-success">
                            {{ number_format($exchangeRate?->usd_bob ?? 0,2) }}
                        </div>
                        @if($exchangeRate?->usd_variation)
                            <small class="{{ $exchangeRate->usd_variation >=0 ? 'text-success':'text-danger' }}">
                                <i class="bi {{ $exchangeRate->usd_variation >=0 ? 'bi-arrow-up':'bi-arrow-down' }}"></i>
                                {{ number_format(abs($exchangeRate->usd_variation),4) }}
                                ({{ number_format(abs($exchangeRate->usd_variation_percent),2) }}%)
                            </small>
                        @endif
                    </div>
                    <i class="bi bi-currency-dollar text-success" style="font-size:55px;opacity:.20"></i>
                </div>
            </div>
        </div>
    </div>
    <!-- UFV -->
    <div class="col-md-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 h-100 border-top border-4 border-primary">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="text-muted small">
                            UFV
                        </div>
                        <div class="display-6 fw-bold text-primary">
                            {{ number_format($exchangeRate?->ufv_bob ?? 0,4) }}
                        </div>
                    </div>
                    <i class="bi bi-graph-up-arrow text-primary" style="font-size:55px;opacity:.20"></i>
                </div>
            </div>
        </div>
    </div>
    <!-- Promedio USD -->
    <div class="col-md-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 h-100 border-top border-4 border-warning">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="text-muted small">
                            PROMEDIO USD
                        </div>
                        <div class="display-6 fw-bold text-warning">
                            {{ number_format($monthlyAverage['usd'],2) }}
                        </div>
                    </div>
                    <i class="bi bi-bar-chart text-warning" style="font-size:55px;opacity:.20"></i>
                </div>
            </div>
        </div>
    </div>
    <!-- Promedio UFV -->
    <div class="col-md-6 col-xl-3">
        <div class="card border-0 shadow-sm rounded-4 h-100 border-top border-4 border-secondary">
            <div class="card-body">
                <div class="d-flex justify-content-between">
                    <div>
                        <div class="text-muted small">
                            PROMEDIO UFV
                        </div>
                        <div class="display-6 fw-bold text-secondary">
                            {{ number_format($monthlyAverage['ufv'],4) }}
                        </div>
                    </div>
                    <i class="bi bi-calendar3 text-secondary" style="font-size:55px;opacity:.20"></i>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="row mt-4">
    <div class="col-lg-8">
        <div class="card shadow-sm border-0 rounded-4 h-100">
            <div class="card-header bg-white d-flex justify-content-between align-items-center gap-2 flex-wrap">
                <strong>Evolución del USD</strong>
                <span id="chartMonthLabel" class="small text-muted"></span>
            </div>
            <div class="card-body" style="height:350px">
                <canvas id="usdChart"></canvas>
            </div>
        </div>
    </div>
    <div class="col-xl-4">
    <div class="card shadow-sm border-0 rounded-4 h-100">
        <div class="card-header bg-white">
            <strong>Últimas cotizaciones</strong>
            <div class="d-flex gap-2 mt-2">
                <select id="quotationMonth" class="form-select form-select-sm" aria-label="Mes de las cotizaciones"></select>
                <button id="downloadQuotations" type="button" class="btn btn-sm btn-outline-success text-nowrap">
                    <i class="bi bi-download me-1"></i>Descargar
                </button>
            </div>
        </div>
        <div class="cotizaciones-scroll">
            <table class="table table-sm table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Fecha</th>
                        <th class="text-end">USD/BOB</th>
                    </tr>
                </thead>
                <tbody id="quotationTableBody"></tbody>
            </table>
        </div>
    </div>
</div>
</div>
@include('dashboard.correspondencia')
</x-app-layout>
<script>
(() => {
const onPageReady = callback => document.addEventListener('livewire:navigated', callback, { once: true });
onPageReady( () => {

    initDashboard(@json($history->map(fn ($item) => [
        'date' => $item->rate_date->format('Y-m-d'),
        'usd' => (float) $item->usd_bob,
    ])->values()));

});

})();
</script>
