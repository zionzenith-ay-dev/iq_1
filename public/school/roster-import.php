<?php
/**
 * IQSkool — CSV roster import (/school/roster-import?org=): upload first_name, birth_year, birth_month, class; learners
 * are added to their classes (new classes are created) with a picture password each. After an import the page shows,
 * once, the printable sheet of picture passwords and any lines that failed. Posts to /handlers/roster-import.
 * Roles: school (admins) · Step 1.7 · includes/school_functions.php school_roster_import()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/school/roster-import', function (array $user): void {
    $org = school_for_admin($user, (string) ($_GET['org'] ?? ''));
    if ($org === null) {
        echo '<section class="panel panel--empty"><p>' . e(t('school.no_org')) . '</p></section>';
        return;
    }
    $result = $_SESSION['roster_result'] ?? null;
    unset($_SESSION['roster_result']);
    $pics = child_pictures(); ?>
  <?php if ($result !== null): ?>
    <?php if ($result['added'] !== []): ?>
    <section class="panel" aria-labelledby="ri-sheet"><h2 class="panel__title" id="ri-sheet"><?= e(t('school.ri_sheet')) ?></h2>
      <p class="alert alert--warning"><?= e(t('school.ri_sheet_note')) ?></p>
      <p class="no-print"><button class="btn btn--secondary btn--sm" type="button" data-print><?= e(t('school.ri_print')) ?></button></p>
      <?php view('partials/table', ['caption' => t('school.ri_sheet'), 'captionHidden' => true, 'rowHeader' => 'name', 'scroll' => true,
          'columns' => ['name' => t('school.ri_th_name'), 'class' => t('school.ri_th_class'), 'pictures' => t('school.ri_th_pictures')],
          'rows' => array_map(fn ($a) => ['name' => $a['name'], 'class' => $a['class'],
              'pictures' => ['html' => implode(' ', array_map(fn ($p) => '<span title="' . e($pics[$p][1]) . '">' . $pics[$p][0] . ' ' . e($pics[$p][1]) . '</span>', $a['pictures']))]], $result['added'])]); ?>
    </section>
    <?php endif; ?>
    <?php if ($result['failed'] !== []): ?><section class="panel"><h2 class="panel__title"><?= e(t('school.ri_failed_title')) ?></h2>
      <ul><?php foreach ($result['failed'] as $f): ?><li><?= e($f) ?></li><?php endforeach; ?></ul></section><?php endif; ?>
  <?php endif; ?>
  <section class="panel no-print"><h2 class="panel__title"><?= e(t('school.ri_title')) ?> — <?= e($org['name']) ?></h2><p class="muted"><?= e(t('school.ri_lead')) ?></p>
    <p><?= e(t('school.ri_format')) ?></p>
    <p><strong><?= e(t('school.ri_example')) ?>:</strong></p>
    <pre class="code-box">first_name,birth_year,birth_month,class
Chiamaka,2016,4,Primary 4A
Tunde,2016,9,Primary 4A</pre>
    <form class="form" method="post" action="/handlers/roster-import" enctype="multipart/form-data"><?= csrf_field() ?><input type="hidden" name="org" value="<?= e($org['id']) ?>">
      <div class="field"><label for="ri-file"><?= e(t('school.ri_file')) ?></label><input id="ri-file" name="roster" type="file" accept=".csv,text/csv" required></div>
      <p class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('school.ri_upload')) ?></button></p>
    </form></section>
<?php });
