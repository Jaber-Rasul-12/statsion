<?php namespace Statsion\Statsion\Controllers;

use Backend\Classes\Controller;
use BackendMenu;
use Statsion\Statsion\Models\Point;
use Statsion\Statsion\Models\Product;
use Statsion\Statsion\Models\Input;
use Statsion\Statsion\Models\Surplu;
use Statsion\Statsion\Models\Purchase;
use Jaber\Hr\Models\Payroll;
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

        // ------------------------------------------------------------
        // 1) جلب نقاط البيع
        // ------------------------------------------------------------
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

        // ------------------------------------------------------------
        // 2) حسابات المبيعات والتكلفة والربح الإجمالي
        // ------------------------------------------------------------
        $totalSales  = 0;
        $totalCost   = 0;
        $totalProfit = 0;

        $inputSales = 0;  $inputCost = 0;  $inputProfit = 0;  $inputCount = 0; $inputQt = 0;
        $surplusSales = 0; $surplusCost = 0; $surplusProfit = 0; $surplusCount = 0; $surplusQt = 0;

        foreach ($points as $point) {
            $qty       = (float) $point->qt;
            $salePrice = (float) $point->price;

            if (!empty($point->input_id) && $point->input) {
                $unitCost = (float) ($point->input->buying_price ?? 0);
                $cost     = $unitCost * $qty;
                $profit   = $salePrice - $cost;

                $inputSales  += $salePrice;
                $inputCost   += $cost;
                $inputProfit += $profit;
                $inputCount++;
                $inputQt     += $qty;
            } else {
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

        // ------------------------------------------------------------
        // 3) الرواتب والمصروفات (شهري / سنوي فقط)
        // ------------------------------------------------------------
        $totalSalaries    = 0;
        $totalPurchases   = 0;
        $salariesDetails  = [];
        $purchasesDetails = [];

        if (in_array($type, ['monthly', 'yearly'])) {

            // --- الرواتب ---
            $payrollQuery = $this->getPayrollQueryByPeriod($type, $type === 'monthly'
                ? post('month', date('Y-m'))
                : post('year', date('Y'))
            );

            if ($payrollQuery) {
                $payrolls = $payrollQuery->get();

                foreach ($payrolls as $payroll) {
                    $totalSalaries += (float) $payroll->net_salary;

                    $employeeName = 'موظف #' . $payroll->employee_id;
                    if (!empty($payroll->employee_id)) {
                        $emp = DB::table('jaber_hr_employees')->where('id', $payroll->employee_id)->first();
                        if ($emp) {
                            $employeeName = trim(($emp->first_name ?? '') . ' ' . ($emp->last_name ?? ''));
                        }
                    }

                    $centerName = '—';
                    if (!empty($payroll->center_id)) {
                        $center = DB::table('jaber_centersmanagement_centers')->where('id', $payroll->center_id)->first();
                        if ($center) $centerName = $center->name;
                    }

                    $salariesDetails[] = [
                        'employee'     => $employeeName,
                        'net_salary'   => number_format((float) $payroll->net_salary, 2),
                        'basic_salary' => number_format((float) $payroll->basic_salary, 2),
                        'deductions'   => number_format((float) $payroll->total_deduction, 2),
                        'rewards'      => number_format((float) $payroll->total_reward, 2),
                        'center'       => $centerName,
                    ];
                }
            }

            // --- المشتريات ---
            $purchaseQuery = Purchase::query();

            if ($type === 'monthly') {
                $month = post('month', date('Y-m'));
                if (strlen($month) === 7) {
                    $purchaseQuery->whereYear('purchase_date', substr($month, 0, 4))
                                  ->whereMonth('purchase_date', substr($month, 5, 2));
                }
            } elseif ($type === 'yearly') {
                $purchaseQuery->whereYear('purchase_date', post('year', date('Y')));
            }

            $purchases = $purchaseQuery->get();

            foreach ($purchases as $purchase) {
                $totalPurchases += (float) $purchase->total_price;

                $purchasesDetails[] = [
                    'material'      => $purchase->material ?? '—',
                    'supplier'      => $purchase->supplier ?? '—',
                    'quantity'      => $purchase->quantity,
                    'unit_price'    => number_format((float) $purchase->unit_price, 2),
                    'total_price'   => number_format((float) $purchase->total_price, 2),
                    'purchase_date' => $purchase->purchase_date,
                ];
            }
        }

        // صافي الربح النهائي بعد خصم الرواتب والمشتريات
        $netProfitAfterExpenses = $totalProfit - $totalSalaries - $totalPurchases;

        // هامش الربح النهائي
        $totalExpenses = $totalCost + $totalSalaries + $totalPurchases;
        $finalProfitMargin = $totalExpenses > 0
            ? ($netProfitAfterExpenses / $totalExpenses) * 100
            : ($netProfitAfterExpenses > 0 ? 100 : 0);

        // ------------------------------------------------------------
        // 4) المخزون المتبقي وقيمته (مدخلات + فوائض)
        // ------------------------------------------------------------
        $inventory = $this->getInventoryData($productId);

        // ------------------------------------------------------------
        // 5) بيانات الرسم البياني وتحليل المنتجات
        // ------------------------------------------------------------
        $chartData   = $this->getChartData($points, $type);
        $productData = $this->getProductData($points);
        $priceData   = $this->getPriceData($points);

        // ------------------------------------------------------------
        // 6) تنسيق النقاط
        // ------------------------------------------------------------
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
                    'total_sales'               => number_format($totalSales, 2),
                    'total_cost'                => number_format($totalCost, 2),
                    'total_profit'              => number_format($totalProfit, 2),
                    'profit_margin'             => number_format($finalProfitMargin, 1),

                    'total_salaries'            => number_format($totalSalaries, 2),
                    'total_purchases'           => number_format($totalPurchases, 2),
                    'total_expenses'            => number_format($totalCost + $totalSalaries + $totalPurchases, 2),
                    'net_profit_after_expenses' => number_format($netProfitAfterExpenses, 2),
                    'final_profit_margin'       => number_format($finalProfitMargin, 1),

                    'total_quantity'            => number_format($totalQuantity, 2),
                    'total_transactions'        => $totalTransactions,
                    'average_sale'              => number_format($averageSale, 2),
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
                'expenses' => [
                    'salaries'  => $salariesDetails,
                    'purchases' => $purchasesDetails,
                    'show'      => in_array($type, ['monthly', 'yearly']),
                ],
                'inventory'    => $inventory,
                'chart'        => $chartData,
                'product_data' => $productData,
                'price_data'   => $priceData,
            ]
        ];
    }

    // ================================================================
    //  استعلام الرواتب حسب الفترة (شهري / سنوي)
    // ================================================================
    protected function getPayrollQueryByPeriod($type, $period)
    {
        $query = Payroll::query();

        if ($type === 'monthly' && strlen($period) === 7) {
            $year  = (int) substr($period, 0, 4);
            $month = (int) substr($period, 5, 2);

            $yearRow = DB::table('jaber_hr_years')->where('name', (string) $year)->first();
            if (!$yearRow) {
                return null;
            }

            $monthRow = DB::table('jaber_hr_months')
                ->where('name', (string) $month)
                ->where('year_id', $yearRow->id)
                ->first();
            if (!$monthRow) {
                return null;
            }

            return $query->where('year_id', $yearRow->id)
                         ->where('month_id', $monthRow->id);
        }

        if ($type === 'yearly') {
            $year = (int) $period;
            $yearRow = DB::table('jaber_hr_years')->where('name', (string) $year)->first();
            if (!$yearRow) {
                return null;
            }

            return $query->where('year_id', $yearRow->id);
        }

        return null;
    }

    // ================================================================
    //  المخزون المتبقي وقيمته (مدخلات + فوائض)
    // ================================================================
    protected function getInventoryData($productId = null)
    {
        $rows           = [];
        $totalRemaining = 0;
        $totalValueSell = 0;
        $totalValueCost = 0;

        // ============================================================
        // 1) المدخلات (inputs)
        // ============================================================
        $inputQuery = Input::with(['product', 'tank', 'prices']);
        if ($productId) {
            $inputQuery->where('product_id', $productId);
        }
        $inputs = $inputQuery->get();

        $usedInputQtMap = Point::query()
            ->selectRaw('input_id, SUM(qt) as used_qt')
            ->whereNotNull('input_id')
            ->groupBy('input_id')
            ->pluck('used_qt', 'input_id')
            ->toArray();

        foreach ($inputs as $input) {
            $totalQt   = (float) ($input->qt ?? 0);
            $usedQt    = (float) ($usedInputQtMap[$input->id] ?? 0);
            $remaining = $totalQt - $usedQt;

            if ($remaining <= 0) {
                continue;
            }

            $activePrice  = $input->prices()->where('status', 1)->first();
            $sellingPrice = $activePrice ? (float) $activePrice->selling_price : 0;
            $buyingPrice  = (float) ($input->buying_price ?? 0);

            $valueSell = $remaining * $sellingPrice;
            $valueCost = $remaining * $buyingPrice;

            $totalRemaining += $remaining;
            $totalValueSell += $valueSell;
            $totalValueCost += $valueCost;

            $rows[] = [
                'source'         => 'input',
                'source_label'   => 'مدخل',
                'input_id'       => $input->id,
                'product_name'   => $input->product ? $input->product->name : 'مدخل #' . $input->id,
                'tank_name'      => $input->tank ? $input->tank->name : '—',
                'tank_capacity'  => $input->tank ? $input->tank->capacity : 0,
                'remaining'      => number_format($remaining, 2),
                'remaining_raw'  => $remaining,
                'total_qt'       => number_format($totalQt, 2),
                'used_qt'        => number_format($usedQt, 2),
                'selling_price'  => number_format($sellingPrice, 2),
                'buying_price'   => number_format($buyingPrice, 2),
                'value_sell'     => number_format($valueSell, 2),
                'value_cost'     => number_format($valueCost, 2),
                'currency'       => $input->currency ?? 'USD',
                'currency_label' => trans('statsion.statsion::lang.model.input.' . ($input->currency ?? 'USD')),
            ];
        }

        // ============================================================
        // 2) الفوائض (surplus)
        // ============================================================
        $surplusQuery = Surplu::with(['product', 'tank_from', 'tank_to']);
        if ($productId) {
            $surplusQuery->where('product_id', $productId);
        }
        $surpluses = $surplusQuery->get();

        $usedSurplusQtMap = Point::query()
            ->selectRaw('surplus_id, SUM(qt) as used_qt')
            ->whereNotNull('surplus_id')
            ->groupBy('surplus_id')
            ->pluck('used_qt', 'surplus_id')
            ->toArray();

        foreach ($surpluses as $surplus) {
            $totalQt   = (float) ($surplus->qt ?? 0);
            $usedQt    = (float) ($usedSurplusQtMap[$surplus->id] ?? 0);
            $remaining = $totalQt - $usedQt;

            if ($remaining <= 0) {
                continue;
            }

            $sellingPrice = (float) ($surplus->selling_price ?? 0);
            $buyingPrice  = 0;

            $valueSell = $remaining * $sellingPrice;
            $valueCost = $remaining * $buyingPrice;

            $totalRemaining += $remaining;
            $totalValueSell += $valueSell;
            $totalValueCost += $valueCost;

            $from = $surplus->tank_from ? $surplus->tank_from->name : '—';
            $to   = $surplus->tank_to   ? $surplus->tank_to->name   : '—';

            $rows[] = [
                'source'         => 'surplus',
                'source_label'   => 'فائض',
                'surplus_id'     => $surplus->id,
                'product_name'   => $surplus->product ? $surplus->product->name : 'فائض #' . $surplus->id,
                'tank_name'      => "{$from} → {$to}",
                'tank_capacity'  => 0,
                'remaining'      => number_format($remaining, 2),
                'remaining_raw'  => $remaining,
                'total_qt'       => number_format($totalQt, 2),
                'used_qt'        => number_format($usedQt, 2),
                'selling_price'  => number_format($sellingPrice, 2),
                'buying_price'   => number_format($buyingPrice, 2),
                'value_sell'     => number_format($valueSell, 2),
                'value_cost'     => number_format($valueCost, 2),
                'currency'       => $surplus->currency ?? 'USD',
                'currency_label' => trans('statsion.statsion::lang.model.surplu.' . ($surplus->currency ?? 'USD')),
            ];
        }

        // ============================================================
        // 3) ملخص حسب المصدر
        // ============================================================
        $bySource = [
            'input' => [
                'count'      => 0,
                'remaining'  => 0,
                'value_sell' => 0,
                'value_cost' => 0,
            ],
            'surplus' => [
                'count'      => 0,
                'remaining'  => 0,
                'value_sell' => 0,
                'value_cost' => 0,
            ],
        ];

        foreach ($rows as $row) {
            $src = $row['source'];
            $bySource[$src]['count']      += 1;
            $bySource[$src]['remaining']  += (float) $row['remaining_raw'];
            $bySource[$src]['value_sell'] += (float) str_replace(',', '', $row['value_sell']);
            $bySource[$src]['value_cost'] += (float) str_replace(',', '', $row['value_cost']);
        }

        foreach ($bySource as $src => &$data) {
            $data['remaining']  = number_format($data['remaining'], 2);
            $data['value_sell'] = number_format($data['value_sell'], 2);
            $data['value_cost'] = number_format($data['value_cost'], 2);
        }
        unset($data);

        return [
            'rows'             => $rows,
            'total_remaining'  => number_format($totalRemaining, 2),
            'total_value_sell' => number_format($totalValueSell, 2),
            'total_value_cost' => number_format($totalValueCost, 2),
            'potential_profit' => number_format($totalValueSell - $totalValueCost, 2),
            'items_count'      => count($rows),
            'by_source'        => $bySource,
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
    //  تجميع المبيعات حسب سعر البيع
    // ================================================================
    protected function getPriceData($points)
    {
        $grouped = [];

        foreach ($points as $point) {
            $price    = (float) $point->price;
            $currency = $point->currency ?? 'USD';
            $key      = number_format($price, 2, '.', '') . '|' . $currency;

            if (!isset($grouped[$key])) {
                $grouped[$key] = [
                    'price'          => $price,
                    'currency'       => $currency,
                    'currency_label' => trans('statsion.statsion::lang.model.input.' . $currency),
                    'quantity'       => 0,
                    'transactions'   => 0,
                    'total'          => 0,
                ];
            }

            $grouped[$key]['quantity']     += (float) $point->qt;
            $grouped[$key]['transactions'] += 1;
            $grouped[$key]['total']        += $price;
        }

        // ترتيب تنازلي حسب السعر
        usort($grouped, function ($a, $b) {
            return $b['price'] <=> $a['price'];
        });

        // تنسيق
        foreach ($grouped as &$row) {
            $row['price']    = number_format($row['price'], 2);
            $row['quantity'] = number_format($row['quantity'], 2);
            $row['total']    = number_format($row['total'], 2);
        }
        unset($row);

        return $grouped;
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