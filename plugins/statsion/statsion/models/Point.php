<?php namespace Statsion\Statsion\Models;

use Model;
use Jacob\Logbook\Traits\LogChanges;

class Point extends Model
{
    use \Winter\Storm\Database\Traits\Validation;
    use \Winter\Storm\Database\Traits\Purgeable;
    use LogChanges;

    protected $purgeable = [
        'avilable_qy',
        'avilable_selling_price',
        'checked_input_surplu',
    ];

    public $logBookModelName = 'statsion.statsion::lang.plugin.points';

    public static function changeLogBookDisplayColumn($column)
    {
        return 'statsion.statsion::lang.model.point.' . $column;
    }

    public $table = 'statsion_statsion_points';

    public $rules = [
        'input_id'   => 'nullable|integer|exists:statsion_statsion_inputs,id',
        'surplus_id' => 'nullable|integer|exists:statsion_statsion_surplus,id',
        'product_id' => 'required|integer|exists:statsion_statsion_products,id',
        'qt'         => 'required|integer|min:1|max:18446744073709551615',
        'price'      => 'required|integer|min:0|max:9223372036854775807',
        'currency'   => 'required|string|max:10|in:USD,SYR',
    ];

    public $belongsTo = [
        'input' => [
            'Statsion\Statsion\Models\Input',
            'key' => 'input_id'
        ],
        'product' => [
            'Statsion\Statsion\Models\Product',
            'key' => 'product_id'
        ],
        'surplu' => [
            'Statsion\Statsion\Models\Surplu',
            'key' => 'surplus_id'
        ],
    ];

    public function getCurrencyListsAttribute()
    {
        return $this->attributes['currency']
            ? trans('statsion.statsion::lang.model.point.' . $this->attributes['currency'])
            : 'لا يوجد بيانات';
    }

    public function getCurrencyOptions()
    {
        return [
            'USD' => trans('statsion.statsion::lang.model.point.USD'),
            'SYR' => trans('statsion.statsion::lang.model.point.SYR'),
        ];
    }

    public function getCheckedInputSurpluOptions()
    {
        return [
            'input'  => trans('statsion.statsion::lang.model.point.input'),
            'surplu' => trans('statsion.statsion::lang.model.point.surplu'),
        ];
    }

