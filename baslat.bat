@echo off
cd /d "%~dp0"
if not exist frontend\index.html (echo frontend klasorune index.html koyun & pause & exit /b)
if not exist .env copy .env.example .env
docker compose up --build -d
timeout /t 30
start http://localhost:8080
