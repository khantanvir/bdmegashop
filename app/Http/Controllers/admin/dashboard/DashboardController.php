<?php

namespace App\Http\Controllers\admin\dashboard;

use App\Http\Controllers\Controller;
use App\Http\Controllers\admin\bdmegashop\order\OrderController;
use App\Models\BdMegaShop\Category\Product;
use App\Models\BdMegaShop\Category\ProductDetail;
use App\Models\BdMegaShop\Customer\Customer;
use App\Models\BdMegaShop\Order\Order;
use App\Models\BdMegaShop\Order\OrderProduct;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /** Order statuses that do not count towards revenue. */
    private const NON_REVENUE_STATUSES = ['cancelled', 'returned'];

    public function index()
    {
        $data['page_title'] = 'BD Mega Shop | Dashboard';
        $data['dashboard_menu'] = true;

        $now        = Carbon::now();
        $monthStart = $now->copy()->startOfMonth();
        $lastMonthStart = $now->copy()->subMonthNoOverflow()->startOfMonth();
        $lastMonthEnd   = $now->copy()->subMonthNoOverflow()->endOfMonth();

        $revenueQuery = fn () => Order::where(function ($q) {
            $q->whereNull('order_status')->orWhereNotIn('order_status', self::NON_REVENUE_STATUSES);
        });
        $sumTotal = DB::raw('COALESCE(SUM(CAST(total AS DECIMAL(14,2))),0) as amount');

        // ---- KPI cards -------------------------------------------------
        $data['total_revenue']      = (float) $revenueQuery()->select($sumTotal)->value('amount');
        $data['month_revenue']      = (float) $revenueQuery()->where('created_at', '>=', $monthStart)->select($sumTotal)->value('amount');
        $data['last_month_revenue'] = (float) $revenueQuery()->whereBetween('created_at', [$lastMonthStart, $lastMonthEnd])->select($sumTotal)->value('amount');

        $data['total_orders']      = Order::count();
        $data['month_orders']      = Order::where('created_at', '>=', $monthStart)->count();
        $data['last_month_orders'] = Order::whereBetween('created_at', [$lastMonthStart, $lastMonthEnd])->count();
        $data['today_orders']      = Order::whereDate('created_at', $now->toDateString())->count();
        $data['pending_orders']    = Order::where('order_status', 'pending')->count();

        $data['total_products']  = Product::count();
        $data['active_products'] = Product::where('status', 1)->count();

        $data['total_customers'] = Customer::count();
        $data['month_customers'] = Customer::where('created_at', '>=', $monthStart)->count();

        $data['avg_order_value'] = $data['total_orders'] > 0
            ? $data['total_revenue'] / max(1, $revenueQuery()->count())
            : 0;

        $data['revenue_growth'] = $this->growth($data['month_revenue'], $data['last_month_revenue']);
        $data['orders_growth']  = $this->growth($data['month_orders'], $data['last_month_orders']);

        // ---- Order status breakdown -----------------------------------
        $data['order_statuses'] = OrderController::orderStatuses();
        $data['status_counts']  = Order::selectRaw('order_status, COUNT(*) as total')
            ->groupBy('order_status')
            ->pluck('total', 'order_status')
            ->toArray();

        $data['payment_counts'] = Order::selectRaw('payment_status, COUNT(*) as total')
            ->groupBy('payment_status')
            ->pluck('total', 'payment_status')
            ->toArray();
        $data['payment_statuses'] = OrderController::paymentStatuses();

        // ---- Sales chart: last 12 months ------------------------------
        $chartStart = $now->copy()->subMonthsNoOverflow(11)->startOfMonth();
        $monthly = $revenueQuery()
            ->where('created_at', '>=', $chartStart)
            ->get(['created_at', 'total'])
            ->groupBy(fn ($o) => Carbon::parse($o->created_at)->format('Y-m'));

        $chart = ['labels' => [], 'revenue' => [], 'orders' => []];
        for ($i = 0; $i < 12; $i++) {
            $m   = $chartStart->copy()->addMonthsNoOverflow($i);
            $key = $m->format('Y-m');
            $rows = $monthly->get($key, collect());
            $chart['labels'][]  = $m->format('M y');
            $chart['revenue'][] = round($rows->sum(fn ($o) => (float) $o->total), 2);
            $chart['orders'][]  = $rows->count();
        }
        $data['chart'] = $chart;

        // ---- Recent orders ---------------------------------------------
        $data['recent_orders'] = Order::withCount('orderProducts')
            ->orderBy('id', 'desc')
            ->limit(8)
            ->get();

        // ---- Top selling products -------------------------------------
        $data['top_products'] = OrderProduct::select(
                'product_id',
                DB::raw('MAX(product_name) as product_name'),
                DB::raw('MAX(product_image) as product_image'),
                DB::raw('SUM(CAST(quantity AS DECIMAL(12,2))) as qty'),
                DB::raw('SUM(CAST(line_total AS DECIMAL(14,2))) as sales')
            )
            ->whereNotNull('product_id')
            ->where(function ($q) {
                $q->whereNull('order_product_status')
                  ->orWhereNotIn('order_product_status', ['cancelled', 'returned', 'refunded']);
            })
            ->groupBy('product_id')
            ->orderByDesc('qty')
            ->limit(5)
            ->get();

        // ---- Low stock --------------------------------------------------
        $data['low_stock'] = ProductDetail::with('product:id,title,image')
            ->select(
                'product_id',
                DB::raw('SUM(CAST(COALESCE(total_stock_in,0) AS SIGNED)) - SUM(CAST(COALESCE(total_stock_out,0) AS SIGNED)) as stock')
            )
            ->whereNotNull('product_id')
            ->groupBy('product_id')
            ->havingRaw('stock <= ?', [5])
            ->orderBy('stock')
            ->limit(5)
            ->get();

        return view('admin.dashboard.index', $data);
    }

    private function growth(float $current, float $previous): ?float
    {
        if ($previous <= 0) {
            return $current > 0 ? 100.0 : null;
        }
        return round((($current - $previous) / $previous) * 100, 1);
    }
}
