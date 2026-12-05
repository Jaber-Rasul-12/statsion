<?php
/** @var \Jaber\Hr\Models\EmployeeContract $model */
$employee = $model->employee;
$level    = $model->employee_level;
$currency = $model->currency;
$center   = $model->center;

if (!$employee) {
    echo '<div class="contract-error">لا يوجد موظف مرتبط بهذا العقد.</div>';
    return;
}

$fmtDate = function ($d) {
    if (!$d) return '—';
    if ($d instanceof \DateTimeInterface) return $d->format('Y-m-d');
    try { return \Carbon\Carbon::parse($d)->format('Y-m-d'); }
    catch (\Exception $e) { return (string) $d; }
};

$fmtMoney = function ($v) use ($currency) {
    return number_format((float) $v, 2) . ' ' . ($currency ? $currency->suffix : '');
};

$today   = \Carbon\Carbon::now()->format('Y-m-d');
$contractNo = 'jir-' . str_pad($model->id, 6, '0', STR_PAD_LEFT);
$fullName   = trim($employee->first_name . ' ' . $employee->last_name);
?>

<div class="contract-page" dir="rtl">

    <!-- ===== الترويسة ===== -->
    <header class="contract-header">
        <div class="header-side header-right">
            <div class="company-name"><?= e($center->name ?? 'الشركة') ?></div>
            <div class="company-sub"><?= e($employee->branch->name ?? '') ?></div>
        </div>

        <div class="header-center">
            <div class="logo-circle">
               
                    <img src="<?= e(\Backend\Models\BrandSetting::getFavicon()) ?>" alt="logo">
            
                    
             
            </div>
            <h1 class="doc-title">عقد عمل</h1>
           
        </div>

        <div class="header-side header-left">
            <div class="meta-row"><span>رقم العقد</span><strong><?= $contractNo ?></strong></div>
            <div class="meta-row"><span>تاريخ الإصدار</span><strong><?= $today ?></strong></div>
        </div>
    </header>

    <div class="gold-divider"><span></span></div>

    <!-- ===== الأطراف ===== -->
    <section class="parties">
        <div class="party-card">
            <div class="party-label">الطرف الأول</div>
            <div class="party-title">صاحب العمل</div>
            <ul class="party-list">
                <li><span>الجهة</span><strong><?= e($center->name ?? '—') ?></strong></li>
                <li><span>الفرع</span><strong><?= e($employee->branch->name ?? '—') ?></strong></li>
                <li><span>القسم</span><strong><?= e($employee->department->name ?? '—') ?></strong></li>
            </ul>
        </div>

        <div class="party-divider">و</div>

        <div class="party-card">
            <div class="party-label">الطرف الثاني</div>
            <div class="party-title">الموظف</div>
            <ul class="party-list">
                <li><span>الاسم</span><strong><?= e($fullName) ?></strong></li>
                <li><span>الرمز</span><strong><?= e($employee->code) ?></strong></li>
                <li><span>المسمى</span><strong><?= e($employee->designation->name ?? '—') ?></strong></li>
            </ul>
        </div>
    </section>

    <!-- ===== بيانات العقد ===== -->
    <section class="contract-section">
        <h2 class="section-heading"><span>بيانات العقد</span></h2>
        <div class="info-grid">
            <div class="info-item"><span>تاريخ البداية</span><strong><?= $fmtDate($model->start_date) ?></strong></div>
            <div class="info-item"><span>تاريخ النهاية</span><strong><?= $model->end_date ? $fmtDate($model->end_date) : 'مفتوح المدة' ?></strong></div>
            <div class="info-item"><span>نهاية التجربة</span><strong><?= $model->probation_end_date ? $fmtDate($model->probation_end_date) : '—' ?></strong></div>
            <div class="info-item"><span>المستوى الوظيفي</span><strong><?= e($level->name ?? '—') ?></strong></div>
            <div class="info-item highlight"><span>الراتب الأساسي</span><strong><?= $fmtMoney($model->basic_salary) ?></strong></div>
            <div class="info-item"><span>العملة</span><strong><?= e($currency->name ?? '—') ?></strong></div>
        </div>
    </section>

    <!-- ===== البنود ===== -->
    <section class="contract-section terms">
        <h2 class="section-heading"><span>بنود العقد والشروط</span></h2>

        <article class="clause">
            <div class="clause-num">01</div>
            <div class="clause-body">
                <h3>التمهيد</h3>
                <p>يُعتبر التمهيد أعلاه جزءًا لا يتجزأ من هذا العقد، ويُقر الطرفان بأهليتهما القانونية الكاملة لإبرامه والالتزام ببنوده.</p>
            </div>
        </article>

        <article class="clause">
            <div class="clause-num">02</div>
            <div class="clause-body">
                <h3>مدة العقد</h3>
                <p>يبدأ هذا العقد من تاريخ <strong><?= $fmtDate($model->start_date) ?></strong>
                <?php if ($model->end_date): ?>وينتهي في <strong><?= $fmtDate($model->end_date) ?></strong>،<?php else: ?>ويُعد عقدًا مفتوح المدة،<?php endif ?>
                وتنتهي فترة التجربة في <strong><?= $model->probation_end_date ? $fmtDate($model->probation_end_date) : '—' ?></strong>، ويجوز لأي طرف إنهاؤه خلالها بإشعار كتابي مدته أسبوع.</p>
            </div>
        </article>

        <article class="clause">
            <div class="clause-num">03</div>
            <div class="clause-body">
                <h3>المهام والواجبات</h3>
                <p>يلتزم الطرف الثاني بأداء المهام الموكلة إليه بموجب المسمى الوظيفي <strong><?= e($employee->designation->name ?? '—') ?></strong>
                في قسم <strong><?= e($employee->department->name ?? '—') ?></strong> بأمانة وإخلاص، والالتزام باللوائح الداخلية، وعدم القيام بأي عمل يضر بمصالح الطرف الأول.</p>
            </div>
        </article>

        <article class="clause">
            <div class="clause-num">04</div>
            <div class="clause-body">
                <h3>الراتب والمستحقات</h3>
                <p>يستحق الطرف الثاني راتبًا أساسيًا شهريًا قدره <strong><?= $fmtMoney($model->basic_salary) ?></strong> يُصرف في نهاية كل شهر ميلادي، مع مراعاة ما يلي:</p>
                <ul>
                    <li>لا يستحق الموظف أي راتب أو مكافأة عن الأيام التي لم يعملها فعليًا.</li>
                    <li><strong>في حال ترك الموظف العمل خلال الشهر ولم يُكمل شهره الكامل، لا يُسلَّم له أي راتب عن ذلك الشهر</strong>، ويُعد إخلالًا تعاقديًا، ما لم يوافق الطرف الأول كتابيًا على خلاف ذلك.</li>
                    <li>يُحسب الراتب على أساس أيام العمل الفعلية المعتمدة في كشوف الحضور.</li>
                    <li>يخضع الراتب للخصومات القانونية والضريبية والتأمينية المعمول بها.</li>
                </ul>
            </div>
        </article>

        <article class="clause">
            <div class="clause-num">05</div>
            <div class="clause-body">
                <h3>ساعات العمل والعطل</h3>
                <p>يلتزم الطرف الثاني بساعات العمل المحددة في وردية <strong><?= e($employee->work_shift->name ?? '—') ?></strong>، ويستحق الإجازات السنوية والعطل الرسمية وفق النظام الداخلي. يُعد التغيب دون إذن مسبق مخالفة جسيمة.</p>
            </div>
        </article>

        <article class="clause">
            <div class="clause-num">06</div>
            <div class="clause-body">
                <h3>السرية</h3>
                <p>يلتزم الطرف الثاني بالمحافظة على سرية جميع المعلومات والبيانات والوثائق التي يطلع عليها بحكم عمله، وعدم إفشائها لأي طرف ثالث خلال فترة العقد وبعد انتهائه لمدة <strong>ثلاث (3) سنوات</strong>.</p>
            </div>
        </article>

        <article class="clause">
            <div class="clause-num">07</div>
            <div class="clause-body">
                <h3>عدم المنافسة</h3>
                <p>يلتزم الطرف الثاني بعدم العمل لدى أي جهة منافسة خلال فترة العقد ولمدة <strong>ستة (6) أشهر</strong> بعد انتهائه في الأنشطة ذاتها التي كان يمارسها.</p>
            </div>
        </article>

        <article class="clause">
            <div class="clause-num">08</div>
            <div class="clause-body">
                <h3>الإنهاء</h3>
                <p>يجوز إنهاء هذا العقد في الحالات التالية:</p>
                <ul>
                    <li>باتفاق كتابي بين الطرفين.</li>
                    <li>بانتهاء مدته دون تجديد.</li>
                    <li>بإشعار كتابي من أي طرف مدته <strong>ثلاثون (30) يومًا</strong>.</li>
                    <li>في حال ارتكاب الطرف الثاني مخالفة جسيمة أو إخلالًا ببنود العقد، يحق للطرف الأول إنهاء العقد فورًا دون إشعار أو تعويض.</li>
                    <li>في حال ترك العمل دون إشعار، تُحسب الأيام المتبقية خصمًا من مستحقاته.</li>
                </ul>
            </div>
        </article>

        <article class="clause">
            <div class="clause-num">09</div>
            <div class="clause-body">
                <h3>الإنهاء قبل نهاية الشهر</h3>
                <p>في حال إنهاء العقد أو ترك العمل خلال الشهر قبل إتمامه، <strong>لا يستحق الطرف الثاني أي راتب عن الشهر الذي لم يُكمله</strong>، ويُعد ما قُبض منه سلفة تُسترد، ما لم يتفق الطرفان كتابيًا على غير ذلك.</p>
            </div>
        </article>

        <article class="clause">
            <div class="clause-num">10</div>
            <div class="clause-body">
                <h3>المكافآت والخصومات</h3>
                <p>تخضع المكافآت والخصومات للسياسات المعتمدة، ولا يجوز للطرف الثاني المطالبة بأي مكافأة لم تُعتمد كتابيًا من الإدارة المختصة.</p>
            </div>
        </article>

        <article class="clause">
            <div class="clause-num">11</div>
            <div class="clause-body">
                <h3>تسليم العُهدة</h3>
                <p>يلتزم الطرف الثاني بتسليم جميع العُهد والمستندات والأجهزة العائدة للطرف الأول عند انتهاء العقد، ولا يُعد العقد منتهيًا فعليًا إلا بعد إتمام التسليم والتوقيع على إقرار بذلك.</p>
            </div>
        </article>

        <article class="clause">
            <div class="clause-num">12</div>
            <div class="clause-body">
                <h3>القانون الواجب التطبيق</h3>
                <p>يخضع هذا العقد وتُفسَّر أحكامه وفقًا للقوانين والأنظمة المعمول بها في بلد المقر الرئيسي للطرف الأول.</p>
            </div>
        </article>

        <article class="clause">
            <div class="clause-num">13</div>
            <div class="clause-body">
                <h3>النسخ</h3>
                <p>حُرر هذا العقد من نسختين أصليتين، بيد كل طرف نسخة للعمل بموجبها عند الحاجة.</p>
            </div>
        </article>

        <?php if (!empty($model->terms)): ?>
            <div class="extra-terms">
                <h3>شروط إضافية</h3>
                <div><?= nl2br(e($model->terms)) ?></div>
            </div>
        <?php endif ?>

        <?php if (!empty($model->termination_date)): ?>
            <div class="termination-box">
                <strong>تم إنهاء هذا العقد بتاريخ:</strong> <?= $fmtDate($model->termination_date) ?><br>
                <strong>سبب الإنهاء:</strong> <?= nl2br(e($model->termination_reason)) ?>
            </div>
        <?php endif ?>

        <p class="acknowledgement">
            يُقر الطرفان بأنهما اطّلعا على جميع بنود هذا العقد وفهماها، ووافقا على تنفيذها بكل إرادة حرة،
            ووُقّع في تاريخ <strong><?= $today ?></strong>.
        </p>
    </section>

    <!-- ===== التوقيعات ===== -->
    <section class="signatures">
        <div class="sig-card">
            <div class="sig-role">الموظف</div>
            <div class="sig-name"><?= e($fullName) ?></div>
            <div class="sig-line"></div>
            <div class="sig-caption">التوقيع</div>
            <div class="sig-date">التاريخ: ____ / ____ / ________</div>
        </div>
        <div class="sig-card">
            <div class="sig-role">المدير</div>
            <div class="sig-name">&nbsp;</div>
            <div class="sig-line"></div>
            <div class="sig-caption">التوقيع</div>
            <div class="sig-date">التاريخ: ____ / ____ / ________</div>
        </div>
        <div class="sig-card">
            <div class="sig-role">المحاسب</div>
            <div class="sig-name">&nbsp;</div>
            <div class="sig-line"></div>
            <div class="sig-caption">التوقيع</div>
            <div class="sig-date">التاريخ: ____ / ____ / ________</div>
        </div>
    </section>

    <!-- ===== التذييل ===== -->
    <footer class="contract-footer">
        <span><?= e($center->name ?? '') ?></span>
        <span>رقم العقد: <?= $contractNo ?></span>
        <span>صفحة <span class="page-num"></span></span>
    </footer>
</div>