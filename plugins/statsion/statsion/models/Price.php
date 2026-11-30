<?php namespace Statsion\Statsion\Models;

use Model;
// use Winter\Storm\Database\Builder;
// use BackendAuth;
/**
 * Model
 */
use Jacob\Logbook\Traits\LogChanges;
class Price extends Model
{
    use \Winter\Storm\Database\Traits\Validation;
           use LogChanges;
    public $logBookModelName = 'statsion.statsion::lang.plugin.prices';
  public static function changeLogBookDisplayColumn($column)
  {
    return 'statsion.statsion::lang.model.price.' . $column;
  }



   public  $fillable = ['input_id', 'selling_price', 'status'];

    /**
     * @var string The database table used by the model.
     */
    public $table = 'statsion_statsion_prices';

    /**
     * @var array Validation rules
     */
    public $rules = [
        // ✅ المفتاح الأجنبي: موجود فعلاً في جدول inputs
        'input_id' => 'required|integer|exists:statsion_statsion_inputs,id',

        // ✅ السعر: عدد صحيح، بدون كسور، سقف bigInteger
        'selling_price' => 'required|integer|min:0|max:9223372036854775807',

        // ✅ الحالة: boolean (0 أو 1)
        'status' => 'required|boolean',
    ];
  

        public $belongsTo = [
        'input' => [\Statsion\Statsion\Models\Input::class, 'key' => 'input_id'],
    ];


      public function beforeCreate()
    {
        if ($this->status) {
            $this->checkUniqueNameYear();
        }
    }

    public function beforeUpdate()
    {
        $originalValues = $this->getOriginal();
        if (($originalValues['status'] == false) && ($this->status == true)) {
            $this->checkUniqueNameYear();
        }
    }

    protected function checkUniqueNameYear()
    {
        $exists = self::where('input_id', $this->input_id)
            ->where('status', true)
            ->exists();

        if ($exists) {
            throw new \ValidationException(['status' => trans('statsion.statsion::lang.plugin.error_status_save')]);
        }
    }
}