    /**
     * فلترة الحقول: يدعم البيع من مدخل أو من فائض
     */
    public function filterFields($fields, $context = null)
    {
        $mode = 'input';
        if (isset($fields->checked_input_surplu) && !empty($fields->checked_input_surplu->value)) {
            $mode = $fields->checked_input_surplu->value;
        }

        // ============================================================
        // وضع الفائض
        // ============================================================
        if ($mode === 'surplu') {

            if (isset($fields->input_id))   $fields->input_id->hidden   = true;
            if (isset($fields->product))    $fields->product->hidden    = true;
            if (isset($fields->surplus_id)) $fields->surplus_id->hidden = false;

            // خيارات الفائض = الفوائض المتاحة فقط (status = 1)
            $surplusOptions = [];
            foreach (Surplu::with(['tank_from', 'tank_to'])->where('status', 1)->get() as $s) {
                $available = self::getAvailableSurplusQuantity($s->id);
                if ($available <= 0) {
                    continue;
                }
                $from = $s->tank_from ? $s->tank_from->name : '—';
                $to   = $s->tank_to   ? $s->tank_to->name   : '—';
                $surplusOptions[$s->id] = "{$from} → {$to} (متبقي: {$available}) - {$s->selling_price}";
            }
            if (isset($fields->surplus_id)) {
                $fields->surplus_id->options = $surplusOptions;
            }

            // العملة: احتياطي USD/SYR
            if (isset($fields->currency)) {
                $fields->currency->options = [
                    'SYR' => trans('statsion.statsion::lang.model.point.SYR'),
                    'USD' => trans('statsion.statsion::lang.model.point.USD'),
                ];
            }

            // عند اختيار فائض محدد
            if (isset($fields->surplus_id) && !empty($fields->surplus_id->value)) {
                $surplus = Surplu::find($fields->surplus_id->value);

                if ($surplus) {
                    $available = self::getAvailableSurplusQuantity($surplus->id);

                    if (isset($fields->avilable_qy)) {
                        $fields->avilable_qy->value = $available;
                    }
                    if (isset($fields->avilable_selling_price)) {
                        $fields->avilable_selling_price->value = $surplus->selling_price;
                    }

                    // ✅ العملة من الفائض مباشرة
                    if (isset($fields->currency)) {
                        $fields->currency->options = [
                            $surplus->currency => trans('statsion.statsion::lang.model.surplu.' . $surplus->currency),
                        ];
                        $fields->currency->value = $surplus->currency;
                    }

                    // ✅ السعر = سعر الفائض × الكمية
                    if (isset($fields->price)) {
                        $qt = (isset($fields->qt) && !empty($fields->qt->value)) ? $fields->qt->value : 0;
                        $fields->price->value = $surplus->selling_price * $qt;
                    }
                } else {
                    if (isset($fields->avilable_qy)) {
                        $fields->avilable_qy->value = 0;
                    }
                    if (isset($fields->avilable_selling_price)) {
                        $fields->avilable_selling_price->value = 0;
                    }
                    if (isset($fields->price)) {
                        $fields->price->value = 0;
                    }
                }
            } else {
                if (isset($fields->avilable_qy)) {
                    $fields->avilable_qy->value = 0;
                }
                if (isset($fields->avilable_selling_price)) {
                    $fields->avilable_selling_price->value = 0;
                }
                if (isset($fields->price)) {
                    $fields->price->value = 0;
                }
            }

            return;
        }

        // ============================================================
        // وضع المدخل (الافتراضي)
        // ============================================================
        if (isset($fields->surplus_id)) $fields->surplus_id->hidden = true;
        if (isset($fields->input_id))   $fields->input_id->hidden   = false;
        if (isset($fields->product))    $fields->product->hidden    = false;

        if (isset($fields->product) && !empty($fields->product->value)) {

            if (isset($fields->input_id)) {
                $fields->input_id->options = Input::where('product_id', $fields->product->value)
                    ->get()
                    ->lists('FullQualityName', 'id');
            }

            if (isset($fields->input_id) && !empty($fields->input_id->value)) {
                $input = Input::find($fields->input_id->value);

                if ($input) {
                    $activePrice = $input->prices()->where('status', 1)->first();

                    if (isset($fields->avilable_qy)) {
                        $fields->avilable_qy->value = $input->residual_lists;
                    }
                    if (isset($fields->avilable_selling_price)) {
                        $fields->avilable_selling_price->value = $activePrice
                            ? $activePrice->selling_price
                            : 0;
                    }

                    if (isset($fields->currency)) {
                        $fields->currency->options = [
                            $input->currency => trans('statsion.statsion::lang.model.input.' . $input->currency),
                        ];
                        $fields->currency->value = $input->currency;
                    }

                    if (isset($fields->price)) {
                        $qt = (isset($fields->qt) && !empty($fields->qt->value)) ? $fields->qt->value : 0;
                        $fields->price->value = ($activePrice ? $activePrice->selling_price : 0) * $qt;
                    }
                } else {
                    if (isset($fields->avilable_qy)) {
                        $fields->avilable_qy->value = 0;
                    }
                    if (isset($fields->avilable_selling_price)) {
                        $fields->avilable_selling_price->value = 0;
                    }
                    if (isset($fields->currency)) {
                        $fields->currency->options = [
                            'SYR' => trans('statsion.statsion::lang.model.point.SYR'),
                            'USD' => trans('statsion.statsion::lang.model.point.USD'),
                        ];
                    }
                }
            } else {
                if (isset($fields->avilable_qy)) {
                    $fields->avilable_qy->value = 0;
                }
                if (isset($fields->avilable_selling_price)) {
                    $fields->avilable_selling_price->value = 0;
                }
                if (isset($fields->currency)) {
                    $fields->currency->options = [
                        'SYR' => trans('statsion.statsion::lang.model.point.SYR'),
                        'USD' => trans('statsion.statsion::lang.model.point.USD'),
                    ];
                }
            }
        } else {
            if (isset($fields->input_id)) {
                $fields->input_id->options = [];
            }
            if (isset($fields->currency)) {
                $fields->currency->options = [
                    'SYR' => trans('statsion.statsion::lang.model.point.SYR'),
                    'USD' => trans('statsion.statsion::lang.model.point.USD'),
                ];
            }
        }
    }

