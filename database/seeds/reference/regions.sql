-- IQSkool — Price-book regions (Nigeria active; others open when prices are decided, D-02)
--
-- File:    database/seeds/reference/regions.sql
-- Step:    0.4 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-18. Idempotent (upserts with fixed UUIDs) — safe to re-run.
-- Load with: php scripts/db-seed.php

-- VAT rates for inactive regions are set when each market opens (tax advice per country).
INSERT INTO cat_regions (code, name, currency, vat_bps, active) VALUES ('NG', 'Nigeria', 'NGN', 750, 1)
  ON DUPLICATE KEY UPDATE name = VALUES(name), currency = VALUES(currency), vat_bps = VALUES(vat_bps), active = VALUES(active);
INSERT INTO cat_regions (code, name, currency, vat_bps, active) VALUES ('GH', 'Ghana', 'GHS', 0, 0)
  ON DUPLICATE KEY UPDATE name = VALUES(name), currency = VALUES(currency), vat_bps = VALUES(vat_bps), active = VALUES(active);
INSERT INTO cat_regions (code, name, currency, vat_bps, active) VALUES ('KE', 'Kenya', 'KES', 0, 0)
  ON DUPLICATE KEY UPDATE name = VALUES(name), currency = VALUES(currency), vat_bps = VALUES(vat_bps), active = VALUES(active);
INSERT INTO cat_regions (code, name, currency, vat_bps, active) VALUES ('UK', 'United Kingdom', 'GBP', 0, 0)
  ON DUPLICATE KEY UPDATE name = VALUES(name), currency = VALUES(currency), vat_bps = VALUES(vat_bps), active = VALUES(active);
INSERT INTO cat_regions (code, name, currency, vat_bps, active) VALUES ('US', 'United States', 'USD', 0, 0)
  ON DUPLICATE KEY UPDATE name = VALUES(name), currency = VALUES(currency), vat_bps = VALUES(vat_bps), active = VALUES(active);
INSERT INTO cat_regions (code, name, currency, vat_bps, active) VALUES ('EU', 'European Union', 'EUR', 0, 0)
  ON DUPLICATE KEY UPDATE name = VALUES(name), currency = VALUES(currency), vat_bps = VALUES(vat_bps), active = VALUES(active);
INSERT INTO cat_regions (code, name, currency, vat_bps, active) VALUES ('CA', 'Canada', 'CAD', 0, 0)
  ON DUPLICATE KEY UPDATE name = VALUES(name), currency = VALUES(currency), vat_bps = VALUES(vat_bps), active = VALUES(active);
INSERT INTO cat_regions (code, name, currency, vat_bps, active) VALUES ('EG', 'Egypt', 'EGP', 0, 0)
  ON DUPLICATE KEY UPDATE name = VALUES(name), currency = VALUES(currency), vat_bps = VALUES(vat_bps), active = VALUES(active);
