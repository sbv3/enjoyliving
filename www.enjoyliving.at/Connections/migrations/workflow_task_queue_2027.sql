-- Optional article link on a running workflow.
-- Safe to run once. The admin screens also read subject_type=menu when this column is absent.

ALTER TABLE wfl_workflows
  ADD COLUMN article_menu_id INT NULL;
