<?php
/**
 * IQSkool — Profile (/account/profile): name and country, and the password (change it, or add one after signing up with
 * a social account or phone). Roles: every signed-in adult · Step 0.8 · Spec: docs/auth-guide.md · includes/account_functions.php
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

dashboard_page('/account/profile', function (array $user): void {
    if (!empty($user['is_child'])) {
        echo '<section class="panel"><p>' . e(t('account.child_note')) . '</p></section>';
        return;
    }
    view('partials/school-invitations', ['user' => $user]);
    $a = account_get($user['id']);
    [$pe, $po] = form_state('account-profile');
    [$we] = form_state('account-password'); ?>
  <section class="panel" aria-labelledby="ac-profile"><h2 class="panel__title" id="ac-profile"><?= e(t('account.profile_title')) ?></h2><p class="muted"><?= e(t('account.profile_lead')) ?></p>
    <form class="form" method="post" action="/handlers/account-profile-save"><?= csrf_field() ?>
      <?php view('partials/field', ['name' => 'display_name', 'label' => t('account.display_name'), 'errors' => $pe, 'old' => $po + ['display_name' => $a['display_name']], 'required' => true]); ?>
      <?php view('partials/field', ['name' => 'country', 'label' => t('account.country'), 'type' => 'select', 'errors' => $pe, 'old' => $po + ['country' => $a['country'] ?: 'NG'], 'options' => ACCOUNT_COUNTRIES]); ?>
      <p><strong><?= e(t('account.email')) ?>:</strong> <?= e($a['email']) ?> <small class="muted"><?= e(t('account.email_note')) ?></small></p>
      <div class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('account.save')) ?></button></div>
    </form></section>
  <section class="panel" aria-labelledby="ac-password"><h2 class="panel__title" id="ac-password"><?= e(t('account.password_title')) ?></h2>
    <p class="muted"><?= e(t((int) $a['has_password'] === 1 ? 'account.password_lead' : 'account.password_none')) ?></p>
    <form class="form" method="post" action="/handlers/account-password-change"><?= csrf_field() ?>
      <?php if ((int) $a['has_password'] === 1): view('partials/field', ['name' => 'current_password', 'label' => t('account.current_password'), 'type' => 'password', 'errors' => $we, 'old' => [], 'required' => true, 'autocomplete' => 'current-password']); endif; ?>
      <?php view('partials/field', ['name' => 'new_password', 'label' => t('account.new_password'), 'type' => 'password', 'errors' => $we, 'old' => [], 'required' => true, 'hint' => t('account.password_hint'), 'autocomplete' => 'new-password']); ?>
      <?php view('partials/field', ['name' => 'confirm_password', 'label' => t('account.confirm_password'), 'type' => 'password', 'errors' => $we, 'old' => [], 'required' => true, 'autocomplete' => 'new-password']); ?>
      <div class="form-actions"><button class="btn btn--primary" type="submit"><?= e(t('account.change_password')) ?></button></div>
    </form></section>
<?php });
