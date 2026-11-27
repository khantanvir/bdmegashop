@extends('adminpanel')
@section('admincontent')
@php
    $tk = fn ($v) => '৳' . number_format((float) $v, 0);
    $statusColors = [
        'pending'           => 'warning',
        'confirmed'         => 'info',
        'processing'        => 'primary',
        'handed_to_courier' => 'secondary',
        'on_the_way'        => 'teal',
        'delivered'         => 'success',
        'cancelled'         => 'danger',
        'returned'          => 'dark',
    ];
    $paymentColors = [
        'paid'           => 'success',
        'unpaid'         => 'warning',
        'partially_paid' => 'info',
        'failed'         => 'danger',
        'refunded'       => 'secondary',
    ];
    $trend = function ($g) {
        if ($g === null) return '<span class="bms-trend flat"><i class="ri-subtract-line"></i>No data</span>';
        $cls  = $g > 0 ? 'up' : ($g < 0 ? 'down' : 'flat');
        $icon = $g > 0 ? 'ri-arrow-up-line' : ($g < 0 ? 'ri-arrow-down-line' : 'ri-subtract-line');
        return '<span class="bms-trend ' . $cls . '"><i class="' . $icon . '"></i>' . abs($g) . '%</span>';
    };
    $hour = now()->hour;
    $greeting = $hour < 12 ? 'Good morning' : ($hour < 17 ? 'Good afternoon' : 'Good evening');
    $isAdmin = Auth::check() && Auth::user()->role == 'admin';
@endphp

