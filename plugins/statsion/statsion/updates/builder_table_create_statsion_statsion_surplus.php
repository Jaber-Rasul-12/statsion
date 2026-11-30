<?php namespace Statsion\Statsion\Updates;

use Schema;
use Winter\Storm\Database\Updates\Migration;

class BuilderTableCreateStatsionStatsionSurplus extends Migration
{
    public function up()
    {
        Schema::create('statsion_statsion_surplus', function($table)
        {
            $table->engine = 'InnoDB';
            $table->increments('id')->unsigned();
            $table->integer('tank_from_id')->unsigned();
            $table->integer('tank_to_id')->unsigned();
            $table->integer('product_id')->unsigned();
            $table->bigInteger('selling_price');
            $table->boolean('status');
            $table->string('currency');
            $table->bigInteger('qt')->default(0);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('updated_at')->nullable();
            $table->foreign('product_id')
                ->references('id')
                ->on('statsion_statsion_products')
                ->onDelete('cascade')
                ->onUpdate('cascade');
            $table->foreign('tank_from_id')
                ->references('id')
                ->on('statsion_statsion_tanks')
                ->onDelete('cascade')
                ->onUpdate('cascade');
            $table->foreign('tank_to_id')
                ->references('id')
                ->on('statsion_statsion_tanks')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });
    }
    
    public function down()
    {
        Schema::dropIfExists('statsion_statsion_surplus');
    }
}
