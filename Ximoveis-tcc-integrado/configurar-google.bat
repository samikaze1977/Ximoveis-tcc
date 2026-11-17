@echo off
rem Coloca as chaves do Google (login, mapa, Street View) nos .env do HomeLink.
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\configurar-google.ps1"
if errorlevel 1 (
  echo.
  echo A configuracao do Google falhou. Leia a mensagem acima.
)
pause