<div class="container-fluid">

    <!-- Page header -->
    <div class="my-4 page-header-breadcrumb d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div>
            <h1 class="page-title fw-bold fs-20 mb-1">Dashboard</h1>
            <ol class="breadcrumb mb-0">
                <li class="breadcrumb-item"><a href="{{ url('dashboard') }}">BD Mega Shop</a></li>
                <li class="breadcrumb-item active" aria-current="page">Overview</li>
            </ol>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-light text-muted border fs-12 fw-medium px-3 py-2">
                <i class="ri-calendar-line me-1"></i>{{ now()->format('l, d M Y') }}
            </span>
            @if ($isAdmin)
            <a href="{{ url('order-list') }}" class="btn btn-primary btn-wave">
                <i class="ri-file-list-3-line me-1 align-middle"></i>View Orders
            </a>
            @endif
        </div>
    </div>

    <!-- Welcome banner -->
    <div class="row">
        <div class="col-12">
            <div class="card custom-card bms-welcome mb-4">
                <div class="card-body p-4 p-lg-5">
                    <div class="row align-items-center g-4">
                        <div class="col-lg-7">
                            <span class="bms-pill d-inline-block mb-3"><i class="ri-store-2-line me-1"></i>BD Mega Shop · Store Overview</span>
                            <h2 class="mb-2">{{ $greeting }}, {{ Auth::user()->name ?? 'Admin' }} 👋</h2>
                            <p class="bms-welcome-sub fs-15 mb-4">
                                You have <strong class="text-white">{{ $pending_orders }}</strong> pending
                                {{ \Illuminate\Support\Str::plural('order', $pending_orders) }} waiting for action and
                                <strong class="text-white">{{ $today_orders }}</strong> new {{ \Illuminate\Support\Str::plural('order', $today_orders) }} today.
                            </p>
                            @if ($isAdmin)
                            <div class="d-flex flex-wrap gap-2">
                                <a href="{{ url('admin-sale') }}" class="btn btn-light"><i class="ri-shopping-cart-2-line me-1"></i>New POS Sale</a>
                                <a href="{{ url('create-product') }}" class="btn btn-outline-light"><i class="ri-add-line me-1"></i>Add Product</a>
                            </div>
                            @endif
                        </div>
                        <div class="col-lg-5">
                            <div class="row g-3">
                                <div class="col-6">
                                    <div class="bms-pill d-block text-center py-3">
                                        <div class="fs-12 fw-medium opacity-75 text-uppercase">This Month</div>
                                        <div class="fs-20 fw-bold">{{ $tk($month_revenue) }}</div>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <div class="bms-pill d-block text-center py-3">
                                        <div class="fs-12 fw-medium opacity-75 text-uppercase">Avg. Order</div>
                                        <div class="fs-20 fw-bold">{{ $tk($avg_order_value) }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- KPI cards -->
    <div class="row g-3 mb-4">
        <div class="col-xxl-3 col-md-6">
            <div class="card custom-card bms-card bms-kpi h-100 mb-0">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <div>
                            <div class="bms-kpi-label mb-1">Total Revenue</div>
                            <div class="bms-kpi-value">{{ $tk($total_revenue) }}</div>
                        </div>
                        <span class="bms-kpi-icon bg-primary-transparent text-primary"><i class="ri-money-dollar-circle-line"></i></span>
                    </div>
                    <div class="d-flex align-items-center gap-2 fs-12 text-muted">
                        {!! $trend($revenue_growth) !!} <span>vs last month</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xxl-3 col-md-6">
            <div class="card custom-card bms-card bms-kpi h-100 mb-0">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <div>
                            <div class="bms-kpi-label mb-1">Total Orders</div>
                            <div class="bms-kpi-value">{{ number_format($total_orders) }}</div>
                        </div>
                        <span class="bms-kpi-icon bg-secondary-transparent text-secondary"><i class="ri-shopping-bag-3-line"></i></span>
                    </div>
                    <div class="d-flex align-items-center gap-2 fs-12 text-muted">
                        {!! $trend($orders_growth) !!} <span>{{ $month_orders }} this month</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xxl-3 col-md-6">
            <div class="card custom-card bms-card bms-kpi h-100 mb-0">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <div>
                            <div class="bms-kpi-label mb-1">Products</div>
                            <div class="bms-kpi-value">{{ number_format($total_products) }}</div>
                        </div>
                        <span class="bms-kpi-icon bg-success-transparent text-success"><i class="ri-archive-2-line"></i></span>
                    </div>
                    <div class="d-flex align-items-center gap-2 fs-12 text-muted">
                        <span class="bms-trend up"><i class="ri-checkbox-circle-line"></i>{{ number_format($active_products) }}</span>
                        <span>active listings</span>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-xxl-3 col-md-6">
            <div class="card custom-card bms-card bms-kpi h-100 mb-0">
                <div class="card-body">
                    <div class="d-flex align-items-start justify-content-between mb-3">
                        <div>
                            <div class="bms-kpi-label mb-1">Customers</div>
                            <div class="bms-kpi-value">{{ number_format($total_customers) }}</div>
                        </div>
                        <span class="bms-kpi-icon bg-warning-transparent text-warning"><i class="ri-group-line"></i></span>
                    </div>
                    <div class="d-flex align-items-center gap-2 fs-12 text-muted">
                        <span class="bms-trend {{ $month_customers > 0 ? 'up' : 'flat' }}"><i class="ri-user-add-line"></i>{{ $month_customers }}</span>
                        <span>new this month</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart + status -->
    <div class="row g-3 mb-4">
        <div class="col-xxl-8 col-xl-7">
            <div class="card custom-card bms-card h-100 mb-0">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <div class="card-title mb-0">Sales Overview</div>
                        <span class="text-muted fs-12">Revenue and orders over the last 12 months</span>
                    </div>
                    <span class="badge bg-primary-transparent">{{ $tk(array_sum($chart['revenue'])) }}</span>
                </div>
                <div class="card-body">
                    <div id="bms-sales-chart" style="min-height: 320px;"></div>
                </div>
            </div>
        </div>
        <div class="col-xxl-4 col-xl-5">
            <div class="card custom-card bms-card h-100 mb-0">
                <div class="card-header">
                    <div>
                        <div class="card-title mb-0">Order Status</div>
                        <span class="text-muted fs-12">{{ number_format($total_orders) }} orders in total</span>
                    </div>
                </div>
                <div class="card-body">
                    @foreach ($order_statuses as $key => $label)
                        @php
                            $count = $status_counts[$key] ?? 0;
                            $pct = $total_orders > 0 ? round($count / $total_orders * 100) : 0;
                            $color = $statusColors[$key] ?? 'primary';
                        @endphp
                        <div class="bms-status-row">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fs-13 fw-medium">
                                    <i class="ri-checkbox-blank-circle-fill text-{{ $color }} fs-10 me-1"></i>{{ $label }}
                                </span>
                                <span class="fs-13"><strong>{{ $count }}</strong> <span class="text-muted fs-12">· {{ $pct }}%</span></span>
                            </div>
                            <div class="progress">
                                <div class="progress-bar bg-{{ $color }}" role="progressbar" style="width: {{ $pct }}%"
                                     aria-valuenow="{{ $pct }}" aria-valuemin="0" aria-valuemax="100"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Recent orders + top products -->
    <div class="row g-3 mb-4">
        <div class="col-xxl-8">
            <div class="card custom-card bms-card h-100 mb-0">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <div class="card-title mb-0">Recent Orders</div>
                        <span class="text-muted fs-12">Latest activity in your store</span>
                    </div>
                    @if ($isAdmin)
                    <a href="{{ url('order-list') }}" class="btn btn-sm btn-primary-light">View all <i class="ri-arrow-right-line align-middle"></i></a>
                    @endif
                </div>
                <div class="card-body p-0">
                    @if ($recent_orders->isEmpty())
                        <div class="bms-empty"><i class="ri-inbox-line"></i>No orders yet.</div>
                    @else
                    <div class="table-responsive">
                        <table class="table bms-table mb-0">
                            <thead>
                                <tr>
                                    <th class="ps-4">Order</th>
                                    <th>Customer</th>
                                    <th>Items</th>
                                    <th>Total</th>
                                    <th>Payment</th>
                                    <th>Status</th>
                                    <th class="pe-4 text-end">Date</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recent_orders as $order)
                                    @php
                                        $sColor = $statusColors[$order->order_status] ?? 'secondary';
                                        $pColor = $paymentColors[$order->payment_status] ?? 'secondary';
                                    @endphp
                                    <tr>
                                        <td class="ps-4">
                                            <a href="{{ url('order-details/' . $order->id) }}" class="fw-semibold text-primary">
                                                #{{ $order->order_number ?? $order->id }}
                                            </a>
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <span class="avatar avatar-sm avatar-rounded bg-primary-transparent fw-semibold">
                                                    {{ strtoupper(mb_substr($order->name ?? 'G', 0, 1)) }}
                                                </span>
                                                <div class="lh-sm">
                                                    <div class="fw-medium">{{ $order->name ?? 'Guest' }}</div>
                                                    <div class="text-muted fs-12">{{ $order->phone }}</div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>{{ $order->order_products_count }}</td>
                                        <td class="fw-semibold">{{ $tk($order->total) }}</td>
                                        <td>
                                            <span class="badge bg-{{ $pColor }}-transparent">
                                                {{ $payment_statuses[$order->payment_status] ?? ucfirst((string) ($order->payment_status ?: 'N/A')) }}
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge bg-{{ $sColor }}-transparent">
                                                {{ $order_statuses[$order->order_status] ?? ucfirst((string) ($order->order_status ?: 'N/A')) }}
                                            </span>
                                        </td>
                                        <td class="pe-4 text-end text-muted fs-12">
                                            {{ optional($order->created_at)->format('d M Y') }}<br>
                                            <span class="fs-11">{{ optional($order->created_at)->format('h:i A') }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-xxl-4">
            <div class="card custom-card bms-card h-100 mb-0">
                <div class="card-header">
                    <div>
                        <div class="card-title mb-0">Top Selling Products</div>
                        <span class="text-muted fs-12">By units sold</span>
                    </div>
                </div>
                <div class="card-body">
                    @forelse ($top_products as $i => $item)
                        <div class="d-flex align-items-center gap-3 {{ !$loop->last ? 'mb-3 pb-3 border-bottom border-block-end-dashed' : '' }}">
                            <span class="bms-rank">{{ $i + 1 }}</span>
                            @if (!empty($item->product_image))
                                <img src="{{ asset($item->product_image) }}" class="bms-thumb" alt="">
                            @else
                                <span class="bms-thumb d-grid place-items-center text-muted"><i class="ri-image-line m-auto"></i></span>
                            @endif
                            <div class="flex-fill text-truncate">
                                <div class="fw-semibold text-truncate">{{ $item->product_name ?? 'Product #' . $item->product_id }}</div>
                                <div class="text-muted fs-12">{{ rtrim(rtrim(number_format((float) $item->qty, 2), '0'), '.') }} sold</div>
                            </div>
                            <div class="fw-semibold text-end">{{ $tk($item->sales) }}</div>
                        </div>
                    @empty
                        <div class="bms-empty"><i class="ri-bar-chart-box-line"></i>No sales data yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Low stock + quick actions -->
    <div class="row g-3 mb-4">
        <div class="col-xl-6">
            <div class="card custom-card bms-card h-100 mb-0">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <div>
                        <div class="card-title mb-0">Low Stock Alert</div>
                        <span class="text-muted fs-12">Products with 5 or fewer units left</span>
                    </div>
                    @if ($isAdmin)
                    <a href="{{ url('all-products') }}" class="btn btn-sm btn-light">Manage stock</a>
                    @endif
                </div>
                <div class="card-body">
                    @forelse ($low_stock as $row)
                        <div class="d-flex align-items-center gap-3 {{ !$loop->last ? 'mb-3' : '' }}">
                            @if (!empty($row->product?->image))
                                <img src="{{ asset($row->product->image) }}" class="bms-thumb" alt="">
                            @else
                                <span class="bms-thumb d-grid text-muted"><i class="ri-image-line m-auto"></i></span>
                            @endif
                            <div class="flex-fill text-truncate">
                                <div class="fw-semibold text-truncate">{{ $row->product->title ?? 'Product #' . $row->product_id }}</div>
                            </div>
                            <span class="badge {{ $row->stock <= 0 ? 'bg-danger' : 'bg-warning-transparent' }}">
                                {{ $row->stock <= 0 ? 'Out of stock' : $row->stock . ' left' }}
                            </span>
                        </div>
                    @empty
                        <div class="bms-empty"><i class="ri-shield-check-line text-success"></i>All products are well stocked.</div>
                    @endforelse
                </div>
            </div>
        </div>
        <div class="col-xl-6">
            <div class="card custom-card bms-card h-100 mb-0">
                <div class="card-header">
                    <div>
                        <div class="card-title mb-0">Quick Actions</div>
                        <span class="text-muted fs-12">Shortcuts to common tasks</span>
                    </div>
                </div>
                <div class="card-body">
                    <div class="row g-3 bms-quick">
                        @if ($isAdmin)
                        <div class="col-6 col-md-4"><a href="{{ url('admin-sale') }}"><i class="ri-shopping-cart-2-line text-primary"></i>POS Sale</a></div>
                        <div class="col-6 col-md-4"><a href="{{ url('create-product') }}"><i class="ri-add-box-line text-success"></i>Add Product</a></div>
                        <div class="col-6 col-md-4"><a href="{{ url('all-products') }}"><i class="ri-archive-2-line text-info"></i>All Products</a></div>
                        <div class="col-6 col-md-4"><a href="{{ url('product-categories') }}"><i class="ri-folders-line text-primary"></i>Categories</a></div>
                        <div class="col-6 col-md-4"><a href="{{ url('product-sub-categories') }}"><i class="ri-node-tree text-teal"></i>Sub Categories</a></div>
                        <div class="col-6 col-md-4"><a href="{{ url('order-list') }}"><i class="ri-file-list-3-line text-secondary"></i>Orders</a></div>
                        <div class="col-6 col-md-4"><a href="{{ url('all-user') }}"><i class="ri-team-line text-warning"></i>Users</a></div>
                        @endif
                        <div class="col-6 col-md-4"><a href="{{ url('create-blog') }}"><i class="ri-quill-pen-line text-danger"></i>Write Blog</a></div>
                    </div>
                    @if (!empty($payment_counts))
                    <div class="mt-4">
                        <div class="fs-12 text-muted text-uppercase fw-semibold mb-2" style="letter-spacing:.06em">Payments</div>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach ($payment_statuses as $key => $label)
                                <span class="badge bg-{{ $paymentColors[$key] ?? 'secondary' }}-transparent fs-12 px-3 py-2">
                                    {{ $label }}: {{ $payment_counts[$key] ?? 0 }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var el = document.querySelector('#bms-sales-chart');
    if (!el || typeof ApexCharts === 'undefined') return;

    var chartData = @json($chart);
    var isDark = document.documentElement.getAttribute('data-theme-mode') === 'dark';
    var tk = function (v) { return '৳' + Number(v || 0).toLocaleString('en-US', { maximumFractionDigits: 0 }); };

    new ApexCharts(el, {
        chart: {
            height: 320,
            type: 'line',
            toolbar: { show: false },
            fontFamily: 'inherit',
            foreColor: isDark ? '#9aa1b4' : '#8c93a5',
            zoom: { enabled: false }
        },
        series: [
            { name: 'Revenue', type: 'area', data: chartData.revenue },
            { name: 'Orders', type: 'column', data: chartData.orders }
        ],
        colors: ['#735dff', '#ff8a5c'],
        stroke: { width: [3, 0], curve: 'smooth' },
        fill: {
            type: ['gradient', 'solid'],
            gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.02, stops: [0, 95, 100] }
        },
        plotOptions: { bar: { columnWidth: '28%', borderRadius: 4 } },
        dataLabels: { enabled: false },
        labels: chartData.labels,
        grid: { borderColor: isDark ? 'rgba(255,255,255,.08)' : '#f0f1f6', strokeDashArray: 4 },
        legend: { position: 'top', horizontalAlign: 'right' },
        markers: { size: 0, hover: { size: 5 } },
        yaxis: [
            { title: { text: 'Revenue' }, labels: { formatter: function (v) { return tk(v); } } },
            { opposite: true, title: { text: 'Orders' }, labels: { formatter: function (v) { return Math.round(v); } } }
        ],
        tooltip: {
            shared: true,
            intersect: false,
            y: {
                formatter: function (v, opts) {
                    return opts.seriesIndex === 0 ? tk(v) : v + ' orders';
                }
            }
        }
    }).render();
});
</script>
@endpush
