<?= $this->makeHintPartial('hint_key', 'hint_partial', [
    'type' => 'info',
    'title' => e(trans('jaber.warehouses::lang.controllers.dashboards.info')),
    'subtitle' => e(trans('jaber.warehouses::lang.controllers.dashboards.read')),
    'icon' => 'icon-book'
]) ?>

<?= $this->makePartial('list_toolbar', ['dataRequest' => $dataRequest]) ?>

<div class="control-pagination">
    <?= $this->makePartial('pagination', ['warhouses' => $warhouses]) ?>
</div>

<div id="Lists">
    <?= $this->makePartial('warehouse_list', ['warhouses' => $warhouses]) ?>
</div>

<div class="stripe-loading-indicator loaded" id="idLoaded">
    <div class="stripe"></div>
    <div class="stripe-loaded"></div>
</div>