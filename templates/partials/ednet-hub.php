<?php
/**
 * EdNet hub body (/ednet): one page for the whole of EdNet. A page heading, then four tabs — Main EdTech, Parents,
 * Schools and Teachers — each with its own hero (title, lead, calls to action, photo with sample app cards) and its
 * "What you get". The Schools tab also holds the demo request form (#demo). The tabs are radio buttons (CSS shows the
 * chosen panel), so they work without JavaScript; ?tab= picks the open tab (the old /parents, /schools and /teachers
 * pages redirect here). After the tabs: how EdNet works, outcomes, plans and the FAQ links for every role.
 * Vars: $tab (main|parents|schools|teachers), $errors, $old (school demo form state)
 * Copy: lang/en/marketing.php (ednet, ednet.hub, parents, schools, teachers, audience)
 */
declare(strict_types=1);
$h = 'marketing.ednet.hub';
$tabs = ednet_hub_tabs();
$register = fn (string $role): string => feature_on('auth.registration') ? '/register?role=' . $role : '/contact?topic=waitlist';
$panels = [
    'main' => ['title' => t('marketing.ednet.hero.title'), 'lead' => t('marketing.ednet.hero.subtitle'), 'cta' => [t('marketing.module.cta'), '/contact?topic=waitlist'],
               'photo' => ['ednet', 'marketing.ednet.engage'], 'features' => t_list('marketing.ednet.features')],
    'parents' => ['title' => t('marketing.parents.title'), 'lead' => t('marketing.parents.lead'), 'cta' => [t('marketing.parents.cta'), $register('parent')],
                  'photo' => ['parents', 'marketing.parents.engage'], 'features' => t_list('marketing.parents.features')],
    'schools' => ['title' => t('marketing.schools.title'), 'lead' => t('marketing.schools.lead'), 'cta' => [t('marketing.schools.cta'), '#demo'],
                  'photo' => ['schools', 'marketing.schools.engage'], 'features' => t_list('marketing.schools.features')],
    'teachers' => ['title' => t('marketing.teachers.title'), 'lead' => t('marketing.teachers.lead'), 'cta' => [t('marketing.teachers.cta'), $register('teacher')],
                   'photo' => ['teachers', 'marketing.teachers.engage'], 'features' => t_list('marketing.teachers.features')],
];
?>
<section class="ednet-hub" aria-labelledby="h-ednet">
  <div class="ednet-hub__intro"><div class="container">
    <p class="eyebrow ednet-hub__eyebrow"><?= icon('layers') ?><?= e(t("$h.eyebrow")) ?> · <?= e(t('marketing.module.status', ['when' => t('marketing.ednet.when')])) ?></p>
    <h1 id="h-ednet"><?= e(t("$h.title")) ?></h1>
    <p class="lead"><?= e(t("$h.lead")) ?></p>
    <ul class="ednet-hub__chips"><?php foreach (t_list("$h.chips") as $chip): ?><li><?= icon('check') ?><?= e($chip) ?></li><?php endforeach; ?></ul>
  </div></div>
  <fieldset class="ednet-hub__tabs container">
    <legend class="visually-hidden"><?= e(t("$h.label")) ?></legend>
    <?php foreach ($tabs as $key => $_): ?>
      <input class="ednet-hub__input" type="radio" name="ednet-tab" id="ednet-<?= e($key) ?>" value="<?= e($key) ?>"<?= $key === $tab ? ' checked' : '' ?>>
    <?php endforeach; ?>
    <div class="ednet-hub__list">
      <?php foreach ($tabs as $key => [$label, $ico]): ?>
        <label class="ednet-hub__tab ednet-hub__tab--<?= e($key) ?>" for="ednet-<?= e($key) ?>"><span class="ednet-hub__tab-icon" aria-hidden="true"><?= icon($ico) ?></span><span><?= e(t($label)) ?></span></label>
      <?php endforeach; ?>
    </div>
    <hr class="tabs-rule">
    <?php foreach ($panels as $key => $p): $open = $key === $tab; ?>
    <div class="ednet-hub__panel ednet-hub__panel--<?= e($key) ?>" id="panel-<?= e($key) ?>">
      <div class="ednet-hub__hero">
        <div class="ednet-hub__text">
          <p class="eyebrow"><?= e(t('marketing.audience.eyebrow')) ?> · <?= e(t($tabs[$key][0])) ?></p>
          <h2><?= e($p['title']) ?></h2>
          <p class="lead"><?= e($p['lead']) ?></p>
          <div class="hero__actions">
            <a class="btn btn--primary btn--lg" href="<?= e($p['cta'][1]) ?>"><?= e($p['cta'][0]) ?></a>
            <a class="btn btn--secondary btn--lg" href="/pricing"><?= e(t('marketing.audience.see_plans')) ?></a>
          </div>
        </div>
        <div class="ednet-hub__media"><?php view('partials/hero-media', ['photo' => page_photo($p['photo'][0], t($p['photo'][1] . '.photo'), !$open), 'cards' => t_list($p['photo'][1] . '.cards')]); ?></div>
      </div>
      <div class="ednet-hub__features">
        <h3 class="ednet-hub__features-title"><?= e(t('marketing.module.features_title')) ?></h3>
        <?php view('partials/feature-grid', ['items' => $p['features']]); ?>
      </div>
      <?php if ($key === 'schools'): $f = 'marketing.contact.fields'; ?>
      <div class="ednet-hub__demo card" id="demo">
        <h3><?= e(t('marketing.schools.form_title')) ?></h3>
        <form class="form" method="post" action="/handlers/school-demo-request" novalidate>
          <?= csrf_field() ?>
          <div class="hp" aria-hidden="true"><label for="website">Website</label><input id="website" name="website" tabindex="-1" autocomplete="off"></div>
          <?php
            view('partials/field', ['name' => 'name', 'label' => t("$f.name"), 'errors' => $errors, 'old' => $old, 'required' => true, 'autocomplete' => 'name']);
            view('partials/field', ['name' => 'email', 'label' => t("$f.email"), 'type' => 'email', 'errors' => $errors, 'old' => $old, 'required' => true, 'autocomplete' => 'email']);
            view('partials/field', ['name' => 'phone', 'label' => t("$f.phone"), 'type' => 'tel', 'errors' => $errors, 'old' => $old, 'autocomplete' => 'tel']);
            view('partials/field', ['name' => 'organisation', 'label' => t("$f.organisation"), 'errors' => $errors, 'old' => $old, 'required' => true]);
            view('partials/field', ['name' => 'role', 'label' => t("$f.role"), 'errors' => $errors, 'old' => $old, 'required' => true]);
            view('partials/field', ['name' => 'learners_count', 'label' => t("$f.learners"), 'type' => 'number', 'errors' => $errors, 'old' => $old]);
            view('partials/field', ['name' => 'message', 'label' => t("$f.message"), 'type' => 'textarea', 'errors' => $errors, 'old' => $old]);
          ?>
          <button class="btn btn--primary btn--lg" type="submit"><?= e(t('common.actions.request_demo')) ?></button>
        </form>
      </div>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </fieldset>
