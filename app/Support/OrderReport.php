<?php

namespace App\Support;

use App\Models\BdMegaShop\Order\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/**
 * Shared filtering + summary logic for the admin order list and its XLSX export,
 * so both always show the same orders and the same totals.
 */
class OrderReport
{
    /** Request keys that act as order filters. */
    public const FILTER_KEYS = [
        'search', 'order_status', 'payment_status', 'payment_method', 'shipping_method',
        'assigned_to', 'commission_paid', 'delivery_payable', 'delivery_paid_by',
        'date_from', 'date_to',
    ];

    /**
     * Base query with every filter applied.
     *
     * @param  bool  $withStatus  false skips the order_status filter (used for the status counter cards).
     */
    public static function filteredQuery(Request $request, bool $withStatus = true): Builder
    {
        $query = Order::query();

        if ($request->filled('search')) {
            $search = trim($request->input('search'));
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', '%' . $search . '%')
                  ->orWhere('name', 'like', '%' . $search . '%')
                  ->orWhere('phone', 'like', '%' . $search . '%')
                  ->orWhere('email', 'like', '%' . $search . '%')
                  ->orWhere('tracking_number', 'like', '%' . $search . '%');
            });
        }

        if ($withStatus && $request->filled('order_status')) {
            $query->where('order_status', $request->input('order_status'));
        }

        foreach (['payment_status', 'payment_method', 'shipping_method'] as $col) {
            if ($request->filled($col)) {
                $query->where($col, $request->input($col));
            }
        }

        if ($request->filled('assigned_to')) {
            $assigned = $request->input('assigned_to');
            if ($assigned === 'unassigned') {
                $query->whereNull('order_processing_by');
            } else {
                $query->where('order_processing_by', (int) $assigned);
            }
        }

        if ($request->filled('commission_paid')) {
            if ($request->input('commission_paid') === 'Yes') {
                $query->where('is_paid_processing_amount', 'Yes');
            } else {
                $query->where(function ($q) {
                    $q->where('is_paid_processing_amount', '!=', 'Yes')->orWhereNull('is_paid_processing_amount');
                });
            }
        }

        if ($request->filled('delivery_payable')) {
            if ($request->input('delivery_payable') === 'No') {
                $query->where('is_delivery_charge_payable', 'No');
            } else {
                $query->where(function ($q) {
                    $q->where('is_delivery_charge_payable', '!=', 'No')->orWhereNull('is_delivery_charge_payable');
                });
            }
        }

        if ($request->filled('delivery_paid_by')) {
            $paidBy = $request->input('delivery_paid_by');
            if ($paidBy === 'not_paid') {
                $query->where(function ($q) {
                    $q->whereNull('delivery_charge_pay_by')->orWhere('delivery_charge_pay_by', '');
                });
            } else {
                $query->where('delivery_charge_pay_by', $paidBy);
            }
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->input('date_to'));
        }

        return $query;
    }

    /**
     * Totals across every order matching the filters (not just the current page).
     */
    public static function summary(Builder $query): array
    {
        $s = [
            'orders'                  => 0,
            'subtotal'                => 0.0,
            'discount'                => 0.0,
            'total'                   => 0.0,
            'delivery_charge'         => 0.0,
            'delivery_customer'       => 0.0,
            'delivery_shop'           => 0.0,
            'benefit'                 => 0.0,
            'commission'              => 0.0,
            'commission_paid'         => 0.0,
            'commission_unpaid'       => 0.0,
            'net_benefit'             => 0.0,
            'assigned_orders'         => 0,
            'pct_sum'                 => 0.0,
        ];

        (clone $query)->reorder()
            ->with('orderProducts.product:id,purchase_price,selling_price,price')
            ->chunkById(300, function ($orders) use (&$s) {
                foreach ($orders as $order) {
                    $f = $order->financials();
                    $s['orders']++;
                    $s['subtotal'] += $f['subtotal'];
                    $s['discount'] += $f['discount'];
                    $s['total'] += $f['total'];
                    $s['delivery_charge'] += $f['delivery_charge'];
                    $s[$f['delivery_payable'] ? 'delivery_customer' : 'delivery_shop'] += $f['delivery_charge'];
                    $s['benefit'] += $f['benefit'];
                    $s['commission'] += $f['commission'];
                    $s[$f['commission_paid'] ? 'commission_paid' : 'commission_unpaid'] += $f['commission'];
                    $s['net_benefit'] += $f['net_benefit'];
                    if ($order->order_processing_by) {
                        $s['assigned_orders']++;
                        $s['pct_sum'] += $f['commission_pct'];
                    }
                }
            });

        $s['avg_commission_pct'] = $s['assigned_orders'] ? round($s['pct_sum'] / $s['assigned_orders'], 2) : 0;
        unset($s['pct_sum']);

        return $s;
    }

    /** Distinct payment methods stored on orders, for the filter dropdown. */
    public static function paymentMethods(): array
    {
        return Order::whereNotNull('payment_method')->where('payment_method', '!=', '')
            ->distinct()->orderBy('payment_method')->pluck('payment_method')
            ->mapWithKeys(fn ($m) => [$m => strtoupper(str_replace('_', ' ', $m))])
            ->toArray();
    }
}
