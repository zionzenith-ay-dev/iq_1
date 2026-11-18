# IQSkool — Localisation

> Owner: Lead Product Developer · Last reviewed: 2026-11-18 · Status: Current
> Purpose: languages, currencies, formats and the translation workflow. Related: `lang/` · `includes/i18n_functions.php` · [content-guide.md](./content-guide.md)

## 1. Languages

| Locale | Language | UI | Content | When |
|---|---|---|---|---|
| `en` (en-NG default) | English | ✔ | ✔ | Launch |
| `pcm` | Nigerian Pidgin | ✔ | Parent messages | Phase 2 |
| `yo` | Yoruba | ✔ | Q-Lang | Phase 2–3 |
| `ig` | Igbo | ✔ | Q-Lang | Phase 3 |
| `ha` | Hausa | ✔ | Q-Lang | Phase 3 |
| `fr` | French | ✔ | Q-Lang | Phase 3 |
| `sw` | Swahili | ✔ | Kenya pack | Phase 3+ |

## 2. Rules

- No user-facing text in code: `t('area.section.key')` with files in `lang/<locale>/<area>.php`.
- ICU-style plurals; variables named (`{child}`), never concatenated sentences.
- Band-specific copy uses `bands.php` keys (`band.little.*` …).
- Missing keys fall back to English and are logged.
- Diacritics and tone marks (Yoruba, Igbo, Hausa) are required, never stripped.

## 3. Currency, numbers and dates

| Item | Rule |
|---|---|
| Currency | Stored as minor units + ISO code; shown as `₦4,500`, `GH₵`, `KSh`, `£`, `$`, `€`; prices per currency from the price book, never converted live |
| Numbers | `intl` NumberFormatter per locale |
| Dates and times | Stored in UTC; shown in the user's time zone (default `Africa/Lagos`); `d M Y` for adults |
| Calendar | School terms per country (NG three terms); exam windows per market |

## 4. Translation workflow

```text
English key added → machine draft (self-hosted model, translate.draft) → native-speaker review → in-context check on staging → published
```

Translators work in a shared spreadsheet export of `lang/` files; a script imports approved strings. Heritage-language audio in Q-Lang is recorded by native speakers (not synthetic).

## 5. Right-to-left

Not needed for current languages; layout uses logical CSS properties so Arabic can be added later.
