<?php

namespace App\Support;

use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Builds the .xlsx export of the admin order list using the same filters as the list page.
 */
class OrderExport
{
    private const MONEY = '#,##0.00';

    public static function download(Request $request, array $orderStatuses, array $paymentStatuses, array $shippingMethods, array $deliveryPayBy): StreamedResponse
    {
        $query = OrderReport::filteredQuery($request);
        $summary = OrderReport::summary($query);

        $book = new Spreadsheet();
        $sheet = $book->getActiveSheet();
        $sheet->setTitle('Orders');

        // ---- Title + applied filters ----
        $sheet->setCellValue('A1', 'BD Mega Shop - Order Report');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $sheet->setCellValue('A2', 'Generated: ' . now()->format('d M Y, h:i A'));
        $sheet->setCellValue('A3', 'Filters: ' . self::describeFilters($request, $orderStatuses, $paymentStatuses, $shippingMethods, $deliveryPayBy));
        $sheet->getStyle('A2:A3')->getFont()->setItalic(true)->getColor()->setRGB('64748B');

        // ---- Summary block ----
        $summaryRows = [
            ['Total Orders', $summary['orders'], false],
            ['Total Amount (customer pays)', $summary['total'], true],
            ['Products Subtotal', $summary['subtotal'], true],
            ['Discount', $summary['discount'], true],
            ['Delivery Charge (all)', $summary['delivery_charge'], true],
            ['Delivery Charge - payable by customer', $summary['delivery_customer'], true],
            ['Delivery Charge - covered by shop', $summary['delivery_shop'], true],
            ['Order Benefit (gross)', $summary['benefit'], true],
            ['Assigned Person Commission (avg ' . $summary['avg_commission_pct'] . '%)', $summary['commission'], true],
            ['Commission Paid', $summary['commission_paid'], true],
            ['Commission Unpaid', $summary['commission_unpaid'], true],
            ['Net Benefit', $summary['net_benefit'], true],
        ];
        $r = 5;
        $sheet->setCellValue("A{$r}", 'Summary');
        $sheet->getStyle("A{$r}")->getFont()->setBold(true)->setSize(12);
        $r++;
        foreach ($summaryRows as [$label, $value, $isMoney]) {
            $sheet->setCellValue("A{$r}", $label);
            $sheet->setCellValue("C{$r}", $value);
            $sheet->mergeCells("A{$r}:B{$r}");
            $sheet->getStyle("A{$r}")->getFont()->setBold(true);
            if ($isMoney) {
                $sheet->getStyle("C{$r}")->getNumberFormat()->setFormatCode(self::MONEY);
            }
            $r++;
        }
        $sheet->getStyle('A6:C' . ($r - 1))->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E2E8F0');

        // ---- Orders table ----
        $r += 1;
        $headers = [
            'SL', 'Order #', 'Date', 'Customer', 'Phone', 'Items', 'Payment Method', 'Payment Status',
            'Order Status', 'Courier', 'Tracking #', 'Subtotal', 'Discount', 'Delivery Charge',
            'Delivery Payable By', 'Delivery Paid Via', 'Total', 'Benefit', 'Assigned Person',
            'Commission %', 'Commission', 'Commission Paid', 'Net Benefit',
        ];
        $headerRow = $r;
        $sheet->fromArray($headers, null, "A{$headerRow}");
        $lastCol = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex(count($headers));
        $sheet->getStyle("A{$headerRow}:{$lastCol}{$headerRow}")->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '065F46']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
        ]);

        $r++;
        $firstDataRow = $r;
        $sl = 1;
        (clone $query)
            ->with(['processor:id,name', 'orderProducts.product:id,purchase_price,selling_price,price'])
            ->withCount('orderProducts')
            ->orderBy('id', 'desc')
            ->chunk(300, function ($orders) use ($sheet, &$r, &$sl, $orderStatuses, $paymentStatuses, $shippingMethods, $deliveryPayBy) {
                foreach ($orders as $order) {
                    $f = $order->financials();
                    $assigned = $order->processor ? $order->processor->name : ($order->order_processing_by ? 'User #' . $order->order_processing_by : 'Unassigned');
                    $sheet->fromArray([
                        $sl++,
                        $order->order_number ?? $order->id,
                        $order->created_at ? $order->created_at->format('d M Y h:i A') : '',
                        $order->name,
                        $order->phone,
                        $order->order_products_count,
                        strtoupper(str_replace('_', ' ', (string) $order->payment_method)),
                        $paymentStatuses[$order->payment_status] ?? ucfirst((string) $order->payment_status),
                        $orderStatuses[$order->order_status] ?? ucfirst((string) $order->order_status),
                        $shippingMethods[$order->shipping_method] ?? (string) $order->shipping_method,
                        (string) $order->tracking_number,
                        $f['subtotal'],
                        $f['discount'],
                        $f['delivery_charge'],
                        $f['delivery_payable'] ? 'Customer' : 'Shop',
                        $deliveryPayBy[$order->delivery_charge_pay_by] ?? 'Not Paid Yet',
                        $f['total'],
                        $f['benefit'],
                        $assigned,
                        $order->order_processing_by ? $f['commission_pct'] / 100 : null,
                        $f['commission'],
                        $order->order_processing_by ? ($f['commission_paid'] ? 'Yes' : 'No') : '-',
                        $f['net_benefit'],
                    ], null, "A{$r}", true); // strict null check so 0.00 values are written, not skipped
                    // Phone / order numbers must stay text (keep leading zeros)
                    $sheet->setCellValueExplicit("E{$r}", (string) $order->phone, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                    $r++;
                }
            });
        $lastDataRow = $r - 1;

        if ($lastDataRow >= $firstDataRow) {
            foreach (['L', 'M', 'N', 'Q', 'R', 'U', 'W'] as $col) {
                $sheet->getStyle("{$col}{$firstDataRow}:{$col}{$lastDataRow}")->getNumberFormat()->setFormatCode(self::MONEY);
            }
            $sheet->getStyle("T{$firstDataRow}:T{$lastDataRow}")->getNumberFormat()->setFormatCode('0.00%');

            // Totals row
            $sheet->setCellValue("A{$r}", 'TOTAL');
            $sheet->mergeCells("A{$r}:K{$r}");
            foreach (['L', 'M', 'N', 'Q', 'R', 'U', 'W'] as $col) {
                $sheet->setCellValue("{$col}{$r}", "=SUM({$col}{$firstDataRow}:{$col}{$lastDataRow})");
                $sheet->getStyle("{$col}{$r}")->getNumberFormat()->setFormatCode(self::MONEY);
            }
            $sheet->getStyle("A{$r}:{$lastCol}{$r}")->applyFromArray([
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'ECFDF5']],
            ]);
        } else {
            $sheet->setCellValue("A{$r}", 'No orders found for the selected filters.');
        }

        $sheet->getStyle("A{$headerRow}:{$lastCol}{$r}")->getBorders()->getAllBorders()
            ->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E2E8F0');
        $sheet->freezePane('A' . ($headerRow + 1));
        $sheet->setAutoFilter("A{$headerRow}:{$lastCol}" . max($headerRow, $lastDataRow));

        $widths = ['A' => 6, 'B' => 22, 'C' => 20, 'D' => 22, 'E' => 15, 'F' => 7, 'G' => 14, 'H' => 14, 'I' => 16,
            'J' => 14, 'K' => 16, 'L' => 13, 'M' => 11, 'N' => 13, 'O' => 14, 'P' => 14, 'Q' => 13, 'R' => 13,
            'S' => 20, 'T' => 12, 'U' => 13, 'V' => 13, 'W' => 13];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        $fileName = 'orders-' . now()->format('Ymd-His') . '.xlsx';

        return new StreamedResponse(function () use ($book) {
            (new Xlsx($book))->save('php://output');
        }, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            'Cache-Control'       => 'max-age=0',
        ]);
    }

    private static function describeFilters(Request $request, array $orderStatuses, array $paymentStatuses, array $shippingMethods, array $deliveryPayBy): string
    {
        $parts = [];
        if ($request->filled('search')) $parts[] = 'Search "' . $request->input('search') . '"';
        if ($request->filled('order_status')) $parts[] = 'Status: ' . ($orderStatuses[$request->input('order_status')] ?? $request->input('order_status'));
        if ($request->filled('payment_status')) $parts[] = 'Payment: ' . ($paymentStatuses[$request->input('payment_status')] ?? $request->input('payment_status'));
        if ($request->filled('payment_method')) $parts[] = 'Method: ' . strtoupper($request->input('payment_method'));
        if ($request->filled('shipping_method')) $parts[] = 'Courier: ' . ($shippingMethods[$request->input('shipping_method')] ?? $request->input('shipping_method'));
        if ($request->filled('assigned_to')) {
            $a = $request->input('assigned_to');
            $parts[] = 'Assigned: ' . ($a === 'unassigned' ? 'Unassigned' : (\App\Models\User::where('id', (int) $a)->value('name') ?? 'User #' . $a));
        }
        if ($request->filled('commission_paid')) $parts[] = 'Commission paid: ' . $request->input('commission_paid');
        if ($request->filled('delivery_payable')) $parts[] = 'Delivery payable by ' . ($request->input('delivery_payable') === 'No' ? 'Shop' : 'Customer');
        if ($request->filled('delivery_paid_by')) $parts[] = 'Delivery paid via: ' . ($deliveryPayBy[$request->input('delivery_paid_by')] ?? 'Not Paid Yet');
        if ($request->filled('date_from')) $parts[] = 'From ' . $request->input('date_from');
        if ($request->filled('date_to')) $parts[] = 'To ' . $request->input('date_to');

        return $parts ? implode(' | ', $parts) : 'None (all orders)';
    }
}
