<?php namespace Statsion\Statsion\Controllers;

use Backend\Classes\Controller;
use BackendMenu;
use Statsion\Statsion\Models\Product;
use Statsion\Statsion\Models\Input;
use Statsion\Statsion\Models\Point;
use Statsion\Statsion\Models\Tank;
use Statsion\Statsion\Models\Surplu;
use Illuminate\Support\Facades\Validator;
use DB;

class QuickSale extends Controller
{
    public $implement = [];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Statsion.Statsion', 'menu', 'quick_sale');

        $this->addCss('/plugins/statsion/statsion/assets/css/quick-sale.css');
        $this->addJs('/plugins/statsion/statsion/assets/js/quick-sale.js');
    }

    // ================================================================
    //  صفحة البيع السريع
    // ================================================================
    public function index()
    {
        $this->pageTitle = 'نظام البيع السريع - الكازية';

        $this->vars['products'] = $this->buildAvailableProducts();
        $this->vars['tanks']    = $this->getTanksWithResidual();
        $this->vars['surplus']  = $this->getSurplusWithResidual();

        $this->vars['points'] = Point::with(['product', 'input', 'surplu'])
            ->orderBy('created_at', 'desc')
            ->limit(6)
            ->get();

        $this->vars['stats'] = $this->getDashboardStats();
    }

    // ================================================================
    //  المنتجات المتاحة (مدخلات فيها كمية وسعر نشط)
    // ================================================================
    protected function buildAvailableProducts()
    {
        $products = Product::with('inputs')->get();
        $availableProducts = [];

        foreach ($products as $product) {
            foreach ($product->inputs as $input) {
                // تجاهل المدخلات غير المفعّلة
                if (!$input->status) {
                    continue;
                }

                $usedQt      = Point::where('input_id', $input->id)->sum('qt') ?? 0;
                $availableQt = $input->qt - $usedQt;

                if ($availableQt <= 0) {
                    continue;
                }

                $price = $input->prices()->where('status', 1)->first();
                if (!$price) {
                    continue;
                }

                $availableProducts[] = [
                    'product_id'     => $product->id,
                    'product_name'   => $product->name,
                    'input_id'       => $input->id,
                    'selling_price'  => $price->selling_price,
                    'available_qt'   => $availableQt,
                    'currency'       => $input->currency,
                    'currency_label' => trans('statsion.statsion::lang.model.input.' . $input->currency),
                    'buying_price'   => $input->buying_price,
                    'tank_id'        => $input->tank_id,
                ];
            }
        }

        return $availableProducts;
    }

    // ================================================================
    //  إحصائيات لوحة التحكم
    // ================================================================
    protected function getDashboardStats()
    {
        $today = date('Y-m-d');

        return [
            'today_sales'        => Point::whereDate('created_at', $today)->sum('price') ?? 0,
            'today_transactions' => Point::whereDate('created_at', $today)->count(),
            'total_products'     => Product::count(),
            'total_points'       => Point::count(),
        ];
    }

    // ================================================================
    //  متبقي كل خزان
    //  = مدخلات الخزان + فوائض واردة − فوائض صادرة − مستهلك من مدخلات الخزان
    //  (البيع من فائض لا يُحسب هنا لأنه أصلاً لم يُدخل كمدخل)
    // ================================================================
    protected function getTanksWithResidual()
{
    $tanks = Tank::all();
    $result = [];

    foreach ($tanks as $tank) {
        // 1) مجموع كميات المدخلات في هذا الخزان
        $inputsQt = Input::where('tank_id', $tank->id)->sum('qt') ?? 0;

        // 2) المستهلك من مدخلات هذا الخزان (نقاط مرتبطة بـ input_id)
        $consumedQt = Point::whereNotNull('input_id')
            ->whereHas('input', function ($q) use ($tank) {
                $q->where('tank_id', $tank->id);
            })->sum('qt') ?? 0;

        // 3) الفوائض الواردة إلى هذا الخزان (تزيد)
        $surplusIn = Surplu::where('tank_to_id', $tank->id)->sum('qt') ?? 0;

        // 4) ✅ المبيع من الفوائض الواردة إلى هذا الخزان (ينقص)
        //    أي: نقاط مرتبطة بفائض، حيث الفائض وارد إلى هذا الخزان
        $surplusSold = Point::whereNotNull('surplus_id')
            ->whereHas('surplu', function ($q) use ($tank) {
                $q->where('tank_to_id', $tank->id);
            })->sum('qt') ?? 0;

        // 5) الفوائض الصادرة من هذا الخزان (للعرض فقط — لا تؤثر على المتبقي)
        $surplusOut = Surplu::where('tank_from_id', $tank->id)->sum('qt') ?? 0;

        // ✅ المعادلة الجديدة:
        //    متبقي = مدخلات − مستهلك + فوائض واردة − مبيع من الفوائض الواردة
        $residual = $inputsQt - $consumedQt + $surplusIn - $surplusSold;

        if ($residual < 0) {
            $residual = 0;
        }

        $result[] = [
            'tank_id'      => $tank->id,
            'tank_name'    => $tank->name,
            'capacity'     => $tank->capacity,
            'inputs_qt'    => $inputsQt,
            'consumed'     => $consumedQt,
            'surplus_in'   => $surplusIn,
            'surplus_sold' => $surplusSold,   // ✅ جديد للعرض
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
    //  الفوائض المتاحة (status = 1 وبها كمية متبقية)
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

            if ($residual <= 0) {
                continue;
            }

            $result[] = [
                'surplus_id'     => $surplus->id,
                'from_tank'      => $surplus->tank_from ? $surplus->tank_from->name : '—',
                'to_tank'        => $surplus->tank_to   ? $surplus->tank_to->name   : '—',
                'product_name'   => $surplus->product   ? $surplus->product->name   : '—',
                'selling_price'  => $surplus->selling_price,
                'currency'       => $surplus->currency,
                'currency_label' => trans('statsion.statsion::lang.model.surplu.' . $surplus->currency),
                'qt'             => $surplus->qt,
                'sold'           => $sold,
                'residual'       => $residual,
                'created_at'     => $surplus->created_at ? $surplus->created_at->format('Y-m-d H:i') : '',
            ];
        }

        return $result;
    }

    // ================================================================
    //  تفاصيل مدخل (AJAX)
    // ================================================================
    public function onGetInputDetails()
    {
        $inputId = post('input_id');
        if (!$inputId) {
            return ['success' => false, 'message' => 'الرجاء اختيار منتج'];
        }

        $input = Input::with('product')->find($inputId);
        if (!$input) {
            return ['success' => false, 'message' => 'المدخل غير موجود'];
        }

        $price = $input->prices()->where('status', 1)->first();
        if (!$price) {
            return ['success' => false, 'message' => 'لا يوجد سعر نشط لهذا المدخل'];
        }

        return [
            'success' => true,
            'data' => [
                'input_id'       => $input->id,
                'product_name'   => $input->product ? $input->product->name : '—',
                'selling_price'  => $price->selling_price,
                'available_qt'   => Point::getAvailableQuantity($inputId),
                'currency'       => $input->currency,
                'currency_label' => trans('statsion.statsion::lang.model.input.' . $input->currency),
            ]
        ];
    }

    // ================================================================
    //  تفاصيل فائض (AJAX)
    // ================================================================
    public function onGetSurplusDetails()
    {
        $surplusId = post('surplus_id');
        if (!$surplusId) {
            return ['success' => false, 'message' => 'الرجاء اختيار فائض'];
        }

        $surplus = Surplu::with(['tank_from', 'tank_to', 'product'])->find($surplusId);
        if (!$surplus) {
            return ['success' => false, 'message' => 'الفائض غير موجود'];
        }

        $available = Point::getAvailableSurplusQuantity($surplusId);
        if ($available <= 0) {
            return ['success' => false, 'message' => 'لا توجد كمية متبقية من هذا الفائض'];
        }

        return [
            'success' => true,
            'data' => [
                'surplus_id'     => $surplus->id,
                'label'          => ($surplus->tank_from ? $surplus->tank_from->name : '—')
                                  . ' → '
                                  . ($surplus->tank_to ? $surplus->tank_to->name : '—'),
                'product_name'   => $surplus->product ? $surplus->product->name : '—',
                'selling_price'  => $surplus->selling_price,
                'available_qt'   => $available,
                'currency'       => $surplus->currency,
                'currency_label' => trans('statsion.statsion::lang.model.surplu.' . $surplus->currency),
            ]
        ];
    }

    // ================================================================
    //  بيع من مدخل
    // ================================================================
    public function onProcessSale()
    {
        DB::beginTransaction();

        try {
            $data = post();

            $validator = Validator::make($data, [
                'input_id' => 'required|integer|exists:statsion_statsion_inputs,id',
                'qt'       => 'required|numeric|min:0.01',
            ]);

            if ($validator->fails()) {
                DB::rollback();
                return ['success' => false, 'message' => $validator->errors()->first()];
            }

            $input = Input::find($data['input_id']);
            if (!$input) {
                DB::rollback();
                return ['success' => false, 'message' => 'المدخل غير موجود'];
            }

            $price = $input->prices()->where('status', 1)->first();
            if (!$price) {
                DB::rollback();
                return ['success' => false, 'message' => 'لا يوجد سعر نشط لهذا المدخل'];
            }

            $availableQt = Point::getAvailableQuantity($data['input_id']);
            if ($data['qt'] > $availableQt) {
                DB::rollback();
                return ['success' => false, 'message' => "الكمية المتاحة: {$availableQt}"];
            }

            $totalPrice = $data['qt'] * $price->selling_price;

            $point = new Point();
            $point->input_id   = $data['input_id'];
            $point->surplus_id = null;
            $point->product_id = $input->product_id;
            $point->qt         = $data['qt'];
            $point->price      = $totalPrice;
            $point->currency   = $input->currency;
            $point->save();

            DB::commit();

            return [
                'success' => true,
                'message' => 'تمت عملية البيع بنجاح',
                'data' => [
                    'point_id'       => $point->id,
                    'product_name'   => $input->product ? $input->product->name : '—',
                    'qt'             => $data['qt'],
                    'price'          => number_format($totalPrice, 2),
                    'currency'       => $input->currency,
                    'currency_label' => trans('statsion.statsion::lang.model.input.' . $input->currency),
                    'remaining_qt'   => $availableQt - $data['qt'],
                    'selling_price'  => $price->selling_price,
                    'created_at'     => $point->created_at->format('Y-m-d H:i:s'),
                ]
            ];

        } catch (\Exception $e) {
            DB::rollback();
            return ['success' => false, 'message' => 'حدث خطأ: ' . $e->getMessage()];
        }
    }

    // ================================================================
    //  بيع من فائض (السعر والعملة والمنتج من Surplu)
    // ================================================================
    public function onProcessSurplusSale()
    {
        DB::beginTransaction();

        try {
            $data = post();

            $validator = Validator::make($data, [
                'surplus_id' => 'required|integer|exists:statsion_statsion_surplus,id',
                'qt'         => 'required|numeric|min:0.01',
            ]);

            if ($validator->fails()) {
                DB::rollback();
                return ['success' => false, 'message' => $validator->errors()->first()];
            }

            $surplus = Surplu::find($data['surplus_id']);
            if (!$surplus) {
                DB::rollback();
                return ['success' => false, 'message' => 'الفائض غير موجود'];
            }

            $available = Point::getAvailableSurplusQuantity($data['surplus_id']);
            if ($data['qt'] > $available) {
                DB::rollback();
                return ['success' => false, 'message' => "الكمية المتاحة من الفائض: {$available}"];
            }

            $totalPrice = $data['qt'] * $surplus->selling_price;

            $point = new Point();
            $point->surplus_id = $surplus->id;
            $point->input_id   = null;
            $point->product_id = $surplus->product_id;
            $point->qt         = $data['qt'];
            $point->price      = $totalPrice;
            $point->currency   = $surplus->currency;
            $point->save();

            DB::commit();

            return [
                'success' => true,
                'message' => 'تمت عملية البيع من الفائض بنجاح',
                'data' => [
                    'point_id'       => $point->id,
                    'label'          => ($surplus->tank_from ? $surplus->tank_from->name : '—')
                                      . ' → '
                                      . ($surplus->tank_to ? $surplus->tank_to->name : '—'),
                    'product_name'   => $surplus->product ? $surplus->product->name : '—',
                    'qt'             => $data['qt'],
                    'price'          => number_format($totalPrice, 2),
                    'currency'       => $surplus->currency,
                    'currency_label' => trans('statsion.statsion::lang.model.surplu.' . $surplus->currency),
                    'remaining_qt'   => $available - $data['qt'],
                    'selling_price'  => $surplus->selling_price,
                    'created_at'     => $point->created_at->format('Y-m-d H:i:s'),
                ]
            ];

        } catch (\Exception $e) {
            DB::rollback();
            return ['success' => false, 'message' => 'حدث خطأ: ' . $e->getMessage()];
        }
    }

    // ================================================================
    //  آخر العمليات (AJAX)
    // ================================================================
    public function onGetRecentSales()
    {
        $limit = post('limit', 6);

        $points = Point::with(['product', 'input', 'surplu'])
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();

        return [
            'html' => $this->makePartial('quick_sale/history_list', ['points' => $points])
        ];
    }

    // ================================================================
    //  تحديث الكميات والفوائض (AJAX)
    // ================================================================
    public function onRefreshProducts()
    {
        return [
            'products' => $this->buildAvailableProducts(),
            'tanks'    => $this->getTanksWithResidual(),
            'surplus'  => $this->getSurplusWithResidual(),
        ];
    }
}