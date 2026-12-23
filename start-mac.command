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
for d in "$HOME"/.nvm/versions/node/*/bin "$HOME"/.fnm/node-versions/*/installation/bin "$PWD"/.node/node-*/bin; do
  if [ -d "$d" ]; then export PATH="$d:$PATH"; fi
done

pause() { read -n 1 -s -r -p "Press any key to close..."; echo; }

# Node.js: use what is on this Mac, or download a copy into this folder (no admin needed)
if ! command -v node >/dev/null 2>&1; then
  echo "Installing Node.js (once)..."
  case "$(uname -m)" in arm64) NODE_ARCH="arm64" ;; *) NODE_ARCH="x64" ;; esac
  NODE_BASE="https://nodejs.org/dist/latest-v22.x"
  NODE_FILE="$(curl -fsSL "$NODE_BASE/" | grep -o "node-v[0-9.]*-darwin-${NODE_ARCH}\.tar\.gz" | head -n 1 || true)"
  if [ -z "$NODE_FILE" ]; then
    NODE_BASE="https://nodejs.org/dist/latest"
    NODE_FILE="$(curl -fsSL "$NODE_BASE/" | grep -o "node-v[0-9.]*-darwin-${NODE_ARCH}\.tar\.gz" | head -n 1 || true)"
  fi
  if [ -z "$NODE_FILE" ]; then
    open "https://nodejs.org" >/dev/null 2>&1
    echo "Node.js could not be downloaded. Install it from https://nodejs.org and run this file again."
    pause
    exit 1
  fi
  mkdir -p .node
  curl -fL "$NODE_BASE/$NODE_FILE" -o .node/node.tar.gz
  tar -xzf .node/node.tar.gz -C .node
  rm -f .node/node.tar.gz
  export PATH="$PWD/.node/${NODE_FILE%.tar.gz}/bin:$PATH"
fi

# Components (ffmpeg comes bundled with these)
if [ ! -d node_modules ]; then
  echo "Installing components (first run only, may take a minute)..."
  npm install --no-fund --no-audit || { echo "Could not install the components. Check the internet connection and run this file again."; pause; exit 1; }
fi

# cloudflared: gives the stream a public https address so your website player can play it
mkdir -p bin
if [ ! -x bin/cloudflared ]; then
  echo "Downloading cloudflared (public address for your website player)..."
  case "$(uname -m)" in arm64) CF_ARCH="arm64" ;; *) CF_ARCH="amd64" ;; esac
  if curl -fsSL "https://github.com/cloudflare/cloudflared/releases/latest/download/cloudflared-darwin-${CF_ARCH}.tgz" -o bin/cloudflared.tgz; then
    tar -xzf bin/cloudflared.tgz -C bin || true
    rm -f bin/cloudflared.tgz
    chmod +x bin/cloudflared 2>/dev/null || true
  fi
fi
if [ -x bin/cloudflared ]; then export CLOUDFLARED_PATH="$PWD/bin/cloudflared"; fi

echo "Starting the streamer. Keep this window open while you broadcast."
node streamer.js
pause