-- IQSkool — TechKids skill tracks (the client's 24), their courses, and each course's photo
--
-- File:    database/seeds/reference/tk_tracks.sql
-- Step:    1.3 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-12-14. Idempotent (upserts) — safe to re-run. Must match config/techkids_tracks.php
--          (tests/Unit/TechkidsTracksSeedTest.php checks this). photo_url is the self-hosted copy made by
--          scripts/fetch-course-images.php. Load with: php scripts/db-seed.php

INSERT INTO tk_tracks (code, title, photo_url, status, sort_order) VALUES ('ic3', 'Computer Literacy (IC3)', '/assets/img/courses/ic3.jpg', 'live', 10)
  ON DUPLICATE KEY UPDATE title = VALUES(title), photo_url = VALUES(photo_url), status = VALUES(status), sort_order = VALUES(sort_order);
INSERT INTO tk_tracks (code, title, photo_url, status, sort_order) VALUES ('microsoft', 'Microsoft Office (MOS and MOE prep)', '/assets/img/courses/microsoft.jpg', 'live', 20)
  ON DUPLICATE KEY UPDATE title = VALUES(title), photo_url = VALUES(photo_url), status = VALUES(status), sort_order = VALUES(sort_order);
INSERT INTO tk_tracks (code, title, photo_url, status, sort_order) VALUES ('scratch', 'Scratch and block coding', '/assets/img/courses/scratch.jpg', 'live', 30)
  ON DUPLICATE KEY UPDATE title = VALUES(title), photo_url = VALUES(photo_url), status = VALUES(status), sort_order = VALUES(sort_order);
INSERT INTO tk_tracks (code, title, photo_url, status, sort_order) VALUES ('python', 'Coding: Python, PyGame and Roblox', '/assets/img/courses/python.jpg', 'live', 40)
  ON DUPLICATE KEY UPDATE title = VALUES(title), photo_url = VALUES(photo_url), status = VALUES(status), sort_order = VALUES(sort_order);
INSERT INTO tk_tracks (code, title, photo_url, status, sort_order) VALUES ('mobile-apps', 'Mobile App Design', '/assets/img/courses/mobile-apps.jpg', 'live', 50)
  ON DUPLICATE KEY UPDATE title = VALUES(title), photo_url = VALUES(photo_url), status = VALUES(status), sort_order = VALUES(sort_order);
INSERT INTO tk_tracks (code, title, photo_url, status, sort_order) VALUES ('web-design', 'Web Design', '/assets/img/courses/web-design.jpg', 'live', 60)
  ON DUPLICATE KEY UPDATE title = VALUES(title), photo_url = VALUES(photo_url), status = VALUES(status), sort_order = VALUES(sort_order);
INSERT INTO tk_tracks (code, title, photo_url, status, sort_order) VALUES ('ui-ux', 'UI/UX Design', '/assets/img/courses/ui-ux.jpg', 'live', 70)
  ON DUPLICATE KEY UPDATE title = VALUES(title), photo_url = VALUES(photo_url), status = VALUES(status), sort_order = VALUES(sort_order);
INSERT INTO tk_tracks (code, title, photo_url, status, sort_order) VALUES ('full-stack', 'Web Scripting (full stack)', '/assets/img/courses/full-stack.jpg', 'coming', 80)
  ON DUPLICATE KEY UPDATE title = VALUES(title), photo_url = VALUES(photo_url), status = VALUES(status), sort_order = VALUES(sort_order);
INSERT INTO tk_tracks (code, title, photo_url, status, sort_order) VALUES ('cloud', 'Cloud Engineering', '/assets/img/courses/cloud.jpg', 'live', 90)
  ON DUPLICATE KEY UPDATE title = VALUES(title), photo_url = VALUES(photo_url), status = VALUES(status), sort_order = VALUES(sort_order);
INSERT INTO tk_tracks (code, title, photo_url, status, sort_order) VALUES ('web3', 'Web3 Engineering', '/assets/img/courses/web3.jpg', 'live', 100)
  ON DUPLICATE KEY UPDATE title = VALUES(title), photo_url = VALUES(photo_url), status = VALUES(status), sort_order = VALUES(sort_order);
INSERT INTO tk_tracks (code, title, photo_url, status, sort_order) VALUES ('software-engineering', 'Software Engineering (DevOps, testing and QA)', '/assets/img/courses/software-engineering.jpg', 'live', 110)
  ON DUPLICATE KEY UPDATE title = VALUES(title), photo_url = VALUES(photo_url), status = VALUES(status), sort_order = VALUES(sort_order);
INSERT INTO tk_tracks (code, title, photo_url, status, sort_order) VALUES ('graphics', 'Graphics Design', '/assets/img/courses/graphics.jpg', 'live', 120)
  ON DUPLICATE KEY UPDATE title = VALUES(title), photo_url = VALUES(photo_url), status = VALUES(status), sort_order = VALUES(sort_order);
INSERT INTO tk_tracks (code, title, photo_url, status, sort_order) VALUES ('media', 'Media Production (photography and video)', '/assets/img/courses/media.jpg', 'live', 130)
  ON DUPLICATE KEY UPDATE title = VALUES(title), photo_url = VALUES(photo_url), status = VALUES(status), sort_order = VALUES(sort_order);
INSERT INTO tk_tracks (code, title, photo_url, status, sort_order) VALUES ('cad', 'CAD (computer-aided design)', '/assets/img/courses/cad.jpg', 'coming', 140)
  ON DUPLICATE KEY UPDATE title = VALUES(title), photo_url = VALUES(photo_url), status = VALUES(status), sort_order = VALUES(sort_order);
INSERT INTO tk_tracks (code, title, photo_url, status, sort_order) VALUES ('no-code', 'No-Code Building', '/assets/img/courses/no-code.jpg', 'coming', 150)
  ON DUPLICATE KEY UPDATE title = VALUES(title), photo_url = VALUES(photo_url), status = VALUES(status), sort_order = VALUES(sort_order);
INSERT INTO tk_tracks (code, title, photo_url, status, sort_order) VALUES ('digital-marketing', 'Digital Marketing and Content Writing', '/assets/img/courses/digital-marketing.jpg', 'live', 160)
  ON DUPLICATE KEY UPDATE title = VALUES(title), photo_url = VALUES(photo_url), status = VALUES(status), sort_order = VALUES(sort_order);
INSERT INTO tk_tracks (code, title, photo_url, status, sort_order) VALUES ('data', 'Data Analysis, Data Engineering and BI', '/assets/img/courses/data.jpg', 'live', 170)
  ON DUPLICATE KEY UPDATE title = VALUES(title), photo_url = VALUES(photo_url), status = VALUES(status), sort_order = VALUES(sort_order);
INSERT INTO tk_tracks (code, title, photo_url, status, sort_order) VALUES ('ai-data-science', 'AI, Machine Learning and Data Science', '/assets/img/courses/ai-data-science.jpg', 'live', 180)
  ON DUPLICATE KEY UPDATE title = VALUES(title), photo_url = VALUES(photo_url), status = VALUES(status), sort_order = VALUES(sort_order);
INSERT INTO tk_tracks (code, title, photo_url, status, sort_order) VALUES ('sysadmin', 'System Administration', '/assets/img/courses/sysadmin.jpg', 'live', 190)
  ON DUPLICATE KEY UPDATE title = VALUES(title), photo_url = VALUES(photo_url), status = VALUES(status), sort_order = VALUES(sort_order);
INSERT INTO tk_tracks (code, title, photo_url, status, sort_order) VALUES ('hardware', 'Hardware Engineering', '/assets/img/courses/hardware.jpg', 'coming', 200)
  ON DUPLICATE KEY UPDATE title = VALUES(title), photo_url = VALUES(photo_url), status = VALUES(status), sort_order = VALUES(sort_order);
INSERT INTO tk_tracks (code, title, photo_url, status, sort_order) VALUES ('robotics', 'Robotics and IoT', '/assets/img/courses/robotics.jpg', 'live', 210)
  ON DUPLICATE KEY UPDATE title = VALUES(title), photo_url = VALUES(photo_url), status = VALUES(status), sort_order = VALUES(sort_order);
INSERT INTO tk_tracks (code, title, photo_url, status, sort_order) VALUES ('networking', 'Networking', '/assets/img/courses/networking.jpg', 'live', 220)
  ON DUPLICATE KEY UPDATE title = VALUES(title), photo_url = VALUES(photo_url), status = VALUES(status), sort_order = VALUES(sort_order);
INSERT INTO tk_tracks (code, title, photo_url, status, sort_order) VALUES ('cybersecurity', 'Cyber Security', '/assets/img/courses/cybersecurity.jpg', 'live', 230)
  ON DUPLICATE KEY UPDATE title = VALUES(title), photo_url = VALUES(photo_url), status = VALUES(status), sort_order = VALUES(sort_order);
INSERT INTO tk_tracks (code, title, photo_url, status, sort_order) VALUES ('informatics', 'Informatics (business, education, GIS, bio, finance, health)', '/assets/img/courses/informatics.jpg', 'coming', 240)
  ON DUPLICATE KEY UPDATE title = VALUES(title), photo_url = VALUES(photo_url), status = VALUES(status), sort_order = VALUES(sort_order);

-- Courses in each track
INSERT INTO tk_track_courses (track_code, course_slug, sort_order) VALUES ('ic3', 'computer-literacy', 10)
  ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);
