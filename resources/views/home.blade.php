@extends("layouts.master")

@section('page_css')
<style>
    .dashboard-card {
        background-color: #fff;
        border: 1px solid rgba(0, 0, 0, 0.08);
        border-radius: 12px;
        box-shadow: none;
    }

    .dashboard-card > .card-header {
        background-color: transparent;
        border-bottom: 1px solid rgba(0, 0, 0, 0.06);
        border-radius: 12px 12px 0 0;
    }

    .dashboard-label {
        color: var(--bs-secondary-color);
        font-size: 0.8rem;
        font-weight: 600;
        letter-spacing: 0.03em;
        text-transform: uppercase;
    }

    .dashboard-figure {
        font-size: 2rem;
        font-weight: 700;
        line-height: 1.2;
    }

    .dashboard-chart {
        position: relative;
    }

    .dashboard-bar-track {
        background-color: rgba(0, 0, 0, 0.05);
        border-radius: 4px;
        height: 6px;
        overflow: hidden;
    }

    .dashboard-bar {
        border-radius: 4px;
        height: 100%;
    }

    .dashboard-dot {
        border-radius: 50%;
        display: inline-block;
        height: 10px;
        margin-right: 4px;
        width: 10px;
    }

    .dashboard-chart {
        height: 320px;
    }

    @media (max-width: 575.98px) {
        .dashboard-chart {
            height: 260px;
        }
    }

    .dash-greeting {
        font-size: 1.75rem;
        font-weight: 800;
    }

    .dash-period {
        background-color: #FFFFFF;
        border: 1px solid var(--abg-border, #E7E3D9);
        border-radius: 12px;
        display: inline-flex;
        padding: 4px;
    }

    .dash-period a {
        align-items: center;
        border-radius: 9px;
        color: var(--abg-text, #141414);
        display: inline-flex;
        font-size: 0.875rem;
        font-weight: 700;
        min-height: 36px;
        padding: 0 14px;
        text-decoration: none;
    }

    .dash-period a.active {
        background-color: var(--abg-black, #0B0B0B);
        color: #FFFFFF;
    }

    .dash-action {
        align-items: center;
        border-radius: 12px;
        font-size: 0.875rem;
        font-weight: 800;
        gap: 6px;
        min-height: 44px;
        padding: 0 18px;
        text-decoration: none;
    }

    .dash-action-gold {
        background-color: var(--abg-gold, #C9A13F);
        color: #0B0B0B;
    }

    .dash-action-gold:hover {
        background-color: var(--abg-gold-hover, #B8892B);
        color: #0B0B0B;
    }

    .dash-action-black {
        background-color: var(--abg-black, #0B0B0B);
        color: #FFFFFF;
    }

    .dash-action-black:hover {
        background-color: #2A2A2A;
        color: #FFFFFF;
    }

    .dash-cash {
        background-color: var(--abg-black, #0B0B0B);
        border-radius: 12px;
        color: #FFFFFF;
        display: flex;
        flex-direction: column;
        gap: 8px;
        padding: 20px;
    }

    .dash-cash-label {
        color: #BDBDBD;
        font-size: 0.8rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
    }

    .dash-cash-amount {
        color: var(--abg-gold, #C9A13F);
        font-size: 2rem;
        font-variant-numeric: tabular-nums;
        font-weight: 800;
        line-height: 1.15;
    }

    .dash-cash-negative {
        color: var(--abg-negative-on-dark, #F5B5B5);
    }

    .dash-cash-note {
        color: #8C8C8C;
        font-size: 0.8rem;
        margin-top: auto;
    }

    .dash-kpi .dashboard-figure {
        font-variant-numeric: tabular-nums;
    }

    .dash-up {
        color: #1D6B62;
    }

    .dash-down {
        color: var(--abg-negative, #B42318);
    }

    .dash-spark {
        align-items: flex-end;
        display: flex;
        gap: 3px;
        height: 34px;
        padding-top: 12px;
    }

    .dash-spark span {
        border-radius: 2px;
        flex: 1;
    }

    .dash-legend {
        color: var(--abg-muted, #5C5C5C);
        display: flex;
        flex-wrap: wrap;
        font-size: 0.85rem;
        gap: 18px;
        margin-bottom: 8px;
    }

    .dash-legend > span {
        align-items: center;
        display: inline-flex;
        gap: 6px;
    }

    .dash-legend-box {
        border-radius: 3px;
        display: inline-block;
        height: 12px;
        width: 12px;
    }

    .dash-legend-line {
        background-color: var(--abg-black, #0B0B0B);
        border-radius: 2px;
        display: inline-block;
        height: 3px;
        width: 22px;
    }

    .dash-split {
        border-radius: 7px;
        display: flex;
        height: 14px;
        overflow: hidden;
    }

    .dash-svc-row {
        align-items: center;
        border-top: 1px solid #F1EEE6;
        display: grid;
        gap: 10px;
        grid-template-columns: 12px 1fr auto auto;
        padding: 8px 0;
    }

    .dash-svc-row:first-of-type {
        border-top: 0;
    }

    .dash-svc-amount {
        font-variant-numeric: tabular-nums;
        min-width: 120px;
        text-align: right;
    }
</style>
@endsection

@section("content")

@can('View Advanced Dashboard')

@php
    $periodLabel = $periods[$period];
@endphp

<div class="col-12 d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
    <div>
        <div class="text-body-secondary">{{ $today->format('l, j F Y') }}</div>
        <h1 class="dash-greeting d-none d-lg-block mb-0">{{ $greeting }}, {{ Str::before(Auth::user()->name, ' ') }}</h1>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <div class="dash-period" role="group" aria-label="Dashboard period">
            @foreach ($periods as $periodKey => $label)
                <a href="{{ route('home', ['period' => $periodKey]) }}"
                    class="{{ $periodKey === $period ? 'active' : '' }}"
                    @if ($periodKey === $period) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </div>
        @can('Point of Sales')
            <a href="{{ route('sales.index') }}" class="dash-action dash-action-gold d-none d-lg-inline-flex"><i class="bi bi-plus-lg"></i> New sale</a>
        @endcan
        @can('Add Expenses')
            <a href="{{ route('expense.create') }}" class="dash-action dash-action-black d-none d-lg-inline-flex"><i class="bi bi-plus-lg"></i> Expense</a>
        @endcan
    </div>
</div>

{{-- Row 1: cash available and key figures (same on desktop and phones) --}}
<div class="col-xl-3 col-md-6 mb-4">
    <div class="dash-cash h-100">
        <div class="dash-cash-label">Cash available</div>
        <div class="dash-cash-amount {{ $cashAvailable['available'] < 0 ? 'dash-cash-negative' : '' }}">
            {{ $cashAvailable['available'] < 0 ? '-' : '' }}TZS {{ formatAmount(abs($cashAvailable['available'])) }}
        </div>
        <div class="dash-cash-note">All time, up to today</div>
    </div>
</div>

@foreach ($keyFigures as $figure)
    @php
        if (is_null($figure['change']) || abs($figure['change']) < 0.05 || ! $figure['upIsGood']) {
            $changeClass = 'text-body-secondary';
        } else {
            $changeClass = $figure['change'] > 0 ? 'dash-up' : 'dash-down';
        }
        $sparkMax = max(array_map('abs', $figure['spark'])) ?: 1;
        $sparkLast = count($figure['spark']) - 1;
    @endphp
    <div class="col-xl-3 col-md-6 mb-4">
        <div class="card dashboard-card dash-kpi h-100">
            <div class="card-body d-flex flex-column">
                <div class="dashboard-label">
                    <span class="dashboard-dot" style="background-color: {{ $figure['color'] }}"></span>
                    {{ $figure['title'] }} · {{ $periodLabel }}
                </div>
                <div class="dashboard-figure {{ $figure['amount'] < 0 ? 'text-danger' : '' }}">
                    {{ $figure['amount'] < 0 ? '-' : '' }}{{ formatAmount(abs($figure['amount'])) }}
                </div>
                <div class="small fw-bold {{ $changeClass }}">
                    @if (is_null($figure['change']))
                        Nothing to compare with {{ $comparisonLabel }}
                    @elseif (abs($figure['change']) < 0.05)
                        No change vs {{ $comparisonLabel }}
                    @else
                        {{ $figure['change'] > 0 ? '▲' : '▼' }} {{ number_format(abs($figure['change']), 1) }}% vs {{ $comparisonLabel }}
                    @endif
                </div>
                <div class="small text-body-secondary">{{ $figure['note'] }}</div>
                <div class="dash-spark mt-auto" aria-hidden="true" title="Last 12 months">
                    @foreach ($figure['spark'] as $i => $value)
                        <span style="height: {{ max(4, round(abs($value) / $sparkMax * 100)) }}%; background-color: {{ $value < 0 ? 'var(--abg-negative)' : ($i === $sparkLast ? $figure['sparkColor'] : 'var(--abg-border)') }}"></span>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@endforeach

{{-- Row 2: sales vs expenses, last 12 months (bars) with the sales trend line --}}
<div class="col-12 mb-4">
    <div class="card dashboard-card">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-2">
            <div>
                <h5 class="card-title mb-0">Sales vs expenses</h5>
                <div class="card-tools text-body-secondary small"><span id="sales-expenses-range">Last 12 months</span> · net profit under each month</div>
            </div>
            <div class="text-end">
                <div class="sec-net {{ $monthlyTrendNet >= 0 ? 'profit' : 'loss' }}">
                    {{ $monthlyTrendNet >= 0 ? '▲' : '▼' }} TZS {{ formatAmount(abs($monthlyTrendNet)) }}
                </div>
                <div class="sec-net-caption">net {{ $monthlyTrendNet >= 0 ? 'profit' : 'loss' }} over 12 months</div>
            </div>
        </div>
        <div class="card-body">
            <div class="dash-legend">
                <span><span class="dash-legend-box" style="background-color: var(--abg-sales)"></span>Sales</span>
                <span><span class="dash-legend-box" style="background-color: var(--abg-expense)"></span>Expenses</span>
                <span><span class="dash-legend-line"></span>Sales trend</span>
            </div>
            <div class="dashboard-chart">
                <canvas id="sales-expenses-chart" aria-label="Bar chart of monthly sales and expenses for the last 12 months, with a sales trend line" role="img"></canvas>
                <div class="sec-tooltip" id="sales-expenses-tooltip"></div>
            </div>
            <script type="application/json" id="sales-expenses-data">@json($monthlyTrend)</script>

            <button class="sec-table-toggle" id="sales-expenses-table-toggle" type="button" aria-expanded="false" aria-controls="sales-expenses-table">
                <span id="sales-expenses-table-icon">▸</span> View as table
            </button>
            <table class="sec-data-table" id="sales-expenses-table">
                <thead>
                    <tr><th>Month</th><th>Sales</th><th>Expenses</th><th>Net</th><th>Sales trend</th></tr>
                </thead>
                <tbody id="sales-expenses-table-body"></tbody>
            </table>
        </div>
    </div>
</div>

{{-- Row 3: sales by service and expenses by category --}}
<div class="col-lg-6 mb-4">
    <div class="card dashboard-card h-100">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-2">
            <div>
                <h5 class="card-title mb-0">Sales by service</h5>
                <div class="card-tools text-body-secondary small">{{ $periodLabel }}</div>
            </div>
            <div class="text-end">
                <div class="sbs-total">TZS {{ formatAmount($salesByService['total']) }}</div>
                <div class="small text-body-secondary">
                    {{ $salesByService['salesCount'] }} {{ Str::plural('sale', $salesByService['salesCount']) }}
                    &middot; avg TZS {{ formatAmount($salesByService['average']) }} per sale
                </div>
            </div>
        </div>
        <div class="card-body">
            @if ($salesByService['total'] > 0)
                <div class="dash-split mb-3" aria-hidden="true">
                    @foreach ($salesByService['rows'] as $row)
                        @if ($row['amount'] > 0)
                            <span style="width: {{ round($row['share'], 2) }}%; background-color: {{ $row['color'] }}" title="{{ $row['name'] }} &middot; {{ number_format($row['share'], 1) }}%"></span>
                        @endif
                    @endforeach
                </div>
            @endif

            @forelse ($salesByService['rows'] as $row)
                <div class="dash-svc-row">
                    <span class="sbs-dot" style="background-color: {{ $row['color'] }}"></span>
                    <div class="dash-svc-name">
                        <div class="fw-bold">{{ $row['name'] }}</div>
                        <div class="small text-body-secondary">
                            @if ($row['hasSales'])
                                {{ $row['salesCount'] }} {{ Str::plural('sale', $row['salesCount']) }} &middot; {{ number_format($row['qty']) }} pcs
                            @else
                                No sales yet in this period
                            @endif
                        </div>
                    </div>
                    <div class="dash-svc-change small fw-bold {{ $row['change'] === null ? 'text-body-secondary' : ($row['change'] >= 0 ? 'dash-up' : 'dash-down') }}">
                        @if ($row['change'] !== null)
                            {{ $row['change'] >= 0 ? '▲' : '▼' }} {{ number_format(abs($row['change']), 0) }}%
                        @elseif ($row['hasSales'])
                            new
                        @endif
                    </div>
                    <div class="dash-svc-amount">
                        <span class="fw-bold">{{ formatAmount($row['amount']) }}</span>
                        <span class="small text-body-secondary">{{ number_format($row['share'], 0) }}%</span>
                    </div>
                </div>
            @empty
                <p class="text-body-secondary mb-0">No sales yet.</p>
            @endforelse
        </div>
    </div>
</div>

<div class="col-lg-6 mb-4">
    <div class="card dashboard-card h-100">
        <div class="card-header d-flex flex-wrap justify-content-between align-items-start gap-2">
            <div>
                <h5 class="card-title mb-0">Expenses by category</h5>
                <div class="card-tools text-body-secondary small">{{ $periodLabel }}</div>
            </div>
            <div class="text-end">
                <div class="sbs-total">TZS {{ formatAmount($expensesByCategory['total']) }}</div>
                <div class="small text-body-secondary">
                    @if ($expenseShareOfSales !== null)
                        {{ $expenseShareOfSales }}% of sales
                    @else
                        avg TZS {{ formatAmount($expensesByCategory['averagePerMonth']) }} per month
                    @endif
                </div>
            </div>
        </div>
        <div class="card-body" id="expensesByCategoryBody">
            <div class="btn-group btn-group-sm mb-3" role="group" aria-label="Expenses by category view">
                <button type="button" class="btn ebc-toggle-btn active" data-ebc-view="amount">Amount</button>
                <button type="button" class="btn ebc-toggle-btn" data-ebc-view="change">vs previous period</button>
            </div>

            @forelse ($expensesByCategory['rows'] as $row)
                @php
                    $barWidth = $expensesByCategory['maxAmount'] > 0 ? max(3, round($row['amount'] / $expensesByCategory['maxAmount'] * 100, 2)) : 0;
                    $isLink = ! $row['grouped'] && $row['id'] !== null;
                @endphp
                <div class="ebc-row">
                    <div class="ebc-name">
                        @if ($isLink)
                            <a href="{{ route('expense.index', ['expense_category' => $row['id'], 'from_date' => $range['start']->toDateString(), 'to_date' => $range['end']->subDay()->toDateString()]) }}">{{ $row['name'] }}</a>
                        @elseif ($row['grouped'])
                            <span title="{{ $row['names'] }}">{{ $row['name'] }}</span>
                        @else
                            <span>{{ $row['name'] }}</span>
                        @endif
                    </div>
                    <div class="ebc-bar-wrap">
                        <div class="ebc-bar {{ $row['grouped'] ? 'ebc-bar-grouped' : '' }}" style="width: {{ $barWidth }}%"
                            title="{{ $row['name'] }} &middot; {{ formatAmount($row['amount']) }}"></div>
                    </div>
                    <div class="ebc-value">
                        <span class="ebc-amount">{{ formatAmount($row['amount']) }}</span>
                        <span class="ebc-percent">&middot; {{ number_format($row['share'], 1) }}%</span>
                        <span class="ebc-change">
                            @if ($row['isNew'])
                                &middot; new
                            @elseif ($row['change'] === null)
                                &middot; &mdash;
                            @else
                                &middot; {{ $row['change'] >= 0 ? '▲' : '▼' }} {{ number_format(abs($row['change']), 0) }}%
                            @endif
                        </span>
                    </div>
                </div>
            @empty
                <p class="text-body-secondary mb-0">No expenses yet.</p>
            @endforelse

            @if ($expensesByCategory['insight'])
                <div class="ebc-insight mt-3">
                    <i class="bi bi-info-circle"></i>
                    <span>{{ $expensesByCategory['insight'] }}</span>
                </div>
            @endif
        </div>
    </div>
</div>

@else
<div class="col-sm-12">
    <div class="card">
        <div class="card-body">
            <h4>Welcome, {{ Auth::user()->name }}</h4>
            <p class="text-muted mb-0">Use the menu on the left to get started.</p>
        </div>
    </div>
</div>
@endcan

@endsection

@push("page_scripts")
<script>
    document.title = document.title.concat(" | Dashboard");
</script>

@can('View Advanced Dashboard')
    @vite('resources/js/dashboard.js')
    <script>
        (function () {
            var buttons = document.querySelectorAll('.ebc-toggle-btn');
            var body = document.getElementById('expensesByCategoryBody');

            buttons.forEach(function (button) {
                button.addEventListener('click', function () {
                    buttons.forEach(function (b) { b.classList.remove('active'); });
                    button.classList.add('active');
                    body.classList.toggle('ebc-view-change', button.getAttribute('data-ebc-view') === 'change');
                });
            });
        })();
    </script>
@endcan
@endpush
