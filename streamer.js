#!/usr/bin/env node
/**
 * UstreamUs Radio Streamer
 *
 * Receives the studio audio from the UstreamUs Radio app over a WebSocket and
 * pushes it to your Icecast (or AzuraCast) stream server as MP3.
 *
 * 1. Copy .env.example to .env and fill in your stream server details.
 * 2. npm install
 * 3. npm start
 * 4. In the app: Settings -> Broadcast relay address = ws://localhost:8787,
 *    then press Broadcast in the Live Feed panel.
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
const STREAM_URL = (process.env.STREAM_URL || "").trim();
const SOURCE_USER = (process.env.SOURCE_USER || "source").trim();
const SOURCE_PASSWORD = (process.env.SOURCE_PASSWORD || "").trim();
const BITRATE = (process.env.BITRATE || "128k").trim();
const STATION_NAME = (process.env.STATION_NAME || "UstreamUs Radio").trim();

if (!STREAM_URL) {
  console.error("Missing STREAM_URL. Copy .env.example to .env and set your stream server address.");
  process.exit(1);
}

function openSource(onClose) {
  const target = new URL(STREAM_URL);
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

const wss = new WebSocketServer({ port: PORT });

wss.on("listening", () => {
  console.log("UstreamUs Radio Streamer is listening on ws://localhost:" + PORT);
  console.log("Streaming to " + STREAM_URL);
});

wss.on("connection", (ws) => {
  console.log("[app] studio connected");
  let closed = false;

  const ffmpeg = spawn(
    "ffmpeg",
    [
      "-hide_banner",
      "-loglevel", "error",
      "-i", "pipe:0",
      "-vn",
      "-c:a", "libmp3lame",
      "-b:a", BITRATE,
      "-f", "mp3",
      "pipe:1",
    ],
    { stdio: ["pipe", "pipe", "pipe"] }
  );

  ffmpeg.on("error", (err) => {
    console.error("[ffmpeg] " + err.message + " (is ffmpeg installed and on PATH?)");
    ws.close();
  });
  ffmpeg.stderr.on("data", (chunk) => process.stderr.write("[ffmpeg] " + chunk));

  const source = openSource(() => {
    if (!closed) console.log("[icecast] source connection closed");
  });
  ffmpeg.stdout.pipe(source);

  ws.on("message", (data) => {
    if (ffmpeg.stdin.writable) {
      ffmpeg.stdin.write(Buffer.isBuffer(data) ? data : Buffer.from(data));
    }
  });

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
        source.destroy();
      } catch (e) {}
    }, 1500);
  });
});
