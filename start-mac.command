#!/bin/bash
cd "$(dirname "$0")"

# Finder opens Terminal with a bare PATH, so pull in the real one from your login shell
# and add the usual places Node / Homebrew / nvm / Volta / fnm install to.
if [ -x /bin/zsh ]; then
  SHELL_PATH="$(/bin/zsh -ilc 'echo $PATH' 2>/dev/null | tail -n 1)"
  if [ -n "$SHELL_PATH" ]; then export PATH="$SHELL_PATH:$PATH"; fi
fi
export PATH="/opt/homebrew/bin:/usr/local/bin:$HOME/.volta/bin:$HOME/.local/bin:$PATH"
if [ -s "$HOME/.nvm/nvm.sh" ]; then . "$HOME/.nvm/nvm.sh" >/dev/null 2>&1; fi
for d in "$HOME"/.nvm/versions/node/*/bin "$HOME"/.fnm/node-versions/*/installation/bin; do
  if [ -d "$d" ]; then export PATH="$d:$PATH"; fi
done

pause() { read -n 1 -s -r -p "Press any key to close..."; echo; }

if ! command -v node >/dev/null 2>&1; then
  echo "Node.js was not found on this Mac."
  if command -v brew >/dev/null 2>&1; then
    read -r -p "Install Node.js now with Homebrew? (y/N) " ans
    if [ "$ans" = "y" ] || [ "$ans" = "Y" ]; then
      brew install node
    fi
  fi
  if ! command -v node >/dev/null 2>&1; then
    open "https://nodejs.org" >/dev/null 2>&1
    echo "Install the LTS version from https://nodejs.org (the page has been opened), then run this file again."
    pause
    exit 1
  fi
fi

if ! command -v ffmpeg >/dev/null 2>&1; then
  echo "ffmpeg was not found on this Mac."
  if command -v brew >/dev/null 2>&1; then
    read -r -p "Install ffmpeg now with Homebrew? (y/N) " ans
    if [ "$ans" = "y" ] || [ "$ans" = "Y" ]; then
      brew install ffmpeg
    fi
  fi
  if ! command -v ffmpeg >/dev/null 2>&1; then
    echo "Install ffmpeg (for example: brew install ffmpeg), then run this file again."
    pause
    exit 1
  fi
fi

if [ ! -d node_modules ]; then
  echo "Installing dependencies..."
  npm install || { pause; exit 1; }
fi

node streamer.js
pause
