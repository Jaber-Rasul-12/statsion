<?php namespace Statsion\Statsion\Models;

use Model;
// use Winter\Storm\Database\Builder;
// use BackendAuth;
/**
 * Model
 */
use Jacob\Logbook\Traits\LogChanges;
class Tank extends Model
{
    use \Winter\Storm\Database\Traits\Validation;
    
        use LogChanges;
    public $logBookModelName = 'statsion.statsion::lang.plugin.tanks';
  public static function changeLogBookDisplayColumn($column)
  {
    return 'statsion.statsion::lang.model.tank.' . $column;
  }



    /**
     * @var string The database table used by the model.
     */
    public $table = 'statsion_statsion_tanks';

  public $rules = [
        // ✅ الاسم: مطلوب، نص، فريد، بحد أقصى 191 حرفاً
        'name' => 'required|string|min:2|max:191|unique:statsion_statsion_tanks,name',

        // ✅ السعة: عدد صحيح موجب، سقف unsignedBigInteger
        'capacity' => 'required|integer|min:1|max:18446744073709551615',
    ];



    public $hasMany = [
        'surplusFrom' => [\Statsion\Statsion\Models\Surplus::class, 'key' => 'tank_from_id'],
        'surplusTo'   => [\Statsion\Statsion\Models\Surplus::class, 'key' => 'tank_to_id'],
    ];
}
