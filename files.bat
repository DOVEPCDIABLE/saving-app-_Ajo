@echo off
title Creating Savings App Project Structure

REM --- Create Root Directory ---
echo Creating root project folder: savings_app...
mkdir savings_app
cd savings_app

REM --- Create Top-Level Folders ---
echo Creating main directories (admin, assets, cron, includes, uploads, user)...
mkdir admin
mkdir assets
mkdir cron
mkdir includes
mkdir uploads
mkdir user

REM --- Create Admin Files ---
echo Creating admin files...
cd admin
type nul > index.php
type nul > users.php
type nul > pending_payments.php
type nul > pots.php
type nul > transactions.php
type nul > defaults.php
type nul > withdrawals.php
type nul > reconciliation.php
type nul > settings.php
type nul > audit_log.php
type nul > reports.php
type nul > login.php
cd ..

REM --- Create Assets Structure ---
echo Creating assets structure...
cd assets
mkdir images
cd images
type nul > logo.png
type nul > favicon.ico
cd ..\..

REM --- Create Cron Files ---
echo Creating cron job files...
cd cron
type nul > process_weekly_debits.php
type nul > process_notifications.php
type nul > process_reconciliation.php
cd ..

REM --- Create Includes Structure ---
echo Creating includes structure...
cd includes
mkdir core
mkdir lib
mkdir templates
cd core
type nul > bootstrap.php
cd ..
cd templates
mkdir emails
type nul > header.php
type nul > footer.php
type nul > sidebar_user.php
type nul > sidebar_admin.php
cd emails
type nul > welcome.tpl
type nul > debit_success.tpl
type nul > default_notice.tpl
cd ..\..
type nul > config.php
type nul > functions.php
type nul > db.php
type nul > auth.php
type nul > webhooks.php
cd ..

REM --- Create Uploads Structure ---
echo Creating uploads structure...
cd uploads
mkdir kyc
mkdir proofs
cd ..

REM --- Create User Files ---
echo Creating user files...
cd user
type nul > dashboard.php
type nul > pots.php
type nul > pot_details.php
type nul > create_pot.php
type nul > pay_forward.php
type nul > transactions.php
type nul > defaults.php
type nul > settings.php
cd ..

REM --- Create Root Files ---
echo Creating root-level files...
type nul > index.php
type nul > login.php
type nul > register.php
type nul > payment_method.php
type nul > logout.php
type nul > verify_email.php
type nul > .env.example
type nul > .gitignore
type nul > composer.json
type nul > README.md

echo.
echo ====================================
echo Project structure created successfully!
echo ====================================
echo.
pause
