-- OPTIONAL: create least-privilege app DB user (run as MySQL admin on target env).
-- Do NOT rely on root for application PHP connections in staging/production.
-- Replace passwords before use.

-- CREATE USER IF NOT EXISTS 'gdp_app'@'127.0.0.1' IDENTIFIED BY 'CHANGE_ME_APP';
-- CREATE USER IF NOT EXISTS 'gdp_migrate'@'127.0.0.1' IDENTIFIED BY 'CHANGE_ME_MIGRATE';

-- GRANT SELECT, INSERT, UPDATE, DELETE ON aarjay_gdp.* TO 'gdp_app'@'127.0.0.1';
-- REVOKE UPDATE, DELETE ON aarjay_gdp.activity_log FROM 'gdp_app'@'127.0.0.1';
-- GRANT SELECT, INSERT ON aarjay_gdp.activity_log TO 'gdp_app'@'127.0.0.1';

-- GRANT ALL PRIVILEGES ON aarjay_gdp.* TO 'gdp_migrate'@'127.0.0.1';
-- FLUSH PRIVILEGES;

-- Note: append-only is also enforced by BEFORE UPDATE/DELETE triggers on activity_log (mig 286).
SELECT 'See comments — apply grants manually on target environment.' AS note;
