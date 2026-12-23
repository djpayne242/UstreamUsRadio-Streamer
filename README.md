# UstreamUs Radio Streamer

Takes the audio playing in the UstreamUs Radio studio app and serves it as a live MP3 stream that the WordPress player (UstreamUs Radio Player plugin) plays.

## How it works

1. The studio app captures the audio it is playing and sends it over a WebSocket to this streamer.
2. The streamer converts it to MP3 with ffmpeg and serves it at `http://localhost:8787/stream`.
3. Optionally it can also push the same MP3 to an Icecast / AzuraCast source mount (set `STREAM_URL` in `.env`).
4. The WordPress player plays the stream URL and shows what is on air.

## Requirements

- Node.js 18 or newer
- ffmpeg installed and available on the PATH (`ffmpeg -version` should work)

## Setup

1. Install dependencies:
   ```
   npm install
   ```
2. (Optional) Copy `.env.example` to `.env` and adjust `PORT` or add an Icecast `STREAM_URL`.
3. Start the streamer:
   ```
   npm start
   ```
4. In the UstreamUs Radio app, open **Settings -> Stream relay**:
   - **Broadcast relay address**: `ws://localhost:8787`
   - **Stream URL**: `http://localhost:8787/stream`
5. In the Control Room, press **Broadcast** in the Live panel. The audio playing in the studio is now on the stream.
6. In WordPress, the player plugin reads the Stream URL from the app automatically. Or paste `http://localhost:8787/stream` into **UstreamUsRadio -> Player Settings -> Stream URL**.

Press **Stop** to end the broadcast. Keep the streamer window open while broadcasting.

## Addresses

| What | Address |
| --- | --- |
| Broadcast relay address (studio app) | `ws://localhost:8787` |
| Stream URL (listeners, WordPress plugin) | `http://localhost:8787/stream` |
| Status (JSON) | `http://localhost:8787/status` |

## Public website

Browsers block an `http` stream on an `https` WordPress site, and `localhost` only works on the computer running the streamer. To play the stream on a public site, run the streamer on your server (for example `ustreamusradio.live`) behind HTTPS and use `https://ustreamusradio.live/stream` as the Stream URL in both the app and the plugin.
