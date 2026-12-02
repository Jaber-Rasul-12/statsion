<?php

namespace Jaber\Warehouses\Controllers;

use Jaber\Warehouses\Models\Warehouse;
use BackendMenu;
use Backend\Classes\Controller;
use Flash;

/**
 * Dashboards Backend Controller
 */
class Dashboards extends Controller
{
    public $implement = ['Backend\Behaviors\ListController',        'Backend\Behaviors\FormController', 'Jaber\Warehouses\Behaviors\HelperController'];

    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';
    public $requiredPermissions = [
        'dashboards'
    ];
    public function __construct()
    {
        parent::__construct();

        BackendMenu::setContext('Jaber.Warehouses', 'warehouses', 'dashboards');
        $this->pageTitle = trans('jaber.warehouses::lang.controllers.dashboards.dashboards');
    }

    public function index()
    {
        $page = input('page', 1);
        $warehouse = Warehouse::paginate(4, $page);

        $this->vars['warhouses'] = $warehouse;
        $this->vars['dataRequest'] = 'onUpdateList';
        $this->addCss('/plugins/jaber/warehouses/assets/css/card.css', 'Jaber.Warehouses');
        $this->addJs('/plugins/jaber/warehouses/assets/js/dahsboardpagination.js', 'Jaber.Warehouses');
    }


    public function onRenderPagination()
    {
        $page = post('pagination_page', 1);
        $warhouses = Warehouse::paginate(4, $page);
        $this->vars['dataRequest'] = 'onUpdateList';
        $this->vars['warhouses'] = $warhouses;
        return [
            '#Lists' => $this->makePartial('warehouse_list', ['warhouses' => $warhouses]),
            '.control-pagination' => $this->makePartial('pagination', ['warehouses' => $warhouses]),
        ];
    }

    public function onGetOptions()
    {
        $warehouse = Warehouse::get()->lists('name', 'id');
        return [
            'results' => $warehouse
        ];
    }
    

    public function onUpdateList()
    {
        $warhouses = Warehouse::where('id' , post('warhousesid'))->get();
        $this->vars['warhouses'] = $warhouses;
        $this->vars['dataRequest'] = 'onUpdateList';
        return [
            '#Lists' => $this->makePartial('warehouse_list', ['warhouses' => $warhouses]),
        ];
    }
}