INSERT INTO tk_track_courses (track_code, course_slug, sort_order) VALUES ('microsoft', 'computer-literacy', 10)
  ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);
INSERT INTO tk_track_courses (track_code, course_slug, sort_order) VALUES ('scratch', 'scratch', 10)
  ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);
INSERT INTO tk_track_courses (track_code, course_slug, sort_order) VALUES ('python', 'python', 10)
  ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);
INSERT INTO tk_track_courses (track_code, course_slug, sort_order) VALUES ('python', 'game-development', 20)
  ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);
INSERT INTO tk_track_courses (track_code, course_slug, sort_order) VALUES ('mobile-apps', 'mobile-app-development', 10)
  ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);
INSERT INTO tk_track_courses (track_code, course_slug, sort_order) VALUES ('web-design', 'web-design', 10)
  ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);
INSERT INTO tk_track_courses (track_code, course_slug, sort_order) VALUES ('ui-ux', 'app-design', 10)
  ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);
INSERT INTO tk_track_courses (track_code, course_slug, sort_order) VALUES ('cloud', 'cloud-computing', 10)
  ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);
INSERT INTO tk_track_courses (track_code, course_slug, sort_order) VALUES ('web3', 'web3', 10)
  ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);
INSERT INTO tk_track_courses (track_code, course_slug, sort_order) VALUES ('software-engineering', 'java', 10)
  ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);
