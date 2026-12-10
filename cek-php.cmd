@echo off
setlocal
set "PHPBIN=%~dp0..\..\php\php.exe"
if not exist "%PHPBIN%" set "PHPBIN=php"
for /R "%~dp0" %%F in (*.php) do (
  "%PHPBIN%" -l "%%F" || exit /b 1
)
echo Semua file PHP lulus pemeriksaan sintaks.
