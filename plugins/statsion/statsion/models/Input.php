<?php namespace Statsion\Statsion\Models;

use Model;
// use Winter\Storm\Database\Builder;
// use BackendAuth;
/**
 * Model
 */
use \Winter\Storm\Database\Traits\Purgeable;
use Jacob\Logbook\Traits\LogChanges;


class Input extends Model
{
    use \Winter\Storm\Database\Traits\Validation;
    use Purgeable;
  protected $purgeable = ['selling_price'];
        use LogChanges;
    public $logBookModelName = 'statsion.statsion::lang.plugin.inputs';
  public static function changeLogBookDisplayColumn($column)
  {
    return 'statsion.statsion::lang.model.input.' . $column;
  }



    /**
     * @var string The database table used by the model.
     */
    public $table = 'statsion_statsion_inputs';

public $rules = [
    
    'product_id' => 'required|integer|exists:statsion_statsion_products,id',

    'tank_id' => 'required|integer|exists:statsion_statsion_tanks,id',
     'status' => 'required|boolean',

    // ✅ أعداد صحيحة، بدون كسور، سقف عالٍ (bigInteger)
    'buying_price' => 'required|integer|min:0|max:9223372036854775807',

    // ✅ الكمية: عدد صحيح موجب (1 على الأقل، أو 0 إذا تسمح بالمخزون الصفري)
    'qt' => 'required|integer|min:1|max:18446744073709551615',

    'currency' => 'required|string|max:10|in:USD,SYR',

    'supplier_id' => 'nullable|integer|exists:statsion_statsion_suppliers,id',
];


        /**
     * @var array Relations
     */
    public $belongsTo = [
        'product' => [
            'Statsion\Statsion\Models\Product',
            'key' => 'product_id'
        ],
        'tank' => [
            'Statsion\Statsion\Models\Tank',
            'key' => 'tank_id'
        ],
    ];

    public $hasMany = [
        'points' => [Point::class, 'key' => 'input_id'],
        'prices' => [Price::class, 'key' => 'input_id'],

    ];

         public function getCurrencyListsAttribute()
  {
    return $this->attributes['currency'] ? trans('statsion.statsion::lang.model.input.' . $this->attributes['currency']) : 'لا يوجد بيانات';
  }

        public function getFullQualityNameAttribute()
  {
    return $this->product->name . ' ( ' . $this->prices()->where('status', 1)->first()->selling_price . ' )' . ' ( ' . trans('statsion.statsion::lang.model.input.' . $this->currency) . ' )';
  }




    /**
     * Get residual quantity (remaining quantity)
     */
    public function getResidualListsAttribute()
    {
        // التحقق من وجود ID
        if (!isset($this->attributes['id'])) {
            return 0;
        }
        
        // جلب الكمية المستخدمة من النقاط
        $usedQt = $this->points()->sum('qt') ?? 0;
        
        // حساب المتبقي
        $totalQt = $this->attributes['qt'] ?? 0;
        
        return $totalQt - $usedQt;
    }
  


                      /**
     * Perform actions before deleting 
     *
     * @throws \ValidationException
     */
    public function beforeDelete()
    {
        foreach ($this->hasMany as $relation => $details) {
            if ($this->{$relation}->count() > 0) {
                throw new \ValidationException(['name' => trans('statsion.statsion::lang.plugin.message_delete')]);
            }
        }
    }

        public function beforeCreate()
    {
        if(empty($this->getOriginalPurgeValue('selling_price'))){
            throw new \ValidationException(['selling_price' => trans('statsion.statsion::lang.plugin.selling_price_require')]);;
        }
    }



        public function afterCreate()
    {
        $this->prices()->create([
            'selling_price' => $this->getOriginalPurgeValue('selling_price'),
            'status' => 1
        ]);
    }





}
