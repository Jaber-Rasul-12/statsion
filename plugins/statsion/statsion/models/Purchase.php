<?php namespace Statsion\Statsion\Models;

use Model;
// use Winter\Storm\Database\Builder;
// use BackendAuth;
/**
 * Model
 */
use Jacob\Logbook\Traits\LogChanges;
use Ramsey\Uuid\Guid\Guid;
class Purchase extends Model
{
    use \Winter\Storm\Database\Traits\Validation;
        use LogChanges;
  public $logBookModelName = 'statsion.statsion::lang.plugin.purchases';
  public static function changeLogBookDisplayColumn($column)
  {
    return 'statsion.statsion::lang.model.purchase.' . $column;
  }
   
    /**
     * @var string The database table used by the model.
     */
    public $table = 'statsion_statsion_purchases';

     public $rules = [
        'purchase_date' => 'required|date',
        'quantity'      => 'required|integer|min:0|max:9223372036854775807',
        'unit_price'    => 'required|integer|min:0|max:9223372036854775807',
        'resion'    => 'required|string|min:0|max:999999999',
        'total_price'   => 'nullable|integer|min:0',
        'uuid'          => 'nullable|string|max:36|unique:statsion_statsion_purchases,uuid',
    ];



    
    public $attachMany = [
        'photos' => 'System\Models\File'
    ];


     /**
   * Filter and set options for form fields based on certain conditions.
   *
   * @param object $fields   The form fields.
   * @param mixed  $context  Additional context information if needed.
   *
   */
public function filterFields($fields, $context = null)
{
    if (
        (isset($fields->quantity) && !empty($fields->quantity->value)) &&
        (isset($fields->unit_price) && !empty($fields->unit_price->value))
    ) {
        $fields->total_price->value = $fields->quantity->value * $fields->unit_price->value;
    } else {
        $fields->total_price->value = 0;
    }
}



    public function beforeValidate()
  {
    if (empty($this->uuid)) {
      $this->uuid = Guid::uuid4()->toString();
    }
  }

  



}
