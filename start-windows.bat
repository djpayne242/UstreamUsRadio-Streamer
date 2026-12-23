@echo off
setlocal enabledelayedexpansion
title UstreamUs Radio Streamer
cd /d "%~dp0"

where node >nul 2>nul
if not errorlevel 1 goto :have_node

if exist ".node\node-v*-win-x64\node.exe" (
  for /d %%d in (.node\node-v*-win-x64) do set "NODE_DIR=%%d"
  set "PATH=%CD%\!NODE_DIR!;%PATH%"
  goto :have_node
)

echo Installing Node.js (once)...
if not exist ".node" mkdir ".node"
powershell -NoProfile -ExecutionPolicy Bypass -Command "$base='https://nodejs.org/dist/latest-v22.x/'; $html=(Invoke-WebRequest -UseBasicParsing $base).Content; $file=[regex]::Match($html,'node-v[\d.]+-win-x64\.zip').Value; if(-not $file){$base='https://nodejs.org/dist/latest/'; $html=(Invoke-WebRequest -UseBasicParsing $base).Content; $file=[regex]::Match($html,'node-v[\d.]+-win-x64\.zip').Value}; Invoke-WebRequest -UseBasicParsing ($base+$file) -OutFile '.node\node.zip'; Expand-Archive '.node\node.zip' -DestinationPath '.node' -Force"
for /d %%d in (.node\node-v*-win-x64) do set "NODE_DIR=%%d"
if not defined NODE_DIR goto :no_node
set "PATH=%CD%\!NODE_DIR!;%PATH%"

:have_node
if exist "node_modules" goto :have_modules
echo Installing components (first run only, may take a minute)...
call npm install --no-fund --no-audit
if errorlevel 1 goto :npm_failed

:have_modules
if not exist "bin" mkdir "bin"
if exist "bin\cloudflared.exe" goto :have_tunnel
echo Downloading cloudflared (public address for your website player)...
powershell -NoProfile -ExecutionPolicy Bypass -Command "try { Invoke-WebRequest -UseBasicParsing 'https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-windows-amd64.exe' -OutFile 'bin\cloudflared.exe' } catch { }"

:have_tunnel
if exist "bin\cloudflared.exe" set "CLOUDFLARED_PATH=%CD%\bin\cloudflared.exe"

echo Starting the streamer. Keep this window open while you broadcast.
node streamer.js
pause
exit /b 0

:no_node
echo Node.js could not be installed automatically. Install it from https://nodejs.org and run this file again.
pause
exit /b 1

:npm_failed
echo The components could not be installed. Check the internet connection and run this file again.
pause
exit /b 1