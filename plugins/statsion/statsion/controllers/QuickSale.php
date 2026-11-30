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
use Response;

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

    /**
     * عرض صفحة البيع السريع
     */
    public function index()
    {
        $this->pageTitle = 'نظام البيع السريع - الكازية';

        $this->vars['products'] = $this->buildAvailableProducts();
        $this->vars['tanks']    = $this->getTanksWithResidual();
        $this->vars['surplus']  = $this->getSurplusWithResidual();

        $this->vars['points'] = Point::with(['product', 'input'])
            ->orderBy('created_at', 'desc')
            ->limit(6)
            ->get();

        $this->vars['stats'] = $this->getDashboardStats();
    }

    /**
     * بناء قائمة المنتجات المتاحة (مدخلات فيها كمية متبقية > 0)
     */
    protected function buildAvailableProducts()
    {
        $products = Product::with('inputs')->get();
        $availableProducts = [];

        foreach ($products as $product) {
            foreach ($product->inputs as $input) {
                $usedQt      = $input->points()->sum('qt') ?? 0;
                $availableQt = $input->qt - $usedQt;

                // ✅ لا نعرض المدخل إذا كانت الكمية صفر أو سالبة
                if ($availableQt <= 0) {
                    continue;
                }

                $price = $input->prices()->where('status', 1)->first();

                // ✅ لا نعرض المدخل إذا لم يكن له سعر نشط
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

    /**
     * إحصائيات لوحة التحكم
     */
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

    /**
     * جلب كل الخزانات مع الكمية المتبقية فيها (بعد خصم المستهلك وإضافة الفوائض)
     */
    protected function getTanksWithResidual()
    {
        $tanks = Tank::all();
        $result = [];

        foreach ($tanks as $tank) {
            // مجموع كميات المدخلات في هذا الخزان
            $inputsQt = Input::where('tank_id', $tank->id)->sum('qt') ?? 0;

            // مجموع الكميات المستهلكة (النقاط) من مدخلات هذا الخزان
            $consumedQt = Point::whereHas('input', function ($q) use ($tank) {
                $q->where('tank_id', $tank->id);
            })->sum('qt') ?? 0;

            // الفوائض الواردة إلى هذا الخزان
            $surplusIn = Surplu::where('tank_to_id', $tank->id)->sum('qt') ?? 0;

            // الفوائض الصادرة من هذا الخزان
            $surplusOut = Surplu::where('tank_from_id', $tank->id)->sum('qt') ?? 0;

            $residual = $inputsQt - $consumedQt + $surplusIn - $surplusOut;

            $result[] = [
                'tank_id'    => $tank->id,
                'tank_name'  => $tank->name,
                'capacity'   => $tank->capacity,
                'inputs_qt'  => $inputsQt,
                'consumed'   => $consumedQt,
                'surplus_in' => $surplusIn,
                'surplus_out'=> $surplusOut,
                'residual'   => $residual,
                'percent'    => $tank->capacity > 0
                    ? round(($residual / $tank->capacity) * 100, 1)
                    : 0,
            ];
        }

        return $result;
    }

    /**
     * جلب الفوائض المتاحة (التي لم تُستهلك بعد)
     * نفترض أن الفائض "متاح" إذا كان مجموع كمياته لم يُستهلك عبر النقاط المرتبطة به
     */
    protected function getSurplusWithResidual()
    {
        $surplusList = Surplu::with(['tank_from', 'tank_to'])->get();
        $result = [];

        foreach ($surplusList as $surplus) {
            // الكمية المتبقية من الفائض = الكمية الإجمالية - أي استهلاك مرتبط
            // ملاحظة: إذا أردت ربط الفائض بالنقاط، أضف عمود surplus_id في جدول points
            $residual = $surplus->qt;

            if ($residual <= 0) {
                continue;
            }

            $result[] = [
                'surplus_id'    => $surplus->id,
                'from_tank'     => $surplus->tank_from ? $surplus->tank_from->name : '—',
                'to_tank'       => $surplus->tank_to   ? $surplus->tank_to->name   : '—',
                'qt'            => $surplus->qt,
                'residual'      => $residual,
                'created_at'    => $surplus->created_at ? $surplus->created_at->format('Y-m-d H:i') : '',
            ];
        }

        return $result;
    }

    /**
     * جلب تفاصيل المدخل المحدد
     */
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

        $availableQt = Point::getAvailableQuantity($inputId);
        $currency    = trans('statsion.statsion::lang.model.input.' . $input->currency);

        return [
            'success' => true,
            'data' => [
                'input_id'       => $input->id,
                'product_name'   => $input->product->name,
                'selling_price'  => $price->selling_price,
                'available_qt'   => $availableQt,
                'currency'       => $input->currency,
                'currency_label' => $currency,
            ]
        ];
    }

    /**
     * تنفيذ عملية البيع (AJAX)
     */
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
                return [
                    'success' => false,
                    'message' => "الكمية المتاحة: {$availableQt}"
                ];
            }

            $totalPrice = $data['qt'] * $price->selling_price;

            $point = new Point();
            $point->input_id   = $data['input_id'];
            $point->product_id = $input->product_id;
            $point->qt         = $data['qt'];
            $point->price      = $totalPrice;
            $point->currency   = $input->currency;
            $point->save();

            DB::commit();

            $newAvailable = $availableQt - $data['qt'];

            return [
                'success' => true,
                'message' => 'تمت عملية البيع بنجاح',
                'data' => [
                    'point_id'       => $point->id,
                    'product_name'   => $input->product->name,
                    'qt'             => $data['qt'],
                    'price'          => number_format($totalPrice, 2),
                    'currency'       => $input->currency,
                    'currency_label' => trans('statsion.statsion::lang.model.input.' . $input->currency),
                    'remaining_qt'   => $newAvailable,
                    'selling_price'  => $price->selling_price,
                    'created_at'     => $point->created_at->format('Y-m-d H:i:s'),
                ]
            ];

        } catch (\Exception $e) {
            DB::rollback();
            return [
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ];
        }
    }

    /**
     * جلب آخر العمليات (AJAX)
     */
    public function onGetRecentSales()
    {
        $limit = post('limit', 6);

        $this->vars['points'] = Point::with(['product', 'input'])
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();

        return [
            'html' => $this->makePartial('quick_sale/history_list', [
                'points' => $this->vars['points']
            ])
        ];
    }

    /**
     * تحديث الكميات المتاحة بعد البيع (لتحديث الواجهة)
     */
    public function onRefreshProducts()
    {
        return [
            'products' => $this->buildAvailableProducts(),
            'tanks'    => $this->getTanksWithResidual(),
            'surplus'  => $this->getSurplusWithResidual(),
        ];
    }
}