INSERT INTO tk_track_courses (track_code, course_slug, sort_order) VALUES ('graphics', 'graphics-design', 10)
  ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);
INSERT INTO tk_track_courses (track_code, course_slug, sort_order) VALUES ('media', 'media-production', 10)
  ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);
INSERT INTO tk_track_courses (track_code, course_slug, sort_order) VALUES ('digital-marketing', 'digital-marketing', 10)
  ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);
INSERT INTO tk_track_courses (track_code, course_slug, sort_order) VALUES ('digital-marketing', 'business-development', 20)
  ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);
INSERT INTO tk_track_courses (track_code, course_slug, sort_order) VALUES ('digital-marketing', 'project-management', 30)
  ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);
INSERT INTO tk_track_courses (track_code, course_slug, sort_order) VALUES ('data', 'data-analysis', 10)
  ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);
INSERT INTO tk_track_courses (track_code, course_slug, sort_order) VALUES ('data', 'business-intelligence', 20)
  ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);
INSERT INTO tk_track_courses (track_code, course_slug, sort_order) VALUES ('ai-data-science', 'data-science', 10)
  ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);
INSERT INTO tk_track_courses (track_code, course_slug, sort_order) VALUES ('ai-data-science', 'ai-engineering', 20)
  ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);
INSERT INTO tk_track_courses (track_code, course_slug, sort_order) VALUES ('sysadmin', 'sysadmin', 10)
  ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);
