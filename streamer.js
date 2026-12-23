#!/usr/bin/env node
/**
 * UstreamUs Radio Streamer
 *
 * Receives the studio audio from the UstreamUs Radio app over a WebSocket,
 * converts it to MP3 with ffmpeg and serves it as a live stream that the
 * WordPress player (and any web player) can play.
 *
 *   Broadcast relay address (in the app):  ws://localhost:8787
 *   Stream URL (in the app + plugin):      http://localhost:8787/stream
 *
 * Optional: set STREAM_URL in .env to also push the MP3 to an Icecast /
 * AzuraCast source mount. Leave it empty to use the built-in stream only.
 *
 * 1. npm install
 * 2. npm start
 * 3. In the app: Settings -> Stream relay -> Broadcast relay address ws://localhost:8787
 * 4. Press Broadcast in the Control Room's Live panel.
 */

const { spawn } = require("node:child_process");
const fs = require("node:fs");
const http = require("node:http");
const https = require("node:https");
const path = require("node:path");
const { WebSocketServer } = require("ws");

function loadEnv() {
  const file = path.join(__dirname, ".env");
  if (!fs.existsSync(file)) return;
  fs.readFileSync(file, "utf8")
    .split(/\r?\n/)
    .forEach((line) => {
      const trimmed = line.trim();
      if (!trimmed || trimmed.startsWith("#")) return;
      const eq = trimmed.indexOf("=");
      if (eq === -1) return;
      const key = trimmed.slice(0, eq).trim();
      let value = trimmed.slice(eq + 1).trim();
      if (
        (value.startsWith('"') && value.endsWith('"')) ||
        (value.startsWith("'") && value.endsWith("'"))
      ) {
        value = value.slice(1, -1);
      }
      if (!(key in process.env)) process.env[key] = value;
    });
}

loadEnv();

const PORT = Number(process.env.PORT || 8787);
const ICECAST_URL = (process.env.STREAM_URL || "").trim();
const SOURCE_USER = (process.env.SOURCE_USER || "source").trim();
const SOURCE_PASSWORD = (process.env.SOURCE_PASSWORD || "").trim();
const BITRATE = (process.env.BITRATE || "128k").trim();
const STATION_NAME = (process.env.STATION_NAME || "UstreamUs Radio").trim();

const listeners = new Set();
let onAir = false;

function sendAudio(chunk) {
  onAir = true;
  for (const res of listeners) {
    if (res.writableEnded || res.destroyed) {
      listeners.delete(res);
      continue;
    }
    try {
      res.write(chunk);
    } catch (e) {
      listeners.delete(res);
    }
  }
}

function openIcecast(onClose) {
  const target = new URL(ICECAST_URL);
  const transport = target.protocol === "https:" ? https : http;
  const req = transport.request({
    protocol: target.protocol,
    hostname: target.hostname,
    port: target.port || (target.protocol === "https:" ? 443 : 80),
    path: target.pathname + target.search,
    method: "PUT",
    headers: {
      Authorization: "Basic " + Buffer.from(SOURCE_USER + ":" + SOURCE_PASSWORD).toString("base64"),
      "Content-Type": "audio/mpeg",
      "Ice-Name": STATION_NAME,
      "Ice-Public": "0",
      "Transfer-Encoding": "chunked",
    },
  });
  req.on("response", (res) => {
    console.log("[icecast] server answered " + res.statusCode);
    res.resume();
    if (res.statusCode >= 400) req.destroy();
  });
  req.on("error", (err) => console.error("[icecast] " + err.message));
  req.on("close", () => onClose && onClose());
  return req;
}

