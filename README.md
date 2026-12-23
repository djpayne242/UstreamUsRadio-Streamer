# UstreamUs Radio Streamer

Takes the audio playing in the UstreamUs Radio studio app and serves it as a live MP3 stream that the WordPress player (UstreamUs Radio Player plugin) plays.

## Easiest start (Mac)

In the app open **Settings → Live → Easiest way to start the stream**, press **Copy start command**, then paste it in Terminal and press Enter. The command downloads this streamer, installs everything it needs (Node.js, ffmpeg and cloudflared) and starts it.

When it starts it opens a public https address (`https://....trycloudflare.com/stream`) and saves it as the Stream URL in the app, so your website player plays it with no extra setup. Then press **Broadcast** in the Control Room.

## How it works

1. The studio app captures the audio it is playing and sends it over a WebSocket to this streamer (`ws://localhost:8787`).
2. The streamer converts it to MP3 with ffmpeg (bundled through `ffmpeg-static`, a system ffmpeg is optional) and serves it at `http://localhost:8787/stream`.
3. cloudflared opens a public https address for that local stream and the streamer saves it as the app's Stream URL.
4. Optionally it can also push the same MP3 to an Icecast / AzuraCast source mount (set `STREAM_URL` in `.env`).
5. The WordPress player plays the stream URL and shows what is on air.

## Manual start

1. Install dependencies: `npm install`
2. (Optional) Copy `.env.example` to `.env` and adjust `PORT`, `APP_URL`, `RELAY_TOKEN` or add an Icecast `STREAM_URL`.
3. Start: `npm start` (or double-click `start-windows.bat` / `start-mac.command`)
4. In the app: Settings → Live → Broadcast relay address `ws://localhost:8787`.
5. Press **Broadcast** in the Control Room.

## Addresses

| What | Address |
| --- | --- |
| Broadcast relay address (studio app) | `ws://localhost:8787` |
| Local stream URL | `http://localhost:8787/stream` |
| Public stream URL (when cloudflared runs) | printed on start, `https://....trycloudflare.com/stream` |
| Status (JSON) | `http://localhost:8787/status` |

## Notes

- A website on https can only play an https stream, so the public address from cloudflared (or your own server behind https) is what the website player uses.
- The public address changes each time the streamer starts; the streamer updates the app's Stream URL automatically. If you set a Stream URL by hand in the WordPress plugin settings, clear it so the player uses the app's value.
- Set `TUNNEL=off` in `.env` to run without cloudflared (local stream only).
