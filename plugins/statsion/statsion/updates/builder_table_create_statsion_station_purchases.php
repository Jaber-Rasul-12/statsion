<?php namespace Statsion\Statsion\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateStatsionStatsionPurchases extends Migration
{
    public function up()
    {
        Schema::create('statsion_statsion_purchases', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->date('purchase_date');
            $table->bigInteger('unit_price');
            $table->bigInteger('quantity');
            $table->bigInteger('total_price');
            $table->text('uuid');
            $table->string('resion', 255);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('statsion_statsion_purchases');
    }
}
