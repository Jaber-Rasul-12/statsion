<?php namespace Statsion\Statsion\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateStatsionStatsionInputs extends Migration
{
    public function up()
    {
        Schema::create('statsion_statsion_inputs', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->integer('tank_id')->unsigned();
            $table->integer('product_id')->unsigned();
            $table->bigInteger('buying_price')->default(0);
            $table->bigInteger('qt')->default(0);
            $table->boolean('status');
            $table->string('currency');
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->foreign('product_id')
                ->references('id')
                ->on('statsion_statsion_products')
                ->onDelete('cascade')
                ->onUpdate('cascade');
            $table->foreign('tank_id')
                ->references('id')
                ->on('statsion_statsion_tanks')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('statsion_statsion_inputs');
    }
}