    /**
     * التحقق قبل الحفظ: يدعم input أو surplus
     */
    public function beforeValidate()
    {
        if (!$this->input_id && !$this->surplus_id) {
            throw new \ValidationException([
                'input_id' => 'يجب اختيار مدخل أو فائض'
            ]);
        }

        if ($this->qt <= 0) {
            throw new \ValidationException([
                'qt' => 'الكمية يجب أن تكون أكبر من صفر'
            ]);
        }

        // ============================================================
        // مسار الفائض
        // ============================================================
        if ($this->surplus_id) {
            $surplus = Surplu::find($this->surplus_id);
            if (!$surplus) {
                throw new \ValidationException([
                    'surplus_id' => 'الفائض المحدد غير موجود'
                ]);
            }

            // ✅ نسخ الحقول من الفائض تلقائياً
            $this->product_id = $surplus->product_id;
            $this->currency   = $surplus->currency;
            $this->price      = $surplus->selling_price * $this->qt;

            $usedQt = self::where('surplus_id', $this->surplus_id);
            if ($this->exists && $this->id) {
                $usedQt->where('id', '!=', $this->id);
            }
            $usedQt = $usedQt->sum('qt') ?? 0;

            $availableQt = $surplus->qt - $usedQt;

            if ($this->qt > $availableQt) {
                throw new \ValidationException([
                    'qt' => "الكمية المطلوبة ({$this->qt}) تتجاوز الكمية المتاحة من الفائض ({$availableQt})"
                ]);
            }

            $this->input_id = null;
            return;
        }

        // ============================================================
        // مسار المدخل
        // ============================================================
        $input = Input::find($this->input_id);
        if (!$input) {
            throw new \ValidationException([
                'input_id' => 'المدخل المحدد غير موجود'
            ]);
        }

        $usedQt = self::where('input_id', $this->input_id);
        if ($this->exists && $this->id) {
            $usedQt->where('id', '!=', $this->id);
        }
        $usedQt = $usedQt->sum('qt') ?? 0;

        $availableQt = $input->qt - $usedQt;

        if ($this->qt > $availableQt) {
            throw new \ValidationException([
                'qt' => "الكمية المطلوبة ({$this->qt}) تتجاوز الكمية المتاحة ({$availableQt})"
            ]);
        }

        $this->surplus_id = null;
    }

    public static function getAvailableQuantity($inputId, $excludePointId = null)
    {
        $input = Input::find($inputId);
        if (!$input) return 0;

        $usedQt = self::where('input_id', $inputId);
        if ($excludePointId) {
            $usedQt->where('id', '!=', $excludePointId);
        }
        $usedQt = $usedQt->sum('qt') ?? 0;

        return $input->qt - $usedQt;
    }

    public static function getAvailableSurplusQuantity($surplusId, $excludePointId = null)
    {
        $surplus = Surplu::find($surplusId);
        if (!$surplus) return 0;

        $usedQt = self::where('surplus_id', $surplusId);
        if ($excludePointId) {
            $usedQt->where('id', '!=', $excludePointId);
        }
        $usedQt = $usedQt->sum('qt') ?? 0;

        return $surplus->qt - $usedQt;
    }

    public static function validateQuantity($inputId, $qt, $excludePointId = null)
    {
        $available = self::getAvailableQuantity($inputId, $excludePointId);

        if ($qt > $available) {
            return [
                'valid' => false,
                'message' => "الكمية المطلوبة ({$qt}) تتجاوز الكمية المتاحة ({$available})",
                'available' => $available
            ];
        }

        return [
            'valid' => true,
            'message' => 'الكمية متوفرة',
            'available' => $available
        ];
    }
}