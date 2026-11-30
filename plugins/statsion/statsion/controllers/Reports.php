<?php namespace Statsion\Statsion\Controllers;

use Backend\Classes\Controller;
use BackendMenu;
use Statsion\Statsion\Models\Point;
use Statsion\Statsion\Models\Product;
use Statsion\Statsion\Models\Input;
use Statsion\Statsion\Models\Surplu;
use Carbon\Carbon;
use DB;

class Reports extends Controller
{
    public $implement = [];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Statsion.Statsion', 'menu', 'reports');

        $this->addCss('/plugins/statsion/statsion/assets/css/reports.css');
        $this->addJs('/plugins/statsion/statsion/assets/js/reports.js');
        $this->addJs('https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js');
    }

    // ================================================================
    //  صفحة التقارير
    // ================================================================
    public function index()
    {
        $this->pageTitle = 'نظام التقارير';

        $this->vars['products']        = Product::orderBy('name')->get();
        $this->vars['today']           = date('Y-m-d');
        $this->vars['firstDayOfMonth'] = date('Y-m-01');
        $this->vars['currentMonth']    = date('Y-m');
        $this->vars['currentYear']     = date('Y');
    }

    // ================================================================
    //  تقرير المبيعات (AJAX)
    // ================================================================
    public function onGetSalesReport()
    {
        $type      = post('type', 'monthly');
        $startDate = post('start_date');
        $endDate   = post('end_date');
        $productId = post('product_id');

        $query = Point::with(['product', 'input', 'surplu']);

        switch ($type) {
            case 'daily':
                $date = post('date', date('Y-m-d'));
                $query->whereDate('created_at', $date);
                break;
            case 'monthly':
                $month = post('month', date('Y-m'));
                if (strlen($month) === 7) {
                    $query->whereYear('created_at', substr($month, 0, 4))
                          ->whereMonth('created_at', substr($month, 5, 2));
                }
                break;
            case 'yearly':
                $query->whereYear('created_at', post('year', date('Y')));
                break;
            case 'custom':
                if ($startDate) $query->whereDate('created_at', '>=', $startDate);
                if ($endDate)   $query->whereDate('created_at', '<=', $endDate);
                break;
        }

        if ($productId) {
            $query->where('product_id', $productId);
        }

        $points = $query->orderBy('created_at', 'desc')->get();

        // ================================================================
        //  حسابات مالية
        // ================================================================
        $totalSales  = 0;
        $totalCost   = 0;
        $totalProfit = 0;

        $inputSales = 0;  $inputCost = 0;  $inputProfit = 0;  $inputCount = 0; $inputQt = 0;
        $surplusSales = 0; $surplusCost = 0; $surplusProfit = 0; $surplusCount = 0; $surplusQt = 0;

        foreach ($points as $point) {
            $qty       = (float) $point->qt;
            $salePrice = (float) $point->price;

            if (!empty($point->input_id) && $point->input) {
                // بيع من مدخل → التكلفة = سعر الشراء × الكمية
                $unitCost = (float) ($point->input->buying_price ?? 0);
                $cost     = $unitCost * $qty;
                $profit   = $salePrice - $cost;

                $inputSales  += $salePrice;
                $inputCost   += $cost;
                $inputProfit += $profit;
                $inputCount++;
                $inputQt     += $qty;
            } else {
                // بيع من فائض → لا تكلفة (تحويل داخلي)
                $cost   = 0;
                $profit = $salePrice;

                $surplusSales  += $salePrice;
                $surplusCost   += $cost;
                $surplusProfit += $profit;
                $surplusCount++;
                $surplusQt     += $qty;
            }

            $totalSales  += $salePrice;
            $totalCost   += $cost;
            $totalProfit += $profit;
        }

        $totalTransactions = $points->count();
        $totalQuantity     = $points->sum('qt');
        $averageSale       = $totalTransactions > 0 ? $totalSales / $totalTransactions : 0;
        $profitMargin      = $totalCost > 0
            ? ($totalProfit / $totalCost) * 100
            : ($totalProfit > 0 ? 100 : 0);

        $chartData   = $this->getChartData($points, $type);
        $productData = $this->getProductData($points);

        // تنسيق النقاط
        $pointsData = $points->map(function ($point) {
            $isSurplus = !empty($point->surplus_id);

            $itemName = 'غير معروف';
            $currency = $point->currency;

            if ($isSurplus && $point->surplu) {
                $from = $point->surplu->tank_from ? $point->surplu->tank_from->name : '—';
                $to   = $point->surplu->tank_to   ? $point->surplu->tank_to->name   : '—';
                $itemName = "فائض: {$from} → {$to}";
            } elseif ($point->input) {
                $itemName = $point->input->product
                    ? $point->input->product->name
                    : 'مدخل #' . $point->input_id;
            } elseif ($point->product) {
                $itemName = $point->product->name;
            }

            $qty       = (float) $point->qt;
            $salePrice = (float) $point->price;

            if (!$isSurplus && $point->input) {
                $unitCost = (float) ($point->input->buying_price ?? 0);
                $cost     = $unitCost * $qty;
                $profit   = $salePrice - $cost;
            } else {
                $cost   = 0;
                $profit = $salePrice;
            }

            return [
                'id'             => $point->id,
                'type'           => $isSurplus ? 'surplus' : 'input',
                'type_label'     => $isSurplus ? 'فائض' : 'مدخل',
                'item_name'      => $itemName,
                'product_name'   => $point->product ? $point->product->name : '—',
                'qt'             => $point->qt,
                'price'          => number_format($salePrice, 2),
                'price_raw'      => $salePrice,
                'cost'           => number_format($cost, 2),
                'profit'         => number_format($profit, 2),
                'profit_raw'     => $profit,
                'currency'       => $currency,
                'currency_label' => trans('statsion.statsion::lang.model.input.' . $currency),
                'created_at'     => $point->created_at->format('Y-m-d H:i:s'),
                'date'           => $point->created_at->format('Y-m-d'),
                'time'           => $point->created_at->diffForHumans(),
            ];
        });

        return [
            'success' => true,
            'data' => [
                'points'  => $pointsData,
                'summary' => [
                    'total_sales'        => number_format($totalSales, 2),
                    'total_cost'         => number_format($totalCost, 2),
                    'total_profit'       => number_format($totalProfit, 2),
                    'profit_margin'      => number_format($profitMargin, 1),
                    'total_quantity'     => number_format($totalQuantity, 2),
                    'total_transactions' => $totalTransactions,
                    'average_sale'       => number_format($averageSale, 2),
                ],
                'by_type' => [
                    'input' => [
                        'count'  => $inputCount,
                        'qt'     => $inputQt,
                        'total'  => number_format($inputSales, 2),
                        'cost'   => number_format($inputCost, 2),
                        'profit' => number_format($inputProfit, 2),
                    ],
                    'surplus' => [
                        'count'  => $surplusCount,
                        'qt'     => $surplusQt,
                        'total'  => number_format($surplusSales, 2),
                        'cost'   => number_format($surplusCost, 2),
                        'profit' => number_format($surplusProfit, 2),
                    ],
                ],
                'chart'        => $chartData,
                'product_data' => $productData,
            ]
        ];
    }

    // ================================================================
    //  بيانات الرسم البياني
    // ================================================================
    protected function getChartData($points, $type)
    {
        $grouped = [];

        foreach ($points as $point) {
            $date = $point->created_at->format('Y-m-d');

            if ($type == 'monthly') {
                $date = $point->created_at->format('d');
            } elseif ($type == 'yearly') {
                $date = $point->created_at->format('M');
            }

            if (!isset($grouped[$date])) $grouped[$date] = 0;
            $grouped[$date] += $point->price;
        }

        if ($type == 'monthly') {
            ksort($grouped);
        } elseif ($type == 'yearly') {
            $months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
            $sorted = [];
            foreach ($months as $month) {
                $sorted[$month] = $grouped[$month] ?? 0;
            }
            $grouped = $sorted;
        } else {
            ksort($grouped);
        }

        return [
            'labels' => array_keys($grouped),
            'values' => array_values($grouped),
        ];
    }

    // ================================================================
    //  تجميع حسب المنتج (مع الربح)
    // ================================================================
    protected function getProductData($points)
    {
        $grouped = [];

        foreach ($points as $point) {
            $name      = $point->product->name ?? 'غير معروف';
            $isSurplus = !empty($point->surplus_id);
            $qty       = (float) $point->qt;
            $salePrice = (float) $point->price;

            if (!$isSurplus && $point->input) {
                $unitCost = (float) ($point->input->buying_price ?? 0);
                $profit = $salePrice - ($unitCost * $qty);
            } else {
                $profit = $salePrice;
            }

            if (!isset($grouped[$name])) {
                $grouped[$name] = [
                    'name'         => $name,
                    'quantity'     => 0,
                    'total'        => 0,
                    'profit'       => 0,
                    'transactions' => 0,
                ];
            }
            $grouped[$name]['quantity']     += $qty;
            $grouped[$name]['total']        += $salePrice;
            $grouped[$name]['profit']       += $profit;
            $grouped[$name]['transactions'] += 1;
        }

        return array_values($grouped);
    }

    // ================================================================
    //  تصدير CSV
    // ================================================================
    public function onExportExcel()
    {
        $points = post('points', []);

        if (empty($points)) {
            return ['success' => false, 'message' => 'لا توجد بيانات للتصدير'];
        }

        $filename = 'report_' . date('Y-m-d_H-i-s') . '.csv';
        $handle   = fopen('php://memory', 'w');

        fputcsv($handle, ['#', 'النوع', 'العنصر', 'المنتج', 'الكمية', 'السعر', 'التكلفة', 'الربح', 'العملة', 'التاريخ']);

        foreach ($points as $index => $point) {
            fputcsv($handle, [
                $index + 1,
                $point['type_label']     ?? '',
                $point['item_name']      ?? '',
                $point['product_name']   ?? '',
                $point['qt']             ?? '',
                $point['price']          ?? '',
                $point['cost']           ?? '',
                $point['profit']         ?? '',
                $point['currency_label'] ?? ($point['currency'] ?? ''),
                $point['created_at']     ?? '',
            ]);
        }

        fseek($handle, 0);
        $content = stream_get_contents($handle);
        fclose($handle);

        return [
            'success'  => true,
            'filename' => $filename,
            'content'  => base64_encode($content),
        ];
    }
}