@echo off
rem Renova/configura os cookies do MiMo sem reinstalar o HomeLink.
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\configurar-mimo.ps1" -Force
if errorlevel 1 (
  echo.
  echo A configuracao do MiMo falhou. Leia a mensagem acima.
)
pause