</section>
<section class="section section--alt"><div class="container grid grid--2">
  <div><?php view('partials/section-head', ['title' => t('marketing.module.how_title')]); view('partials/steps', ['items' => t_list('marketing.ednet.how')]); ?></div>
  <div>
    <?php view('partials/section-head', ['title' => t('marketing.module.outcomes_title')]); view('partials/checklist', ['items' => t_list('marketing.ednet.outcomes')]); ?>
    <h3><?= e(t('marketing.module.plans_title')) ?></h3><p><?= e(t('marketing.ednet.plans')) ?> <a href="/pricing"><?= e(t("$h.plans_link")) ?></a></p>
  </div>
</div></section>
<section class="section section--tight" aria-labelledby="h-ednet-faq"><div class="container">
  <aside class="faq-link">
    <span class="faq-link__icon" aria-hidden="true"><?= icon('help') ?></span>
    <div class="faq-link__body"><h2 class="faq-link__title" id="h-ednet-faq"><?= e(t("$h.faq_title")) ?></h2><p><?= e(t("$h.faq_text")) ?></p></div>
    <ul class="ednet-hub__faq">
      <?php foreach (['ednet' => 'main', 'parents' => 'parents', 'schools' => 'schools', 'teachers' => 'teachers'] as $topic => $key): ?>
        <li><a class="btn btn--secondary" href="/faq#<?= e($topic) ?>"><?= e(t($tabs[$key][0])) ?></a></li>
      <?php endforeach; ?>
    </ul>
  </aside>
</div></section>
<?php view('partials/cta', ['title' => t('marketing.home.cta_title'), 'text' => t('marketing.home.cta_text')]);
