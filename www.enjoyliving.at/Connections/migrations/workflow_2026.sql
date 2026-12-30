-- Workflow execution, visitor account columns, customer requests.
-- Safe to run once on the enjoyliving database.

ALTER TABLE visitor_credentials
  MODIFY password VARCHAR(255) NULL,
  MODIFY password_reset_hash VARCHAR(64) NULL,
  ADD COLUMN password_reset_expires DATETIME NULL,
  ADD COLUMN remember_selector CHAR(16) NULL,
  ADD COLUMN remember_hash CHAR(64) NULL,
  ADD COLUMN remember_expires DATETIME NULL;

ALTER TABLE wfl_workflows_templates
  ADD COLUMN customer_start TINYINT NOT NULL DEFAULT 0;

ALTER TABLE wfl_tasks_templates
  CONVERT TO CHARACTER SET utf8 COLLATE utf8_unicode_ci,
  MODIFY money_value DECIMAL(10,2) NOT NULL DEFAULT 0,
  ADD COLUMN ja_label VARCHAR(80) NOT NULL DEFAULT 'Ja',
  ADD COLUMN nein_label VARCHAR(80) NOT NULL DEFAULT 'Nein';

CREATE TABLE IF NOT EXISTS wfl_transitions (
  id INT NOT NULL AUTO_INCREMENT,
  wfl_id INT NOT NULL,
  from_task_id INT NOT NULL,
  outcome VARCHAR(40) NOT NULL,
  to_task_id INT NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY from_outcome (from_task_id, outcome),
  KEY wfl_id (wfl_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

INSERT INTO wfl_transitions (wfl_id, from_task_id, outcome, to_task_id)
SELECT wfl_id, id, 'weiter', next_task_id
FROM wfl_tasks_templates
WHERE task_type IN ('Start', 'Aktion') AND next_task_id > 0
ON DUPLICATE KEY UPDATE to_task_id = VALUES(to_task_id);

INSERT INTO wfl_transitions (wfl_id, from_task_id, outcome, to_task_id)
SELECT wfl_id, id, 'ja', decision_a_task
FROM wfl_tasks_templates
WHERE task_type = 'Entscheidung' AND decision_a_task > 0
ON DUPLICATE KEY UPDATE to_task_id = VALUES(to_task_id);

INSERT INTO wfl_transitions (wfl_id, from_task_id, outcome, to_task_id)
SELECT wfl_id, id, 'nein', decision_b_task
FROM wfl_tasks_templates
WHERE task_type = 'Entscheidung' AND decision_b_task > 0
ON DUPLICATE KEY UPDATE to_task_id = VALUES(to_task_id);

ALTER TABLE wfl_workflows
  MODIFY id INT NOT NULL AUTO_INCREMENT,
  ADD COLUMN template_id INT NOT NULL DEFAULT 0,
  ADD COLUMN site_id INT NOT NULL DEFAULT 0,
  ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'offen',
  ADD COLUMN starter_user_id INT NULL,
  ADD COLUMN visitor_credential_id INT NULL,
  ADD COLUMN pc_id BIGINT NULL,
  ADD COLUMN subject_type VARCHAR(40) NULL,
  ADD COLUMN subject_id INT NULL,
  ADD COLUMN customer_input TEXT NULL,
  ADD COLUMN customer_answer TEXT NULL,
  ADD COLUMN finished_date DATETIME NULL;

ALTER TABLE wfl_tasks
  CHANGE titel title TEXT NOT NULL,
  ADD COLUMN template_task_id INT NOT NULL DEFAULT 0,
  ADD COLUMN user_group_id INT NOT NULL DEFAULT 0,
  ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'offen',
  ADD COLUMN outcome VARCHAR(40) NULL,
  ADD COLUMN comment TEXT NULL,
  ADD COLUMN claimed_user_id INT NULL,
  MODIFY due_date DATE NULL,
  MODIFY assign_date DATETIME NULL,
  MODIFY accept_date DATETIME NULL,
  MODIFY finish_date DATETIME NULL,
  MODIFY user_id INT NULL;

CREATE TABLE IF NOT EXISTS wfl_events (
  id INT NOT NULL AUTO_INCREMENT,
  workflow_id INT NOT NULL,
  task_id INT NULL,
  user_id INT NULL,
  visitor_credential_id INT NULL,
  event_type VARCHAR(40) NOT NULL,
  detail TEXT NULL,
  created DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY workflow_id (workflow_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

CREATE TABLE IF NOT EXISTS customer_requests (
  id INT NOT NULL AUTO_INCREMENT,
  site_id INT NOT NULL,
  visitor_credential_id INT NOT NULL,
  pc_id BIGINT NULL,
  kind VARCHAR(40) NOT NULL,
  subject VARCHAR(200) NOT NULL,
  body TEXT NOT NULL,
  status VARCHAR(20) NOT NULL DEFAULT 'offen',
  workflow_id INT NULL,
  answer TEXT NULL,
  created DATETIME NOT NULL,
  updated DATETIME NOT NULL,
  PRIMARY KEY (id),
  KEY visitor_site (visitor_credential_id, site_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

INSERT INTO user_rights (description, xxxx_eingepflegt)
SELECT 'execute_workflow', 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM user_rights WHERE description = 'execute_workflow');

INSERT INTO user_groups_x_rights (groups_ID, rights_ID)
SELECT g.ID, r.ID
FROM user_groups g
JOIN user_rights r ON r.description = 'execute_workflow'
WHERE g.ID IN (
  SELECT groups_ID FROM user_groups_x_rights
  WHERE rights_ID IN (SELECT ID FROM user_rights WHERE description IN ('enter_admin', 'enter_workflow_admin'))
)
AND NOT EXISTS (
  SELECT 1 FROM user_groups_x_rights x
  WHERE x.groups_ID = g.ID AND x.rights_ID = r.ID
);

INSERT INTO wfl_workflows_templates (title, description, site_id, customer_start)
SELECT 'Kundenfrage', 'Eine Frage der Leserin oder des Lesers an die Redaktion.', 1, 1
FROM DUAL
WHERE NOT EXISTS (
  SELECT 1 FROM wfl_workflows_templates WHERE title = 'Kundenfrage' AND site_id = 1
);

INSERT INTO wfl_tasks_templates
  (wfl_id, title, description, user_group_id, due_date_distance, task_type, decision_a_task, decision_b_task, is_menu_id, money_value, next_task_id, comment_type)
SELECT t.id, 'Frage eingegangen', 'Die Leserin oder der Leser hat eine Frage geschickt.', 1, 1, 'Start', 0, 0, 0, 0, 0, 0
FROM wfl_workflows_templates t
WHERE t.title = 'Kundenfrage' AND t.site_id = 1
AND NOT EXISTS (SELECT 1 FROM wfl_tasks_templates s WHERE s.wfl_id = t.id AND s.task_type = 'Start');

INSERT INTO wfl_tasks_templates
  (wfl_id, title, description, user_group_id, due_date_distance, task_type, decision_a_task, decision_b_task, is_menu_id, money_value, next_task_id, comment_type)
SELECT t.id, 'Frage beantworten', 'Die Redaktion beantwortet die Frage. Die Antwort sieht die fragende Person.', 8, 7, 'Aktion', 0, 0, 0, 0, 0, 2
FROM wfl_workflows_templates t
WHERE t.title = 'Kundenfrage' AND t.site_id = 1
AND NOT EXISTS (SELECT 1 FROM wfl_tasks_templates s WHERE s.wfl_id = t.id AND s.title = 'Frage beantworten');

INSERT INTO wfl_tasks_templates
  (wfl_id, title, description, user_group_id, due_date_distance, task_type, decision_a_task, decision_b_task, is_menu_id, money_value, next_task_id, comment_type)
SELECT t.id, 'Frage beantwortet', 'Die Antwort ist veröffentlicht.', 8, 1, 'Ende', 0, 0, 0, 0, 0, 0
FROM wfl_workflows_templates t
WHERE t.title = 'Kundenfrage' AND t.site_id = 1
AND NOT EXISTS (SELECT 1 FROM wfl_tasks_templates s WHERE s.wfl_id = t.id AND s.task_type = 'Ende');

UPDATE wfl_tasks_templates s
JOIN wfl_workflows_templates t ON t.id = s.wfl_id AND t.title = 'Kundenfrage' AND t.site_id = 1
JOIN wfl_tasks_templates a ON a.wfl_id = t.id AND a.title = 'Frage beantworten'
SET s.next_task_id = a.id
WHERE s.task_type = 'Start';

UPDATE wfl_tasks_templates s
JOIN wfl_workflows_templates t ON t.id = s.wfl_id AND t.title = 'Kundenfrage' AND t.site_id = 1
JOIN wfl_tasks_templates e ON e.wfl_id = t.id AND e.task_type = 'Ende'
SET s.next_task_id = e.id
WHERE s.title = 'Frage beantworten';

INSERT INTO wfl_transitions (wfl_id, from_task_id, outcome, to_task_id)
SELECT s.wfl_id, s.id, 'weiter', s.next_task_id
FROM wfl_tasks_templates s
JOIN wfl_workflows_templates t ON t.id = s.wfl_id AND t.title = 'Kundenfrage'
WHERE s.next_task_id > 0
ON DUPLICATE KEY UPDATE to_task_id = VALUES(to_task_id);

INSERT INTO element_layout
  (type, description, active, available_to, php_snippet, php_admin_snippet, kampagnentauglich, nr_content_text, nr_content_menu, nr_content_img, nr_content_code, block_sharing, site_specific, singular)
SELECT 'seitencontent in padding', 'Kundenanfrage', 1, ',1,2,4,6,3,5,', 'includes/seitencontent/customer_request.php', '', 0, 0, 0, 0, 0, 0, 0, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM element_layout WHERE php_snippet = 'includes/seitencontent/customer_request.php');

INSERT INTO element_layout
  (type, description, active, available_to, php_snippet, php_admin_snippet, kampagnentauglich, nr_content_text, nr_content_menu, nr_content_img, nr_content_code, block_sharing, site_specific, singular)
SELECT 'seitencontent in padding', 'Kundenanfrage Status', 1, ',1,2,4,6,3,5,', 'includes/seitencontent/customer_request_status.php', '', 0, 0, 0, 0, 0, 0, 0, 1
FROM DUAL
WHERE NOT EXISTS (SELECT 1 FROM element_layout WHERE php_snippet = 'includes/seitencontent/customer_request_status.php');

INSERT INTO element (menu_id, element_layout_id, sort, site_id)
SELECT 8029, l.id, 40, 1
FROM element_layout l
WHERE l.php_snippet = 'includes/seitencontent/customer_request.php'
AND NOT EXISTS (
  SELECT 1 FROM element e WHERE e.menu_id = 8029 AND e.site_id = 1 AND e.element_layout_id = l.id
);

INSERT INTO element (menu_id, element_layout_id, sort, site_id)
SELECT 8029, l.id, 50, 1
FROM element_layout l
WHERE l.php_snippet = 'includes/seitencontent/customer_request_status.php'
AND NOT EXISTS (
  SELECT 1 FROM element e WHERE e.menu_id = 8029 AND e.site_id = 1 AND e.element_layout_id = l.id
);
