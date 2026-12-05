<?php namespace Statsion\Statsion\Controllers;

use Backend\Classes\Controller;
use BackendMenu;

class Purchases extends Controller
{
    public $implement = [        'Backend\Behaviors\ListController',        'Backend\Behaviors\FormController'    ];
    
    public $listConfig = 'config_list.yaml';
    public $formConfig = 'config_form.yaml';

    public $requiredPermissions = [
        'purchases' 
    ];

    public function __construct()
    {
        parent::__construct();
        BackendMenu::setContext('Statsion.Statsion', 'menu', 'purchases');
    }

                     public function formGetRedirectUrl($context = null, $model = null)
    {
        $url = post('url');


        if (($url == 'create') && !empty($url)) {
            return "statsion/statsion/purchases/create";
        }else if (($url == 'preview') && !empty($url)) {
            return "statsion/statsion/purchases/$url/$model->id";
        }else {
            if ((post("close") == 1) && !empty(post("close"))) {
                return "statsion/statsion/purchases";
            } else {
                return "statsion/statsion/purchases/update/$model->id";
            }
        }
    }
}
