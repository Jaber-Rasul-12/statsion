<?php namespace Statsion\Statsion\Models;

use Model;
// use Winter\Storm\Database\Builder;
// use BackendAuth;
/**
 * Model
 */
use Jacob\Logbook\Traits\LogChanges;
class Surplu extends Model
{
    use \Winter\Storm\Database\Traits\Validation;
    
           use LogChanges;
    public $logBookModelName = 'statsion.statsion::lang.plugin.surplus';
  public static function changeLogBookDisplayColumn($column)
  {
    return 'statsion.statsion::lang.model.surplus.' . $column;
  }


    /**
     * @var string The database table used by the model.
     */
    public $table = 'statsion_statsion_surplus';

    /**
     * @var array Validation rules
     */
     public $rules = [
        // ✅ الخزان المصدر: موجود + مختلف عن الهدف
        'tank_from_id' => 'required|integer|exists:statsion_statsion_tanks,id',

        // ✅ الخزان الهدف: موجود + مختلف عن المصدر
        'tank_to_id' => 'required|integer|exists:statsion_statsion_tanks,id',
        'selling_price' => 'required|integer|min:0|max:9223372036854775807',

        'product_id' => 'required|integer|exists:statsion_statsion_products,id',
        'status' => 'required|boolean',
        'currency' => 'required|string|max:10|in:USD,SYR',

        // ✅ الكمية: عدد صحيح موجب، سقف unsignedBigInteger
        'qt' => 'required|integer|min:1|max:18446744073709551615',
    ];

            public function getCurrencyListsAttribute()
  {
    return $this->attributes['currency'] ? trans('statsion.statsion::lang.model.surplu.' . $this->attributes['currency']) : 'لا يوجد بيانات';
  }

          public function getFullQualityNameAttribute()
  {
    return $this->tank_from->name . ' - ' . $this->tank_to->name . ' ( ' . $this->qt . ' )'   .' ( ' . $this->selling_price . ' )' . ' ( ' . trans('statsion.statsion::lang.model.surplu.' . $this->currency) . ' )';
  }




    public $belongsTo = [
        'tank_from' => [\Statsion\Statsion\Models\Tank::class, 'key' => 'tank_from_id'],
        'tank_to'   => [\Statsion\Statsion\Models\Tank::class, 'key' => 'tank_to_id'],
        'product'   => [\Statsion\Statsion\Models\Product::class, 'key' => 'product_id'],
    ];

       public $hasMany = [
        'points' => [Point::class, 'key' => 'surplus_id'],
    ];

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


}
