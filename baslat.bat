@echo off
cd /d "%~dp0"
if not exist .env copy .env.example .env
start "" cmd /c "timeout /t 30 >nul & start http://localhost:3000"
docker compose up --build
pause
