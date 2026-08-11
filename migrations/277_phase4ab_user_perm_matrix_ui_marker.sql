-- Phase 4ab — User add/edit permission matrix UI
-- Runtime: module view/create/edit/delete checkboxes on user create/edit
-- write to permissions table; role descriptions on form.
-- Idempotent marker only.

INSERT IGNORE INTO schema_migrations_applied (migration_key)
VALUES ('277_phase4ab_user_perm_matrix_ui_marker');
