-- IQSkool — Demo TechKids project board for the demo learner (a Python quiz game)
--
-- File:    database/seeds/demo/techkids_projects.sql
-- Step:    1.3 (docs/a0_dev.md)
--
-- STATUS:  Written 2026-11-19. Idempotent (fixed UUIDs, upserts). Local and staging only.

INSERT INTO tk_projects (id, org_id, learner_id, course_slug, title, goal, status) SELECT '101fa23c-f9f6-5fa0-a794-04dc17cbae12', p.org_id, p.id, 'python', 'Python quiz game', 'A quiz that asks 10 questions and keeps score.', 'active' FROM prf_learner_profiles p WHERE p.id = '2461c84f-ba83-566a-882b-0a9db2d7a100'
  ON DUPLICATE KEY UPDATE title = VALUES(title), goal = VALUES(goal), status = 'active';
INSERT INTO tk_project_tasks (id, project_id, title, column_code, position) VALUES ('cfd04990-17ed-558c-9ef8-1d4fddb2c609', '101fa23c-f9f6-5fa0-a794-04dc17cbae12', 'Decide what the quiz will ask', 'done', 0)
  ON DUPLICATE KEY UPDATE title = VALUES(title), column_code = VALUES(column_code), position = VALUES(position);
INSERT INTO tk_project_tasks (id, project_id, title, column_code, position) VALUES ('c1984771-52cf-5bbe-b096-de96edb7ae70', '101fa23c-f9f6-5fa0-a794-04dc17cbae12', 'Write 10 questions in a list', 'done', 1)
  ON DUPLICATE KEY UPDATE title = VALUES(title), column_code = VALUES(column_code), position = VALUES(position);
INSERT INTO tk_project_tasks (id, project_id, title, column_code, position) VALUES ('c356d554-54ef-50f1-a7f1-2bea45797c12', '101fa23c-f9f6-5fa0-a794-04dc17cbae12', 'Use a loop to ask each question', 'doing', 0)
  ON DUPLICATE KEY UPDATE title = VALUES(title), column_code = VALUES(column_code), position = VALUES(position);
INSERT INTO tk_project_tasks (id, project_id, title, column_code, position) VALUES ('c3df41ef-b086-5b79-8191-c114d0bad789', '101fa23c-f9f6-5fa0-a794-04dc17cbae12', 'Keep score and print it at the end', 'todo', 0)
  ON DUPLICATE KEY UPDATE title = VALUES(title), column_code = VALUES(column_code), position = VALUES(position);
INSERT INTO tk_project_tasks (id, project_id, title, column_code, position) VALUES ('1d66efcc-398c-5d3f-b149-8d824f4c7029', '101fa23c-f9f6-5fa0-a794-04dc17cbae12', 'Let a friend play and fix what confused them', 'todo', 1)
  ON DUPLICATE KEY UPDATE title = VALUES(title), column_code = VALUES(column_code), position = VALUES(position);
