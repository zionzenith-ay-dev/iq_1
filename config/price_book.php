<?php
/**
 * IQSkool — built-in copy of the NGN price book (database/seeds/reference/price_book.sql), used only when the
 * database cannot be read (not yet installed, not seeded, or down) so the pricing cards never disappear.
 * The database stays the source of truth: checkout always reads cat_prices. tests/Unit/PriceBookFallbackTest.php
 * fails if this copy and the seed drift apart.
 *
 * Amounts are in kobo. Monthly plans sell for 3 months (3 × monthly), 6 months (−10%) and 12 months (−20%);
 * seat.school is priced per learner per year; plan.super has one 12-month price ('annual').
 */
declare(strict_types=1);

return [
    'region' => 'NG',
    'currency' => 'NGN',
    'terms' => [1 => 0, 3 => 0, 6 => 1000, 12 => 2000],   // months => discount in basis points
    'products' => [
        ['code' => 'plan.free', 'kind' => 'plan', 'tier' => 'free', 'name' => 'Free', 'unit' => 'learner', 'monthly' => 0, 'min' => null, 'max' => null],
        ['code' => 'plan.pro', 'kind' => 'plan', 'tier' => 'pro', 'name' => 'Pro', 'unit' => 'learner', 'monthly' => 450000, 'min' => null, 'max' => null],
        ['code' => 'plan.elite', 'kind' => 'plan', 'tier' => 'elite', 'name' => 'Elite', 'unit' => 'learner', 'monthly' => 650000, 'min' => null, 'max' => null],
        ['code' => 'plan.genius', 'kind' => 'plan', 'tier' => 'genius', 'name' => 'Genius', 'unit' => 'learner', 'monthly' => 900000, 'min' => null, 'max' => null],
        ['code' => 'bulk.family', 'kind' => 'bulk_plan', 'tier' => 'pro', 'name' => 'Family', 'unit' => 'account', 'monthly' => 750000, 'min' => 2, 'max' => 2],
        ['code' => 'bulk.family_plus', 'kind' => 'bulk_plan', 'tier' => 'pro', 'name' => 'Family Plus', 'unit' => 'account', 'monthly' => 1250000, 'min' => 3, 'max' => 5],
        ['code' => 'bulk.teacher_pro', 'kind' => 'bulk_plan', 'tier' => null, 'name' => 'Teacher Pro', 'unit' => 'educator', 'monthly' => 500000, 'min' => null, 'max' => null],
        ['code' => 'seat.school', 'kind' => 'seat_license', 'tier' => null, 'name' => 'School', 'unit' => 'learner', 'yearly' => 350000, 'min' => null, 'max' => null],
        // PL-083: Super, annual only — one 12-month price ($250 at 1,397 naira per dollar), every StudyMate class category.
        ['code' => 'plan.super', 'kind' => 'plan', 'tier' => 'genius', 'name' => 'Super', 'unit' => 'learner', 'annual' => 34925000, 'min' => null, 'max' => null],
    ],
];
