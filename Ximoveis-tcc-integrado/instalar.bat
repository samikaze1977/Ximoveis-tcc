@echo off
rem Instala o HomeLink sem nenhum pre-requisito (baixa PHP, Composer e Node para .runtime\),
rem configura a IA local MiMo de forma guiada e cria os dados de demonstracao.
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0scripts\instalar.ps1" -Demo -ConfigurarMimo -Iniciar
if errorlevel 1 (
  echo.
  echo A instalacao falhou. Leia a mensagem acima e a secao "Problemas comuns" do INSTALACAO.md.
)
pause
