@echo off
cd /d "%~dp0"
echo Iniciando o Alo Cidadao...
start "" http://localhost:3000
node server.js
pause
