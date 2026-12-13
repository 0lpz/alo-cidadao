@echo off
chcp 65001 >nul
cd /d "%~dp0"
title Alo Cidadao (deixe esta janela aberta)

where node >nul 2>nul
if errorlevel 1 (
  echo.
  echo   O Node.js nao esta instalado neste computador.
  echo   Baixe em https://nodejs.org  ^(versao LTS^), instale e de dois cliques aqui de novo.
  echo.
  pause
  exit /b
)

echo.
echo   Iniciando o Alo Cidadao...
echo   O site vai abrir no navegador. Para DESLIGAR, feche esta janela.
echo.
rem abre o navegador 2 segundos depois, quando o servidor ja estiver de pe
start "" cmd /c "timeout /t 2 >nul & start http://localhost:3000"
node server.js
pause
