@echo off
REM ============================================================
REM  Starts the bundled MySQL 8.4 server for the EMS project.
REM  MySQL was installed as a portable (ZIP) build, so it runs
REM  as a normal process (not a Windows service). Keep this
REM  window open while using the API, then run: php artisan serve
REM ============================================================
set MYSQL_HOME=C:\Users\kasee\mysql-dist\mysql-8.4.9-winx64
set MYSQL_DATA=C:\Users\kasee\mysql-dist\data

echo Starting MySQL on port 3306 (root / no password)...
"%MYSQL_HOME%\bin\mysqld.exe" --datadir="%MYSQL_DATA%" --port=3306 --console
