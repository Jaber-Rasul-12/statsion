<?php

namespace Jaber\Warehouses\Updates\Triggers;

use Schema;
use Winter\Storm\Database\Updates\Migration;
use Winter\Storm\Support\Facades\DB;
use Config;

class BuilderTableUpdateJaberWarehousesCreateTransfareTrigger extends Migration
{
    public function up()
    {

        $connection = Config::get('database.default');

        if ($connection === 'mysql') {
            $this->upMysql();
        } elseif ($connection === 'pgsql') {
            $this->upPgsql();
        }
    }

    public function down()
    {

        $connection = Config::get('database.default');

        if ($connection === 'mysql') {
            $this->downMysql();
        } elseif ($connection === 'pgsql') {
            $this->downPgsql();
        }
    }

    public function upMysql()
    {
        // Create the trigger function for handling report generation after transfare insert
        DB::unprepared('CREATE TRIGGER after_transfare_insert
            AFTER INSERT ON jaber_warehouses_transfares
            FOR EACH ROW
            BEGIN
                DECLARE from_warehouse_level VARCHAR(255);
                DECLARE to_warehouse_level VARCHAR(255);
                DECLARE new_card_product_id INT;
                DECLARE new_category_id INT;
                DECLARE new_product_id INT;
                DECLARE report_output_id INT;
                DECLARE report_input_id INT;
                DECLARE price_setting BOOLEAN;
                DECLARE new_price double precision;
    
                -- Select the level from the sending warehouse
                SELECT level INTO from_warehouse_level 
                FROM jaber_warehouses_warehouses
                WHERE id = NEW.from_warehouse_id;
    
                -- Create the report output (from the sending warehouse)
                INSERT INTO jaber_warehouses_report_outputs (user_id,name, uuid, level, created_at, updated_at, warehouse_id)
                VALUES (NEW.user_id,CONCAT(\'Report Output for Transfare \', NEW.id), UUID(), from_warehouse_level, NOW(), NOW(), NEW.from_warehouse_id);
                SET report_output_id = LAST_INSERT_ID();
    
                -- Select the level from the receiving warehouse
                SELECT level INTO to_warehouse_level 
                FROM jaber_warehouses_warehouses
                WHERE id = NEW.to_warehouse_id;
    
                -- Create the report input (to the receiving warehouse)
                INSERT INTO jaber_warehouses_report_inputs (user_id,name, level, uuid, created_at, updated_at, warehouse_id)
                VALUES (NEW.user_id,CONCAT(\'Report Input for Transfare \', NEW.id), to_warehouse_level, UUID(), NOW(), NOW(), NEW.to_warehouse_id);
                SET report_input_id = LAST_INSERT_ID();
    

  

                -- Get the price setting from the jaber_warehouses_settings item in system_settings
                SELECT JSON_EXTRACT(value, "$.price") INTO price_setting
                FROM system_settings
                WHERE item = "jaber_warehouses_settings";
                
                IF price_setting THEN
                    -- Retrieve and calculate new_price based on unit price and quantity
                    SELECT price INTO new_price
                    FROM jaber_warehouses_units_card_products
                    WHERE card_product_id = NEW.card_product_id AND unit_id = NEW.unit_id
                    LIMIT 1;
                
                    SET new_price = new_price * NEW.quantity;
                
                    -- Insert the output detail with price
                    INSERT INTO jaber_warehouses_output_details
                    (price, report_output_id, user_id, warehouse_id, card_product_id, unit_id, quantity, created_at, updated_at, zone_id)
                    VALUES (new_price, NEW.report_output_id, NEW.user_id, NEW.from_warehouse_id, NEW.card_product_id, NEW.unit_id, NEW.quantity, NOW(), NOW(), NEW.from_zone_id);
                
                ELSE
                    -- Insert the output detail without price
                    INSERT INTO jaber_warehouses_output_details
                    (report_output_id, user_id, warehouse_id, card_product_id, unit_id, quantity, created_at, updated_at, zone_id)
                    VALUES (NEW.report_output_id, NEW.user_id, NEW.from_warehouse_id, NEW.card_product_id, NEW.unit_id, NEW.quantity, NOW(), NOW(), NEW.from_zone_id);
                
                END IF;
  
                
    
                -- Retrieve product_id and product_category_id from card products
                SELECT product_id, product_category_id
                INTO new_product_id, new_category_id
                FROM jaber_warehouses_card_products
                WHERE id = NEW.card_prodcut_id;
    
                -- Find the new card_product_id based on the retrieved product, category, and warehouse
                SELECT id INTO new_card_product_id
                FROM jaber_warehouses_card_products
                WHERE product_id = new_product_id
                AND product_category_id = new_category_id
                AND warehouse_id = NEW.to_warehouse_id;
    
                IF price_setting THEN
                    -- Create the input detail (to the receiving warehouse)
                    INSERT INTO jaber_warehouses_input_details (price,user_id,card_product_id, unit_id, supplier_id, quantity, zone_id, created_at, updated_at, warehouse_id, report_input_id)
                    VALUES (new_price,NEW.user_id,new_card_product_id, NEW.unit_id, NULL, NEW.quantity, NEW.to_zone_id, NOW(), NOW(), NEW.to_warehouse_id, report_input_id);
                ELSE 
                    -- Create the input detail (to the receiving warehouse)
                    INSERT INTO jaber_warehouses_input_details (user_id,card_product_id, unit_id, supplier_id, quantity, zone_id, created_at, updated_at, warehouse_id, report_input_id)
                    VALUES (NEW.user_id,new_card_product_id, NEW.unit_id, NULL, NEW.quantity, NEW.to_zone_id, NOW(), NOW(), NEW.to_warehouse_id, report_input_id);
                END IF;
    
                -- Update the transfare with report input and output IDs
                UPDATE jaber_warehouses_transfares
                SET report_input_id = report_input_id, report_output_id = report_output_id
                WHERE id = NEW.id;
            END
        ');
    }

    public function downMysql()
    {
        // Drop the trigger
        DB::unprepared('DROP TRIGGER IF EXISTS after_transfare_insert ON jaber_warehouses_transfares');
    }

    public function upPgsql()
    {
        // Create the trigger function for handling report generation after transfare insert
        DB::unprepared('CREATE OR REPLACE FUNCTION create_reports_for_transfare()
                        RETURNS TRIGGER AS $$
                        DECLARE
                          from_warehouse_level VARCHAR;
                          to_warehouse_level VARCHAR;
                          new_card_product_id INTEGER;
                          new_category_id INTEGER;
                          new_product_id INTEGER;
                          price_setting BOOLEAN;
                          new_price double precision;
                        BEGIN
                        
                        -- Select the level from the receiving warehouse
                        SELECT level INTO from_warehouse_level 
                        FROM jaber_warehouses_warehouses
                        WHERE id = NEW.from_warehouse_id;
                        -- Create the report output (from the sending warehouse)
                        INSERT INTO jaber_warehouses_report_outputs (user_id , name, uuid,  level , created_at, updated_at, warehouse_id)
                        VALUES (NEW.user_id, \'Report Output for Transfare \' || NEW.id, uuid_generate_v4(), from_warehouse_level , NOW(), NOW(), NEW.from_warehouse_id)
                        RETURNING id INTO NEW.report_output_id;
                        
                        -- Select the level to the receiving warehouse
                        SELECT level INTO to_warehouse_level 
                        FROM jaber_warehouses_warehouses
                        WHERE id = NEW.to_warehouse_id;
                        
                        -- Create the report input (to the receiving warehouse)
                        INSERT INTO jaber_warehouses_report_inputs (user_id ,name, level ,  uuid, created_at, updated_at, warehouse_id)
                        VALUES (NEW.user_id,\'Report Input for Transfare \' || NEW.id, to_warehouse_level ,   uuid_generate_v4(), NOW(), NOW(), NEW.to_warehouse_id)
                        RETURNING id INTO NEW.report_input_id;
                        
                        -- get settign form warhouses settign price 
                        SELECT 
                        (value::json->>\'price\')::boolean INTO price_setting
                        FROM 
                        system_settings WHERE item = \'jaber_warehouses_settings\';

                        IF price_setting THEN
                        -- Create the output detail (from the sending warehouse)
                        select price INTO new_price from jaber_warehouses_units_card_products where card_product_id = NEW.card_product_id and unit_id = NEW.unit_id limit 1;
                        new_price := new_price * NEW.quantity;
                        INSERT INTO jaber_warehouses_output_details (price ,report_output_id , user_id ,warehouse_id, card_product_id, unit_id, quantity, created_at, updated_at, zone_id)
                        VALUES (new_price,NEW.report_output_id,NEW.user_id,NEW.from_warehouse_id, NEW.card_product_id,  NEW.unit_id, NEW.quantity, NOW(), NOW(), NEW.from_zone_id);
                            
                        ELSE
                        -- Create the output detail (from the sending warehouse)
                        INSERT INTO jaber_warehouses_output_details (report_output_id , user_id ,warehouse_id, card_product_id, unit_id, quantity, created_at, updated_at, zone_id)
                        VALUES (NEW.report_output_id,NEW.user_id,NEW.from_warehouse_id, NEW.card_product_id,  NEW.unit_id, NEW.quantity, NOW(), NOW(), NEW.from_zone_id);    
                        
                        END IF;

                        
                        
                        -- Retrieve product_id and product_category_id from card products
                        SELECT product_id, product_category_id 
                        INTO new_category_id, new_product_id
                        FROM jaber_warehouses_card_products
                        WHERE id = NEW.card_product_id;
                        
                        -- Find the new card_product_id based on the retrieved product and category, and warehouse
                        SELECT id 
                        INTO new_card_product_id
                        FROM jaber_warehouses_card_products
                        WHERE product_id = new_product_id 
                          AND product_category_id = new_category_id 
                          AND warehouse_id = NEW.to_warehouse_id;
                        
                        
                        
                        IF price_setting THEN
                            -- Create the input detail (to the receiving warehouse)
                            INSERT INTO jaber_warehouses_input_details (price,user_id ,card_product_id, unit_id, supplier_id, quantity, zone_id, created_at, updated_at, warehouse_id, report_input_id)
                            VALUES (new_price,NEW.user_id,new_card_product_id, NEW.unit_id, NULL, NEW.quantity, NEW.to_zone_id, NOW(), NOW(), NEW.to_warehouse_id, NEW.report_input_id);
                        
                        ELSE
                            -- Create the input detail (to the receiving warehouse)
                            INSERT INTO jaber_warehouses_input_details (user_id ,card_product_id, unit_id, supplier_id, quantity, zone_id, created_at, updated_at, warehouse_id, report_input_id)
                            VALUES (NEW.user_id,new_card_product_id, NEW.unit_id, NULL, NEW.quantity, NEW.to_zone_id, NOW(), NOW(), NEW.to_warehouse_id, NEW.report_input_id);        
                        END IF;
                        
                        -- Update the transfare with report input and output IDs
                        UPDATE jaber_warehouses_transfares
                        SET report_input_id = NEW.report_input_id, report_output_id = NEW.report_output_id
                        WHERE id = NEW.id;
                        
                        RETURN NEW;
                        END;
                        $$ LANGUAGE plpgsql;
                        
                        ');

        // Create the trigger on the transfare table
        DB::unprepared('CREATE TRIGGER after_transfare_insert
                        AFTER INSERT ON jaber_warehouses_transfares
                        FOR EACH ROW
                        EXECUTE FUNCTION create_reports_for_transfare();
                        ');
    }

    public function downPgsql()
    {
        // Drop the trigger
        DB::unprepared('DROP TRIGGER IF EXISTS after_transfare_insert ON jaber_warehouses_transfares CASCADE;');

        // Drop the trigger function
        DB::unprepared('DROP FUNCTION IF EXISTS create_reports_for_transfare() CASCADE');
    }
}
