PROJECT 13 — FULL DEMO CLONE (latest data + fixed installer)
PHP 8.2 / MySQL 8 compatible

============================================
EASIEST INSTALL (recommended — avoids timeout)
============================================

1) Create empty folder: public_html/projects/13
2) Upload this ZIP → Extract HERE (Overwrite Yes)
   Confirm you see: install.php, index.php, install.sql, app/

3) cPanel → MySQL Databases
   - Create database e.g. aarjayhealthcare_13
   - Create user, grant ALL on that database
   - Note exact names

4) cPanel → phpMyAdmin
   - Select the EMPTY new database
   - Import tab → choose install.sql from projects/13/
   - Click Go (wait until finished — this loads ALL demo data)

5) Browser: https://aarjayhealthcare.co.uk/projects/13/install.php
   - Step 1 Continue
   - Step 2: enter same DB host/name/user/password
     Application URL should be https://aarjayhealthcare.co.uk/projects/13
   - Step 3: Run Installation
   - It will detect existing schema, apply any pending migrations,
     write config.php, create install.lock

6) Login with the SAME users as your demo/stage site
   (whatever was in the exported database — usually admin@pharma.com)

============================================
WHAT THIS INCLUDES
============================================
- Full latest portal code + fixed installer
- Full demo/stage SQL clone as install.sql (products, barcodes, etc.)
- No CREATE TRIGGER issues; config write fixed for PHP 8.2

Not MHRA-approved. Does not certify GDP compliance.
