@echo off
setlocal

set "PROJECT_DIR=%~dp0"
set "URL=http://127.0.0.1:8000"
set "PHP_EXE=%PROJECT_DIR%..\php\php.exe"
set "CHROME_EXE="

if exist "%ProgramFiles%\Google\Chrome\Application\chrome.exe" set "CHROME_EXE=%ProgramFiles%\Google\Chrome\Application\chrome.exe"
if not defined CHROME_EXE if exist "%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe" set "CHROME_EXE=%ProgramFiles(x86)%\Google\Chrome\Application\chrome.exe"
if not defined CHROME_EXE if exist "%LOCALAPPDATA%\Google\Chrome\Application\chrome.exe" set "CHROME_EXE=%LOCALAPPDATA%\Google\Chrome\Application\chrome.exe"
if not defined CHROME_EXE for /f "delims=" %%C in ('where chrome.exe 2^>nul') do if not defined CHROME_EXE set "CHROME_EXE=%%C"

if not defined CHROME_EXE (
    echo Google Chrome was not found. Install Chrome or add chrome.exe to PATH.
    pause
    exit /b 1
)

if not exist "%PHP_EXE%" (
    where php.exe >nul 2>&1
    if errorlevel 1 (
        echo PHP was not found at "%PHP_EXE%" or on PATH.
        pause
        exit /b 1
    )
    set "PHP_EXE=php.exe"
)

curl.exe --silent --output NUL --max-time 2 "%URL%" >nul 2>&1
if errorlevel 1 (
    powershell.exe -NoProfile -WindowStyle Hidden -Command "$arguments = [char]34 + $env:PROJECT_DIR + 'artisan' + [char]34 + ' serve --host=127.0.0.1 --port=8000'; Start-Process -FilePath $env:PHP_EXE -ArgumentList $arguments -WindowStyle Hidden"
)

for /l %%I in (1,1,20) do (
    curl.exe --silent --output NUL --max-time 2 "%URL%" >nul 2>&1
    if not errorlevel 1 goto :open_browser
    timeout /t 1 /nobreak >nul
)

echo The Laravel server did not respond at %URL%.
echo Check PHP and the application configuration, then try again.
pause
exit /b 1

:open_browser
start "" "%CHROME_EXE%" "%URL%"
exit /b 0
