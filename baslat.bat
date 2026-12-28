@echo off
cd /d "%~dp0"
where docker >nul 2>&1 || goto nodocker
docker info >nul 2>&1 && goto ready
echo Docker Desktop aciliyor, lutfen bekleyin...
start "" "%ProgramFiles%\Docker\Docker\Docker Desktop.exe"
set /a n=0
:waitdocker
timeout /t 5 >nul
docker info >nul 2>&1 && goto ready
set /a n+=1
if %n% lss 36 goto waitdocker
goto fail

:ready
if not exist .env copy .env.example .env >nul
echo Uygulama kuruluyor. Ilk seferde birkac dakika surebilir.
docker compose up --build -d || goto fail
set /a n=0
:waitapp
curl -fs http://localhost:8080/api/events/list.php >nul 2>&1 && goto open
timeout /t 3 >nul
set /a n+=1
if %n% lss 60 goto waitapp
goto fail

:open
start http://localhost:8080
echo.
echo Site hazir: http://localhost:8080
echo Kaynak kodlar: backend ve frontend klasorleri
echo Durdurmak icin: docker compose down
pause
exit /b

:nodocker
echo Docker Desktop yuklu degil. Once docker.com adresinden kurun.
pause
exit /b 1

:fail
echo Baslatilamadi. Docker Desktop'in acik oldugunu kontrol edin.
docker compose logs --tail 20 app
pause
exit /b 1