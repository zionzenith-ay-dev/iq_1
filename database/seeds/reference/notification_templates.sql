-- IQSkool — Notification templates
--
-- File:    database/seeds/reference/notification_templates.sql
-- Phase:   1 · Step 1.4 Learner home, gamification, notifications (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-21. Idempotent (upserts by topic, channel and locale) — safe to re-run.
-- Messages per topic and channel in English; {placeholders} are filled by notify_template(). WhatsApp rows carry the
-- template name to register with Meta (wording must match once approved). Learner messages stay child-safe (SG-09).

INSERT INTO ntf_templates (id, topic, channel, locale, title, body, provider_template) VALUES ('6e8ead09-4e4c-52b4-80fe-f41b77d4a69b', 'renewals', 'email', 'en', 'Your {plan} plan ends on {date}', '{child}''s {plan} plan ends on {date}. Plans never renew on their own — extend it from your billing page if you''d like to keep learning going.', NULL)
  ON DUPLICATE KEY UPDATE title = VALUES(title), body = VALUES(body), provider_template = VALUES(provider_template);
INSERT INTO ntf_templates (id, topic, channel, locale, title, body, provider_template) VALUES ('c794ef2e-a128-536b-b2a7-436ca12b6223', 'renewals', 'sms', 'en', 'IQSkool plan ending', 'IQSkool: {child}''s {plan} plan ends {date}. Extend at iqskool.com/account/billing', NULL)
  ON DUPLICATE KEY UPDATE title = VALUES(title), body = VALUES(body), provider_template = VALUES(provider_template);
INSERT INTO ntf_templates (id, topic, channel, locale, title, body, provider_template) VALUES ('9b77ce31-947f-5516-bf86-dcfafe6d6cdc', 'renewals', 'whatsapp', 'en', 'Plan ending', 'Hello {name}, {child}''s IQSkool {plan} plan ends on {date}. You can extend it at https://iqskool.com/account/billing', 'iqs_plan_ending_v1')
  ON DUPLICATE KEY UPDATE title = VALUES(title), body = VALUES(body), provider_template = VALUES(provider_template);
INSERT INTO ntf_templates (id, topic, channel, locale, title, body, provider_template) VALUES ('8c96b51a-3e91-5559-8139-ec9f1e26533b', 'weekly_report', 'email', 'en', 'Your IQSkool weekly report', 'Here is what your children learned this week.', NULL)
  ON DUPLICATE KEY UPDATE title = VALUES(title), body = VALUES(body), provider_template = VALUES(provider_template);
INSERT INTO ntf_templates (id, topic, channel, locale, title, body, provider_template) VALUES ('93f5d9ea-494c-5ae9-8061-d69d572b1c99', 'weekly_report', 'whatsapp', 'en', 'Weekly report', 'Hello {name}, {child} learned for {minutes} minutes this week and mastered {mastered} topics. Full report: https://iqskool.com/parent/reports', 'iqs_weekly_report_v1')
  ON DUPLICATE KEY UPDATE title = VALUES(title), body = VALUES(body), provider_template = VALUES(provider_template);
INSERT INTO ntf_templates (id, topic, channel, locale, title, body, provider_template) VALUES ('106dd39a-d7e5-58ff-8289-bceddf5b8e73', 'tutoring', 'email', 'en', 'Tutoring session booked', '{tutor} will teach {child} on {date} at {time}.', NULL)
  ON DUPLICATE KEY UPDATE title = VALUES(title), body = VALUES(body), provider_template = VALUES(provider_template);
INSERT INTO ntf_templates (id, topic, channel, locale, title, body, provider_template) VALUES ('4577c276-2bf1-5b62-9e7c-47a0ee71f291', 'tutoring', 'sms', 'en', 'Tutoring booked', 'IQSkool: {child}''s tutoring with {tutor} is on {date} at {time}.', NULL)
  ON DUPLICATE KEY UPDATE title = VALUES(title), body = VALUES(body), provider_template = VALUES(provider_template);
INSERT INTO ntf_templates (id, topic, channel, locale, title, body, provider_template) VALUES ('9196daf4-433e-5a39-a559-68185fd83836', 'assignments', 'in_app', 'en', 'New work: {title}', 'Due {date}', NULL)
  ON DUPLICATE KEY UPDATE title = VALUES(title), body = VALUES(body), provider_template = VALUES(provider_template);
INSERT INTO ntf_templates (id, topic, channel, locale, title, body, provider_template) VALUES ('f469312e-35a8-5493-bffa-3e5e99b70c31', 'assignments', 'email', 'en', 'New work for {child}: {title}', '{child}''s teacher set new work in {class}.', NULL)
  ON DUPLICATE KEY UPDATE title = VALUES(title), body = VALUES(body), provider_template = VALUES(provider_template);
INSERT INTO ntf_templates (id, topic, channel, locale, title, body, provider_template) VALUES ('130a4963-957c-57e6-96b6-74c3612de51d', 'badges', 'in_app', 'en', 'New badge: {badge}', 'Well done! See your rewards.', NULL)
  ON DUPLICATE KEY UPDATE title = VALUES(title), body = VALUES(body), provider_template = VALUES(provider_template);
INSERT INTO ntf_templates (id, topic, channel, locale, title, body, provider_template) VALUES ('4e13498a-366a-5332-9ff7-ddfe26e35d4f', 'receipts', 'email', 'en', 'Receipt {number}', 'Thank you — we received {total}.', NULL)
  ON DUPLICATE KEY UPDATE title = VALUES(title), body = VALUES(body), provider_template = VALUES(provider_template);
INSERT INTO ntf_templates (id, topic, channel, locale, title, body, provider_template) VALUES ('48f86185-2041-5645-baa9-539b216a4007', 'receipts', 'in_app', 'en', 'Payment received', 'Receipt {number}: {total}', NULL)
  ON DUPLICATE KEY UPDATE title = VALUES(title), body = VALUES(body), provider_template = VALUES(provider_template);
INSERT INTO ntf_templates (id, topic, channel, locale, title, body, provider_template) VALUES ('d2b5bb8a-246e-5b56-b2f0-13554f0bfe47', 'security', 'email', 'en', 'New sign-in to your IQSkool account', 'We noticed a sign-in from a new device. If it wasn''t you, change your password.', NULL)
  ON DUPLICATE KEY UPDATE title = VALUES(title), body = VALUES(body), provider_template = VALUES(provider_template);
INSERT INTO ntf_templates (id, topic, channel, locale, title, body, provider_template) VALUES ('e95e599e-82de-5505-bcd0-626bd9696ec0', 'support', 'in_app', 'en', 'Reply to your request', 'The support team replied to “{subject}”.', NULL)
  ON DUPLICATE KEY UPDATE title = VALUES(title), body = VALUES(body), provider_template = VALUES(provider_template);
INSERT INTO ntf_templates (id, topic, channel, locale, title, body, provider_template) VALUES ('da9bb1ca-90a6-54a2-b9e0-35a5d8ecb0f8', 'broadcast', 'in_app', 'en', '{title}', '{body}', NULL)
  ON DUPLICATE KEY UPDATE title = VALUES(title), body = VALUES(body), provider_template = VALUES(provider_template);
