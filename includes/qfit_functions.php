<?php
/**
 * IQSkool — Q-fit Academy: club locations, the media library (local sample photos, Facebook, YouTube), the Event Hub
 * (qf_events: upcoming and archive) and club registrations (qf_registrations) from /q-fit-academy/register.
 * Pages: public/q-fit-academy/{index,media,events,register}.php · Handler: public/handlers/qfit-register.php
 * Settings: config/qfit.php · Tables: migrations 241–242 · Spec: docs/DATABASE.md §5.16
 */
declare(strict_types=1);

/** The two club sites: code => ['name', 'area']. */
function qfit_locations(): array
{
    return (array) config('qfit.locations');
}

/** The media library: local sample photos (with their public URL), Facebook links and YouTube videos. */
function qfit_media(): array
{
    $photos = array_map(static fn (array $p): array => $p + ['src' => '/assets/img/qfit/' . $p['file']], (array) config('qfit.photos'));
    $videos = array_map(static fn (string $id): array => ['id' => $id, 'url' => 'https://www.youtube.com/watch?v=' . $id,
        'thumb' => 'https://i.ytimg.com/vi/' . $id . '/hqdefault.jpg'], (array) config('qfit.youtube_videos'));
    return ['photos' => $photos, 'videos' => $videos, 'facebook_url' => (string) config('qfit.facebook_url'),
            'facebook_albums' => (array) config('qfit.facebook_albums'), 'youtube_url' => (string) config('qfit.youtube_url')];
}

/** Published events: 'upcoming' (not yet ended, soonest first) or 'archive' (already ended, newest first). */
function qf_events(string $when = 'upcoming', int $limit = 20): array
{
    $limit = max(1, min(100, $limit));
    if ($when === 'archive') {
        return db_all("SELECT id, title, summary, programme, location, starts_at, ends_at, photo_url, facebook_url, youtube_id
            FROM qf_events WHERE status = 'published' AND COALESCE(ends_at, starts_at) < NOW() ORDER BY starts_at DESC LIMIT $limit");   // sql: fixed fragment
    }
    return db_all("SELECT id, title, summary, programme, location, starts_at, ends_at, photo_url, facebook_url, youtube_id
        FROM qf_events WHERE status = 'published' AND COALESCE(ends_at, starts_at) >= NOW() ORDER BY starts_at LIMIT $limit");   // sql: fixed fragment
}

/** Event Hub data for a page; empty lists when the database is down. */
function qf_events_safe(string $when = 'upcoming', int $limit = 20): array
{
    return site_safe(static fn (): array => qf_events($when, $limit), []);
}

/** A short human reference: QF-7K3M9P / TB-… (no 0/O/1/I so it reads clearly over the phone). */
function qf_reference(string $prefix): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $out = '';
    for ($i = 0; $i < 6; $i++) {
        $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $prefix . '-' . $out;
}

/**
 * Check a registration form. Returns [clean data, errors]. The child must be aged min_age–max_age (config/qfit.php)
 * on the day of registration, and the guardian must give consent.
 * @return array{0:array,1:array<string,string>}
 */
function qf_registration_validate(array $input): array
{
    [$data, $errors] = validate($input, [
        'location' => 'required|in:' . implode(',', array_keys(qfit_locations())), 'programme' => 'required|in:chess,taekwondo,both',
        'child_name' => 'required|min:2|max:120', 'child_dob' => 'required|max:10', 'experience' => 'required|in:none,some,competes',
        'guardian_name' => 'required|min:2|max:120', 'guardian_email' => 'required|email|max:254', 'guardian_phone' => 'required|phone|max:30',
        'preferred_days' => 'in:weekdays,saturday,sunday,any', 'notes' => 'max:1000',
    ]);
    if (!isset($errors['child_dob'])) {
        $dob = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $data['child_dob']);
        $age = $dob ? $dob->diff(new DateTimeImmutable('today'))->y : -1;
        if (!$dob || $dob->format('Y-m-d') !== $data['child_dob'] || $dob > new DateTimeImmutable('today')) {
            $errors['child_dob'] = t('marketing.qfit.register.errors.dob');
        } elseif ($age < (int) config('qfit.min_age') || $age > (int) config('qfit.max_age')) {
            $errors['child_dob'] = t('marketing.qfit.register.errors.age', ['min' => (string) config('qfit.min_age'), 'max' => (string) config('qfit.max_age')]);
        }
    }
    if (($input['consent'] ?? '') !== '1') {
        $errors['consent'] = t('marketing.qfit.register.errors.consent');
    }
    return [$data, $errors];
}

/** Store a checked registration; returns its reference. */
function qf_registration_create(array $data): string
{
    $ref = qf_reference('QF');
    db_exec('INSERT INTO qf_registrations (id, reference, location, programme, child_name, child_dob, experience, guardian_name,
        guardian_email, guardian_phone, preferred_days, notes, consent_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW(3))', [
        uuid7(), $ref, $data['location'], $data['programme'], $data['child_name'], $data['child_dob'], $data['experience'],
        $data['guardian_name'], mb_strtolower((string) $data['guardian_email']), $data['guardian_phone'], (string) ($data['preferred_days'] ?? ''),
        (string) ($data['notes'] ?? ''),
    ]);
    return $ref;
}