INSERT INTO tk_track_courses (track_code, course_slug, sort_order) VALUES ('robotics', 'iot-and-robotics', 10)
  ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);
INSERT INTO tk_track_courses (track_code, course_slug, sort_order) VALUES ('networking', 'networking', 10)
  ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);
INSERT INTO tk_track_courses (track_code, course_slug, sort_order) VALUES ('cybersecurity', 'cybersecurity', 10)
  ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);

-- Course photos: the first track that lists the course (TECHKIDS_COURSE_PHOTOS overrides)
UPDATE tk_courses SET photo_url = '/assets/img/courses/ai-data-science.jpg' WHERE slug = 'ai-engineering';
UPDATE tk_courses SET photo_url = '/assets/img/courses/ui-ux.jpg' WHERE slug = 'app-design';
UPDATE tk_courses SET photo_url = '/assets/img/courses/digital-marketing.jpg' WHERE slug = 'business-development';
UPDATE tk_courses SET photo_url = '/assets/img/courses/data.jpg' WHERE slug = 'business-intelligence';
UPDATE tk_courses SET photo_url = '/assets/img/courses/cloud.jpg' WHERE slug = 'cloud-computing';
UPDATE tk_courses SET photo_url = '/assets/img/courses/ic3.jpg' WHERE slug = 'computer-literacy';
UPDATE tk_courses SET photo_url = '/assets/img/courses/cybersecurity.jpg' WHERE slug = 'cybersecurity';
UPDATE tk_courses SET photo_url = '/assets/img/courses/data.jpg' WHERE slug = 'data-analysis';
UPDATE tk_courses SET photo_url = '/assets/img/courses/ai-data-science.jpg' WHERE slug = 'data-science';
UPDATE tk_courses SET photo_url = '/assets/img/courses/digital-marketing.jpg' WHERE slug = 'digital-marketing';
UPDATE tk_courses SET photo_url = '/assets/img/courses/networking.jpg' WHERE slug = 'game-development';
UPDATE tk_courses SET photo_url = '/assets/img/courses/graphics.jpg' WHERE slug = 'graphics-design';
UPDATE tk_courses SET photo_url = '/assets/img/courses/robotics.jpg' WHERE slug = 'iot-and-robotics';
UPDATE tk_courses SET photo_url = '/assets/img/courses/software-engineering.jpg' WHERE slug = 'java';
UPDATE tk_courses SET photo_url = '/assets/img/courses/media.jpg' WHERE slug = 'media-production';
UPDATE tk_courses SET photo_url = '/assets/img/courses/mobile-apps.jpg' WHERE slug = 'mobile-app-development';
UPDATE tk_courses SET photo_url = '/assets/img/courses/networking.jpg' WHERE slug = 'networking';
UPDATE tk_courses SET photo_url = '/assets/img/courses/digital-marketing.jpg' WHERE slug = 'project-management';
UPDATE tk_courses SET photo_url = '/assets/img/courses/python.jpg' WHERE slug = 'python';
UPDATE tk_courses SET photo_url = '/assets/img/courses/scratch.jpg' WHERE slug = 'scratch';
UPDATE tk_courses SET photo_url = '/assets/img/courses/sysadmin.jpg' WHERE slug = 'sysadmin';
UPDATE tk_courses SET photo_url = '/assets/img/courses/web-design.jpg' WHERE slug = 'web-design';
UPDATE tk_courses SET photo_url = '/assets/img/courses/web3.jpg' WHERE slug = 'web3';
