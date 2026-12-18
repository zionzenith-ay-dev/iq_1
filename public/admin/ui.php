<?php
/**
 * IQSkool — design-system gallery (/admin/ui): tokens, every component, and the same learner sample in each of the
 * four age-band themes. Used for design review and by scripts/a11y-check.js (axe). Roles: admin · Step 0.5
 * Spec: docs/brand-and-design-system.md · public/assets/css/{tokens,components,dashboard,bands}.css
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/admin/ui', function (array $user): void {
    $bands = config('bands');
    $sample = function (string $suffix): void { ?>
      <h3 class="panel__title">Mathematics</h3>
      <p>Read the lesson, then practise. Score 80% or more to master the topic.</p>
      <?= svg_progress(60, '60% mastered') ?><p><small>3 of 5 topics mastered</small></p>
      <fieldset class="quiz-q"><legend>1. What is 7 × 8?</legend>
        <?php foreach (['54', '56', '63'] as $i => $o): ?><label class="check"><input type="radio" name="g-<?= e($suffix) ?>" value="<?= e($i) ?>"><span><?= e($o) ?></span></label><?php endforeach; ?>
      </fieldset>
      <p class="form-actions"><button class="btn btn--primary" type="button">Check my answers</button> <span class="chip chip--win">Mastered</span></p>
<?php }; ?>
  <section class="panel"><h2 class="panel__title">Design system</h2>
    <p class="muted">Every component in the current theme, then one learner sample in each age band. Dark mode and higher contrast follow the device setting. Spec: docs/brand-and-design-system.md.</p></section>

  <section class="panel" aria-labelledby="g-colours"><h2 class="panel__title" id="g-colours">Colour tokens</h2>
    <div class="grid grid--4">
      <?php foreach (['primary', 'primary-strong', 'accent', 'success', 'warning', 'danger', 'info', 'surface', 'studymate', 'techkids', 'examprep', 'mindgames', 'olympiad', 'ednet'] as $tok): ?>
        <div class="swatch swatch--<?= e($tok) ?>"><span class="swatch__chip" aria-hidden="true"></span><code>--c-<?= e($tok) ?></code></div>
      <?php endforeach; ?></div></section>

  <section class="panel" aria-labelledby="g-type"><h2 class="panel__title" id="g-type">Typography</h2>
    <h1>Heading 1</h1><h2>Heading 2</h2><h3>Heading 3</h3><p class="lead">Lead paragraph for introductions.</p><p>Body text. <a href="#g-type">A link</a>. <strong>Bold</strong> and <code>code</code>.</p><p class="muted">Muted helper text.</p></section>

  <section class="panel" aria-labelledby="g-buttons"><h2 class="panel__title" id="g-buttons">Buttons, chips and badges</h2>
    <p class="form-actions"><button class="btn btn--primary" type="button">Primary</button><button class="btn btn--secondary" type="button">Secondary</button><button class="btn btn--ghost" type="button">Ghost</button><button class="btn btn--primary btn--sm" type="button">Small</button><button class="btn btn--primary" type="button" disabled>Disabled</button></p>
    <p class="chips"><span class="chip">Default</span> <span class="chip chip--free">Free</span> <span class="chip chip--pro">Pro</span> <span class="chip chip--elite">Elite</span> <span class="chip chip--genius">Genius</span> <span class="chip chip--win">Passed</span> <span class="chip chip--draw">Coming soon</span> <span class="chip chip--loss">Failed</span> <span class="chip chip--platinum">Platinum</span></p>
    <p><span class="badge badge--free">Free</span> <span class="badge badge--pro">Pro</span> <span class="badge badge--elite">Elite</span> <span class="badge badge--genius">Genius</span> <span class="badge badge--muted">Muted</span></p></section>

  <section class="panel" aria-labelledby="g-alerts"><h2 class="panel__title" id="g-alerts">Alerts and callouts</h2>
    <div class="alert alert--success" role="status">Saved. Your changes are live.</div>
    <div class="alert alert--warning" role="status">Your plan ends in 3 days.</div>
    <div class="alert alert--error" role="status">That code didn't match. Try again.</div>
    <div class="callout"><h3>Worked example</h3><p>Callouts hold examples and tips.</p></div>
    <div class="callout callout--soft"><h3>Remember</h3><p>Soft callouts hold key points.</p></div></section>

  <section class="panel" aria-labelledby="g-forms"><h2 class="panel__title" id="g-forms">Form fields</h2>
    <form class="form" action="#g-forms" method="get">
      <?php view('partials/field', ['name' => 'g_name', 'label' => 'First name', 'errors' => [], 'old' => ['g_name' => 'Ada'], 'required' => true]); ?>
      <?php view('partials/field', ['name' => 'g_email', 'label' => 'Email', 'type' => 'email', 'errors' => ['g_email' => 'Enter a valid email address.'], 'old' => ['g_email' => 'ada@']]); ?>
      <?php view('partials/field', ['name' => 'g_plan', 'label' => 'Plan', 'type' => 'select', 'errors' => [], 'old' => [], 'options' => ['pro' => 'Pro', 'elite' => 'Elite']]); ?>
      <?php view('partials/field', ['name' => 'g_note', 'label' => 'Note', 'type' => 'textarea', 'errors' => [], 'old' => []]); ?>
      <p class="field__hint">Hints sit under the field they explain.</p>
    </form></section>

  <section class="panel" aria-labelledby="g-cards"><h2 class="panel__title" id="g-cards">Cards, tiles, stats and rows</h2>
    <div class="stats stats--small"><div class="stat"><p class="stat__label">Day streak</p><p class="stat__value">7 days</p></div><div class="stat"><p class="stat__label">Accuracy</p><p class="stat__value">73%</p></div></div>
    <div class="grid grid--3">
      <a class="subject-card" href="#g-cards"><span class="chips"><span class="chip chip--win">Full lessons</span></span><h3>Subject card</h3><p class="muted">Summary text.</p></a>
      <a class="nav-tile" href="#g-cards"><span class="nav-tile__icon"><?= icon('book') ?></span><span><strong>Tile</strong><small class="muted">Continue a lesson</small></span></a>
      <div class="card"><h3 class="card__title">Card</h3><p>Generic content card.</p></div>
    </div>
    <ol class="list-plain"><li class="topic-row"><span class="topic-row__num is-met"><?= icon('check') ?></span><div class="topic-row__body"><div><h3>Topic row</h3><small class="muted">Description · About 20 min</small></div><div class="topic-row__actions"><span class="chip chip--win">Mastered</span><a class="btn btn--secondary btn--sm" href="#g-cards">Lesson</a></div></div></li></ol>
    <ul class="list-plain"><li class="row-card"><span><strong>Row card</strong> · details</span><span class="chip">Status</span></li></ul></section>

  <section class="panel" aria-labelledby="g-data"><h2 class="panel__title" id="g-data">Tables, tabs and charts</h2>
    <nav class="tabs-nav" aria-label="Example tabs"><a href="#g-data" aria-current="page">Current</a><a href="#g-data">Other</a></nav>
    <table class="table"><caption class="visually-hidden">Example table</caption><thead><tr><th scope="col">Learner</th><th scope="col">Topic</th><th scope="col" class="num">Score</th></tr></thead>
      <tbody><tr><td>Tolu</td><td>Ratio</td><td class="num">100%</td></tr><tr><td>Kemi</td><td>Place value</td><td class="num">80%</td></tr></tbody></table>
    <div class="report__block"><?= svg_bar_chart([['Mon', 20], ['Tue', 35], ['Wed', 15], ['Thu', 40]], 'Minutes per day', 'min') ?></div>
    <div class="report__block"><?= svg_hbar_chart([['Mathematics', 82], ['Basic Science', 64]], 'Accuracy by subject') ?></div></section>

  <section class="panel" aria-labelledby="g-parts"><h2 class="panel__title" id="g-parts">Partials (templates/partials)</h2>
    <p class="muted">Reusable pieces: call them with <code>view('partials/&lt;name&gt;', [...])</code>. Each escapes its input and needs no inline script or style.</p>
    <?php view('partials/breadcrumbs', ['items' => [['Learn', '/learn'], ['StudyMate', '/learn/studymate'], ['Ratio']]]); ?>
    <?php view('partials/stepper', ['steps' => ['Your details', 'Choose a plan', 'Pay', 'Start learning'], 'current' => 1]); ?>
    <?php view('partials/alert', ['type' => 'info', 'title' => 'Information', 'message' => 'Alerts take a title and a message.']); ?>
    <?php view('partials/toast', ['messages' => [['type' => 'success', 'message' => 'Saved. One-time messages appear like this after a form.']]]); ?>
    <p><?php view('partials/badge', ['label' => 'Elite', 'variant' => 'elite', 'srPrefix' => 'Plan:']); ?> <?php view('partials/button', ['label' => 'Button link', 'href' => '#g-parts', 'variant' => 'secondary', 'size' => 'sm']); ?> <?php view('partials/button', ['label' => 'Button', 'type' => 'button', 'size' => 'sm']); ?></p>
    <div class="grid grid--3">
      <?php view('partials/card', ['title' => 'Card partial', 'text' => 'Title, text, eyebrow and meta.', 'eyebrow' => 'StudyMate', 'meta' => '12 topics', 'variant' => 'studymate', 'href' => '#g-parts']); ?>
      <?php view('partials/level-card', ['level' => ['code' => 'middle-school', 'name' => 'Middle school', 'classes' => 'JSS 1–3', 'min_age' => 11, 'max_age' => 14, 'summary' => 'Level card for StudyMate levels.', 'subjects' => [1, 2, 3]], 'href' => '#g-parts', 'current' => true]); ?>
      <div class="card"><?php view('partials/progress-ring', ['pct' => 72, 'label' => 'Topics mastered', 'variant' => 'success']); ?></div>
    </div>
    <?php view('partials/tabs', ['items' => [['All', '/admin/ui', 12], ['Open', '/admin/ui?tab=open', 3]], 'current' => '/admin/ui', 'label' => 'Example tabs (partial)']); ?>
    <?php view('partials/table', ['caption' => 'Table partial', 'columns' => ['name' => 'Learner', 'score' => ['Score', 'num']], 'rowHeader' => 'name', 'rows' => [['name' => 'Tolu', 'score' => '92%'], ['name' => 'Kemi', 'score' => '81%']]]); ?>
    <form class="form" action="#g-parts" method="get">
      <?php view('partials/form-field', ['name' => 'g_band', 'label' => 'Age band', 'type' => 'radio', 'options' => ['little' => '5–7', 'junior' => '8–11', 'teen' => '12–14'], 'errors' => [], 'old' => ['g_band' => 'junior'], 'inline' => true]); ?>
      <?php view('partials/form-field', ['name' => 'g_ok', 'label' => 'I agree to the terms', 'type' => 'checkbox', 'errors' => ['g_ok' => 'Tick to continue.'], 'old' => []]); ?>
    </form>
    <?php view('partials/modal', ['id' => 'g-modal', 'trigger' => 'Open a modal', 'title' => 'Modal partial', 'body' => function (): void { ?><p>Works without JavaScript; Escape and the backdrop close it when scripts run.</p><?php }]); ?>
    <?php view('partials/pagination', ['page' => 3, 'pages' => 9, 'url' => '/admin/ui#g-parts']); ?>
  </section>

  <section class="panel" aria-labelledby="g-bands"><h2 class="panel__title" id="g-bands">Age-band themes</h2>
    <p class="muted">The same sample in each band. Learners see their own band automatically.</p>
    <?php foreach ($bands as $code => $b): ?>
      <div class="band-preview band-<?= e($code) ?>" id="band-<?= e($code) ?>"><p class="eyebrow"><?= e(t('bands.names.' . $code)) ?> (<?= e(t('bands.ages', ['min' => $b['min'], 'max' => $b['max']])) ?>)</p><p class="muted"><?= e(t('bands.about.' . $code)) ?></p>
        <?php view('partials/band-theme', ['target' => '#band-' . $code]); ?>
        <?php $sample($code); ?></div>
    <?php endforeach; ?></section>
<?php });
