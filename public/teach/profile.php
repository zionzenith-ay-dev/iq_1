<?php
/**
 * IQSkool — educator profile (/teach/profile): headline, bio, subjects, levels, years teaching, who can see it, and
 * whether you offer mentoring. Posts to /handlers/educator-profile-save. Roles: teacher · Step 2.4
 * Spec: includes/ednet_connect_functions.php connect_profile_save()
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/teach/profile', function (array $user): void {
    $p = connect_profile($user['id']);
    [$errors, $old] = form_state('educator-profile');
    $v = $old !== [] ? $old : ['headline' => $p['headline'], 'bio' => $p['bio'], 'subjects' => implode(', ', $p['subjects']), 'levels' => $p['levels'],
        'state_region' => $p['state_region'], 'years_teaching' => $p['years_teaching'], 'visibility' => $p['visibility'], 'mentor_available' => $p['mentor_available'] ? '1' : ''];
    $levels = array_intersect_key(array_column(curriculum_levels(), 'name', 'code'), array_flip(CONNECT_LEVELS));
    $vis = ['private' => t('teach.pf_vis_private'), 'network' => t('teach.pf_vis_network'), 'public' => t('teach.pf_vis_public')]; ?>
  <section class="panel"><h2 class="panel__title"><?= e(t('teach.pf_title')) ?></h2><p class="muted"><?= e(t('teach.pf_lead')) ?></p>
    <p><span class="chip"><?= e(t('teach.pf_verification_' . $p['verification'])) ?></span></p>
    <form class="form" method="post" action="/handlers/educator-profile-save" novalidate><?= csrf_field() ?>
      <?php view('partials/field', ['name' => 'headline', 'label' => t('teach.pf_headline'), 'errors' => $errors, 'old' => $v, 'hint' => t('teach.pf_headline_hint')]); ?>
      <?php view('partials/field', ['name' => 'bio', 'label' => t('teach.pf_bio'), 'type' => 'textarea', 'errors' => $errors, 'old' => $v]); ?>
      <div class="grid grid--2">
        <?php view('partials/field', ['name' => 'subjects', 'label' => t('teach.pf_subjects'), 'errors' => $errors, 'old' => $v, 'hint' => t('teach.pf_subjects_hint')]); ?>
        <?php view('partials/field', ['name' => 'years_teaching', 'label' => t('teach.pf_years'), 'type' => 'number', 'errors' => $errors, 'old' => $v]); ?>
        <?php view('partials/field', ['name' => 'state_region', 'label' => t('teach.pf_region'), 'errors' => $errors, 'old' => $v]); ?>
        <?php view('partials/field', ['name' => 'visibility', 'label' => t('teach.pf_visibility'), 'type' => 'select', 'options' => $vis, 'errors' => $errors, 'old' => $v]); ?>
      </div>
      <?php view('partials/form-field', ['name' => 'levels', 'label' => t('teach.pf_levels'), 'type' => 'checkboxes', 'options' => $levels, 'errors' => $errors, 'old' => $v, 'inline' => true]); ?>
      <?php view('partials/form-field', ['name' => 'mentor_available', 'label' => t('teach.pf_mentor'), 'type' => 'checkbox', 'errors' => $errors, 'old' => $v, 'hint' => t('teach.pf_mentor_hint')]); ?>
      <p class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('teach.pf_save')) ?></button>
        <a class="btn btn--ghost" href="/teach/mentoring"><?= e(t('teach.mt_title')) ?></a></p>
    </form></section>
<?php });
