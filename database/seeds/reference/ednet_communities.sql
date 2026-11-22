-- IQSkool — EdNet communities
--
-- File:    database/seeds/reference/ednet_communities.sql
-- Phase:   2 · Step 2.4 EdNet workspace and connect (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-22. Idempotent (upserts by slug) — safe to re-run. Functions: includes/ednet_connect_functions.php.

INSERT INTO en_communities (id, slug, name, topic, description, region) VALUES ('d6fad579-cc1e-5fa5-b1f2-700c77c50fe2', 'maths-teachers', 'Maths teachers', 'maths', 'Share worked examples, misconceptions you''ve spotted and practice ideas for every level.', NULL)
  ON DUPLICATE KEY UPDATE name = VALUES(name), topic = VALUES(topic), description = VALUES(description), region = VALUES(region);
INSERT INTO en_communities (id, slug, name, topic, description, region) VALUES ('f54913a1-1f3b-55ed-a466-d5d6569348d8', 'english-literacy', 'English and literacy', 'english', 'Reading routines, phonics, comprehension and writing feedback that works.', NULL)
  ON DUPLICATE KEY UPDATE name = VALUES(name), topic = VALUES(topic), description = VALUES(description), region = VALUES(region);
INSERT INTO en_communities (id, slug, name, topic, description, region) VALUES ('b96c5bd3-4385-5b46-ad5e-b741ff94974d', 'science-practicals', 'Science on a budget', 'science', 'Practicals with everyday materials, safety notes and lab write-up rubrics.', NULL)
  ON DUPLICATE KEY UPDATE name = VALUES(name), topic = VALUES(topic), description = VALUES(description), region = VALUES(region);
INSERT INTO en_communities (id, slug, name, topic, description, region) VALUES ('a19082d9-64db-5263-88cf-1658fbdf9d7b', 'computing-coding', 'Computing and coding', 'computing', 'Teaching Scratch, Python and digital skills, with or without a computer lab.', NULL)
  ON DUPLICATE KEY UPDATE name = VALUES(name), topic = VALUES(topic), description = VALUES(description), region = VALUES(region);
INSERT INTO en_communities (id, slug, name, topic, description, region) VALUES ('98de8f4c-c9e1-5426-858f-e4a174556a83', 'early-years', 'Early years and primary', 'early-years', 'Play-based learning, classroom routines and first steps in reading and number.', NULL)
  ON DUPLICATE KEY UPDATE name = VALUES(name), topic = VALUES(topic), description = VALUES(description), region = VALUES(region);
INSERT INTO en_communities (id, slug, name, topic, description, region) VALUES ('8a2af074-ae04-5b7c-a2e8-1f2e1f4cb5a9', 'exam-prep-waec', 'WAEC, NECO and JAMB prep', 'exams', 'Revision plans, past-paper practice and helping candidates manage exam stress.', 'NG')
  ON DUPLICATE KEY UPDATE name = VALUES(name), topic = VALUES(topic), description = VALUES(description), region = VALUES(region);
INSERT INTO en_communities (id, slug, name, topic, description, region) VALUES ('aaa345c9-e846-5c17-b8f5-124320908ac0', 'school-leaders', 'School leaders', 'leadership', 'Timetabling, staff development, budgets and working with parents.', NULL)
  ON DUPLICATE KEY UPDATE name = VALUES(name), topic = VALUES(topic), description = VALUES(description), region = VALUES(region);
INSERT INTO en_communities (id, slug, name, topic, description, region) VALUES ('2a9503cb-7b3e-5137-af9f-d79b0d21c19f', 'inclusion-sen', 'Inclusion and special needs', 'inclusion', 'Supporting learners with additional needs in mainstream classes.', NULL)
  ON DUPLICATE KEY UPDATE name = VALUES(name), topic = VALUES(topic), description = VALUES(description), region = VALUES(region);
INSERT INTO en_communities (id, slug, name, topic, description, region) VALUES ('5b66786d-147b-5323-b3f1-2d0b065b961b', 'lagos-teachers', 'Lagos teachers', 'regional', 'Meet-ups, CPD events and local news for teachers across Lagos State.', 'NG-LA')
  ON DUPLICATE KEY UPDATE name = VALUES(name), topic = VALUES(topic), description = VALUES(description), region = VALUES(region);