const server = http.createServer((req, res) => {
  const url = new URL(req.url || "/", "http://localhost");
  const pathname = url.pathname;

  res.setHeader("Access-Control-Allow-Origin", "*");
  res.setHeader("Access-Control-Allow-Methods", "GET, HEAD, OPTIONS");
  res.setHeader("Access-Control-Allow-Headers", "Content-Type, Range");

  if (req.method === "OPTIONS") {
    res.writeHead(204);
    res.end();
    return;
  }

  if (pathname === "/stream" || pathname === "/stream.mp3") {
    res.writeHead(200, {
      "Content-Type": "audio/mpeg",
      "Cache-Control": "no-cache, no-store, must-revalidate",
      Pragma: "no-cache",
      Connection: "keep-alive",
      "icy-name": STATION_NAME,
      "icy-br": String(parseInt(BITRATE, 10) || 128),
    });
    if (typeof res.flushHeaders === "function") res.flushHeaders();
    if (req.method === "HEAD") {
      res.end();
      return;
    }
    listeners.add(res);
    console.log("[listen] listener connected (" + listeners.size + " total)");
    req.on("close", () => {
      listeners.delete(res);
      console.log("[listen] listener left (" + listeners.size + " total)");
    });
    return;
  }

  if (pathname === "/status") {
    res.writeHead(200, { "Content-Type": "application/json", "Cache-Control": "no-store" });
    res.end(
      JSON.stringify({
        station: STATION_NAME,
        onAir,
        listeners: listeners.size,
        bitrate: BITRATE,
        stream: "http://localhost:" + PORT + "/stream",
        icecast: Boolean(ICECAST_URL),
      })
    );
    return;
  }

  res.writeHead(200, { "Content-Type": "text/html; charset=utf-8" });
  res.end(
    "<!doctype html><title>" + STATION_NAME + " Streamer</title>" +
      "<body style=\"font-family:system-ui;background:#111;color:#eee;padding:32px\">" +
      "<h1>" + STATION_NAME + " Streamer</h1>" +
      "<p>Stream URL: <code>http://localhost:" + PORT + "/stream</code></p>" +
      "<p>Broadcast relay address: <code>ws://localhost:" + PORT + "</code></p>" +
      "<p><audio controls src=\"/stream\" style=\"width:100%;max-width:480px\"></audio></p>" +
      "</body>"
  );
});

const wss = new WebSocketServer({ server });

wss.on("connection", (ws) => {
  console.log("[app] studio connected");
  let closed = false;
  let source = null;

  const ffmpeg = spawn(
    "ffmpeg",
    ["-hide_banner", "-loglevel", "error", "-i", "pipe:0", "-vn", "-c:a", "libmp3lame", "-b:a", BITRATE, "-f", "mp3", "pipe:1"],
    { stdio: ["pipe", "pipe", "pipe"] }
  );

  ffmpeg.on("error", (err) => {
    console.error("[ffmpeg] " + err.message + " (is ffmpeg installed and on PATH?)");
    ws.close();
  });
  ffmpeg.stderr.on("data", (chunk) => process.stderr.write("[ffmpeg] " + chunk));

  if (ICECAST_URL) {
    source = openIcecast(() => {
      if (!closed) console.log("[icecast] source connection closed");
    });
    ffmpeg.stdout.pipe(source);
  }

  ffmpeg.stdout.on("data", (chunk) => sendAudio(chunk));

  ws.on("message", (data) => {
    if (ffmpeg.stdin.writable) {
      ffmpeg.stdin.write(Buffer.isBuffer(data) ? data : Buffer.from(data));
    }
  });

  ws.on("error", () => {});

  ws.on("close", () => {
    closed = true;
    console.log("[app] studio disconnected");
    try {
      ffmpeg.stdin.end();
    } catch (e) {}
    setTimeout(() => {
      try {
        ffmpeg.kill("SIGKILL");
      } catch (e) {}
      try {
        if (source) source.destroy();
      } catch (e) {}
      onAir = false;
    }, 1500);
  });
});

server.listen(PORT, () => {
  console.log(STATION_NAME + " Streamer " + require("./package.json").version);
  console.log("Broadcast relay address: ws://localhost:" + PORT);
  console.log("Stream URL:              http://localhost:" + PORT + "/stream");
  console.log(ICECAST_URL ? "Also pushing to Icecast: " + ICECAST_URL : "Icecast push off (built-in stream only)");
});

process.on("SIGINT", () => {
  console.log("\nStopping streamer");
  try {
    server.close();
  } catch (e) {}
  process.exit(0);
});
