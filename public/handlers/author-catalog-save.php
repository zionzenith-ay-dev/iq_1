<?php
/**
 * IQSkool — POST /handlers/author-catalog-save: TechKids course details (kind=course), eBook drafts and submission
 * (kind=ebook, action=save|submit), EdNet course drafts (kind=ednet). Roles: author · Steps 1.3, 2.4, 2.7
 */
declare(strict_types=1);

require __DIR__ . '/../../includes/bootstrap.php';

require_post();
$user = require_role('author');
$kind = (string) ($_POST['kind'] ?? '');
if ($kind === 'course') {
    $slug = (string) ($_POST['slug'] ?? '');
    $r = author_tk_course_save($user, $slug, $_POST);
    if (!$r['ok']) {
        form_fail('author-course', $r['errors'], $_POST, '/author/courses?edit=' . rawurlencode($slug));
    }
    flash('success', t('author.saved'));
    redirect('/author/courses');
}
if ($kind === 'ebook') {
    $id = ($_POST['id'] ?? '') !== '' ? (string) $_POST['id'] : null;
    if (($_POST['action'] ?? '') === 'submit' && $id !== null) {
        flash(author_ebook_submit($user, $id) ? 'success' : 'error', t('author.ebook_submitted'));
        redirect('/author/ebooks');
    }
    $r = author_ebook_save($user, $_POST, $id);
    if (!$r['ok']) {
        form_fail('author-ebook', $r['errors'], $_POST, '/author/ebooks?' . ($id ? 'edit=' . rawurlencode($id) : 'new=1'));
    }
    flash('success', t('author.saved'));
    redirect('/author/ebooks');
}
if ($kind === 'ednet') {
    $slug = ($_POST['existing'] ?? '') !== '' ? (string) $_POST['existing'] : null;
    $r = author_ednet_save($user, $_POST, $slug);
    if (!$r['ok']) {
        form_fail('author-ednet', $r['errors'], $_POST, '/author/ednet?' . ($slug ? 'edit=' . rawurlencode($slug) : 'new=1'));
    }
    flash('success', t('author.saved'));
    redirect('/author/ednet');
}
redirect('/author');
