<?php namespace Statsion\Statsion\Controllers;

use Backend\Classes\Controller;
use BackendMenu;
use Statsion\Statsion\Models\Product;
use Statsion\Statsion\Models\Input;
use Statsion\Statsion\Models\Point;
use Statsion\Statsion\Models\Tank;
use Statsion\Statsion\Models\Surplu;
use Carbon\Carbon;
use DB;

class Dashboard extends Controller
{
    public $implement = [];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Statsion.Statsion', 'menu', 'dashboard');

        $this->addCss('/plugins/statsion/statsion/assets/css/dashboard.css');
        $this->addJs('/plugins/statsion/statsion/assets/js/dashboard.js');
        $this->addJs('https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js');
    }

    // ================================================================
    //  صفحة اللوحة
    // ================================================================
    public function index()
    {
        $this->pageTitle = 'لوحة الإدارة';

        $this->vars['stats']         = $this->getMainStats();
        $this->vars['tanks']         = $this->getTanksWithResidual();
        $this->vars['surplus']       = $this->getSurplusWithResidual();
        $this->vars['recentPoints']  = $this->getRecentPoints(10);
        $this->vars['topProducts']   = $this->getTopProducts(5);
        $this->vars['salesChart']    = $this->getLast7DaysSales();
        $this->vars['profitChart']   = $this->getLast7DaysProfit();
    }

    // ================================================================
    //  الإحصائيات الرئيسية
    // ================================================================
    protected function getMainStats()
    {
        $today      = Carbon::today();
        $monthStart = Carbon::now()->startOfMonth();
        $yearStart  = Carbon::now()->startOfYear();

        // مبيعات اليوم
        $todaySales  = Point::whereDate('created_at', $today)->sum('price') ?? 0;
        $todayCount  = Point::whereDate('created_at', $today)->count();

        // مبيعات الشهر
        $monthSales  = Point::where('created_at', '>=', $monthStart)->sum('price') ?? 0;
        $monthCount  = Point::where('created_at', '>=', $monthStart)->count();

        // مبيعات السنة
        $yearSales   = Point::where('created_at', '>=', $yearStart)->sum('price') ?? 0;

        // الإجمالي
        $totalSales  = Point::sum('price') ?? 0;
        $totalCount  = Point::count();

        // حساب التكلفة والربح (كل الفترات)
        $totalCost   = 0;
        $totalProfit = 0;

        // مبيعات اليوم - الربح
        $todayProfit = 0;
        $todayPoints = Point::with(['input'])->whereDate('created_at', $today)->get();
        foreach ($todayPoints as $p) {
            $qty = (float) $p->qt;
            $sale = (float) $p->price;
            if ($p->input_id && $p->input) {
                $cost = (float) ($p->input->buying_price ?? 0) * $qty;
                $todayProfit += ($sale - $cost);
            } else {
                $todayProfit += $sale;
            }
        }

        // الشهر - الربح
        $monthProfit = 0;
        $monthPoints = Point::with(['input'])->where('created_at', '>=', $monthStart)->get();
        foreach ($monthPoints as $p) {
            $qty = (float) $p->qt;
            $sale = (float) $p->price;
            if ($p->input_id && $p->input) {
                $cost = (float) ($p->input->buying_price ?? 0) * $qty;
                $monthProfit += ($sale - $cost);
                $totalCost += $cost;
            } else {
                $monthProfit += $sale;
            }
        }

        // الإجمالي - الربح
        $allPoints = Point::with(['input'])->get();
        foreach ($allPoints as $p) {
            $qty = (float) $p->qt;
            $sale = (float) $p->price;
            if ($p->input_id && $p->input) {
                $cost = (float) ($p->input->buying_price ?? 0) * $qty;
                $totalProfit += ($sale - $cost);
            } else {
                $totalProfit += $sale;
            }
        }

        return [
            'today_sales'      => $todaySales,
            'today_count'      => $todayCount,
            'today_profit'     => $todayProfit,
            'month_sales'      => $monthSales,
            'month_count'      => $monthCount,
            'month_profit'     => $monthProfit,
            'year_sales'       => $yearSales,
            'total_sales'      => $totalSales,
            'total_count'      => $totalCount,
            'total_profit'     => $totalProfit,
            'total_cost'       => $totalCost,
            'total_products'   => Product::count(),
            'total_tanks'      => Tank::count(),
            'total_surplus'    => Surplu::where('status', 1)->count(),
        ];
    }

    // ================================================================
    //  الخزانات مع المتبقي
    // ================================================================
    protected function getTanksWithResidual()
    {
        $tanks = Tank::all();
        $result = [];

        foreach ($tanks as $tank) {
            $inputsQt = Input::where('tank_id', $tank->id)->sum('qt') ?? 0;

            $consumedQt = Point::whereNotNull('input_id')
                ->whereHas('input', function ($q) use ($tank) {
                    $q->where('tank_id', $tank->id);
                })->sum('qt') ?? 0;

            $surplusIn = Surplu::where('tank_to_id', $tank->id)->sum('qt') ?? 0;

            $surplusSold = Point::whereNotNull('surplus_id')
                ->whereHas('surplu', function ($q) use ($tank) {
                    $q->where('tank_to_id', $tank->id);
                })->sum('qt') ?? 0;

            $surplusOut = Surplu::where('tank_from_id', $tank->id)->sum('qt') ?? 0;

            $residual = $inputsQt - $consumedQt + $surplusIn - $surplusSold;
            if ($residual < 0) $residual = 0;

            $result[] = [
                'tank_id'      => $tank->id,
                'tank_name'    => $tank->name,
                'capacity'     => $tank->capacity,
                'inputs_qt'    => $inputsQt,
                'consumed'     => $consumedQt,
                'surplus_in'   => $surplusIn,
                'surplus_sold' => $surplusSold,
                'surplus_out'  => $surplusOut,
                'residual'     => $residual,
                'percent'      => $tank->capacity > 0
                    ? round(($residual / $tank->capacity) * 100, 1)
                    : 0,
            ];
        }

        return $result;
    }

    // ================================================================
    //  الفوائض المتاحة
    // ================================================================
    protected function getSurplusWithResidual()
    {
        $surplusList = Surplu::with(['tank_from', 'tank_to', 'product'])
            ->where('status', 1)
            ->get();

        $result = [];

        foreach ($surplusList as $surplus) {
            $sold     = Point::where('surplus_id', $surplus->id)->sum('qt') ?? 0;
            $residual = $surplus->qt - $sold;

            if ($residual <= 0) continue;

            $result[] = [
                'surplus_id'   => $surplus->id,
                'from_tank'    => $surplus->tank_from ? $surplus->tank_from->name : '—',
                'to_tank'      => $surplus->tank_to   ? $surplus->tank_to->name   : '—',
                'product_name' => $surplus->product   ? $surplus->product->name   : '—',
                'qt'           => $surplus->qt,
                'sold'         => $sold,
                'residual'     => $residual,
                'selling_price'=> $surplus->selling_price,
                'currency'     => $surplus->currency,
            ];
        }

        return $result;
    }

    // ================================================================
    //  آخر العمليات
    // ================================================================
    protected function getRecentPoints($limit = 10)
    {
        return Point::with(['product', 'input', 'surplu'])
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($p) {
                $isSurplus = !empty($p->surplus_id);

                $label = 'غير معروف';
                if ($isSurplus && $p->surplu) {
                    $label = 'فائض: ' . ($p->surplu->tank_from ? $p->surplu->tank_from->name : '—')
                        . ' → '
                        . ($p->surplu->tank_to ? $p->surplu->tank_to->name : '—');
                } elseif ($p->input) {
                    $label = $p->input->product ? $p->input->product->name : 'مدخل #' . $p->input_id;
                } elseif ($p->product) {
                    $label = $p->product->name;
                }

                return [
                    'id'         => $p->id,
                    'type'       => $isSurplus ? 'surplus' : 'input',
                    'type_label' => $isSurplus ? 'فائض' : 'مدخل',
                    'label'      => $label,
                    'qt'         => $p->qt,
                    'price'      => $p->price,
                    'currency'   => $p->currency,
                    'created_at' => $p->created_at,
                ];
            });
    }

    // ================================================================
    //  أفضل المنتجات
    // ================================================================
    protected function getTopProducts($limit = 5)
    {
        return Point::select('product_id', DB::raw('SUM(price) as total'), DB::raw('SUM(qt) as qty'), DB::raw('COUNT(*) as count'))
            ->with('product')
            ->whereNotNull('product_id')
            ->groupBy('product_id')
            ->orderBy('total', 'desc')
            ->limit($limit)
            ->get()
            ->map(function ($p) {
                return [
                    'name'         => $p->product ? $p->product->name : 'غير معروف',
                    'total'        => $p->total,
                    'qty'          => $p->qty,
                    'count'        => $p->count,
                ];
            });
    }

    // ================================================================
    //  مبيعات آخر 7 أيام
    // ================================================================
    protected function getLast7DaysSales()
    {
        $labels = [];
        $values = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $labels[] = $date->format('d/m');
            $values[] = (float) (Point::whereDate('created_at', $date)->sum('price') ?? 0);
        }

        return ['labels' => $labels, 'values' => $values];
    }

    // ================================================================
    //  أرباح آخر 7 أيام
    // ================================================================
    protected function getLast7DaysProfit()
    {
        $labels = [];
        $values = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $labels[] = $date->format('d/m');

            $points = Point::with('input')->whereDate('created_at', $date)->get();
            $profit = 0;
            foreach ($points as $p) {
                $qty  = (float) $p->qt;
                $sale = (float) $p->price;
                if ($p->input_id && $p->input) {
                    $cost = (float) ($p->input->buying_price ?? 0) * $qty;
                    $profit += ($sale - $cost);
                } else {
                    $profit += $sale;
                }
            }
            $values[] = $profit;
        }

        return ['labels' => $labels, 'values' => $values];
    }

    // ================================================================
    //  تحديث AJAX
    // ================================================================
    public function onRefreshDashboard()
    {
        return [
            'stats'   => $this->getMainStats(),
            'tanks'   => $this->getTanksWithResidual(),
            'surplus' => $this->getSurplusWithResidual(),
        ];
    }
}