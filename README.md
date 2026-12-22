# UstreamUs Radio Streamer

Takes the audio playing in the UstreamUs Radio studio app and streams it to your Icecast server, so listeners can play it on ustreamusradio.live.

## How it works

1. The studio app captures the audio it is playing and sends it over a WebSocket to this streamer.
2. The streamer converts it to MP3 with ffmpeg and sends it to your Icecast / AzuraCast source mount.
3. The website player (WordPress plugin "UstreamUs Radio Player") plays that stream.

## Requirements

- Node.js 18 or newer
- ffmpeg installed and available on the PATH (`ffmpeg -version` should work)
- An Icecast / AzuraCast stream server and its source password

## Setup

1. Install dependencies:
   ```
   npm install
   ```
2. Copy `.env.example` to `.env` and fill in your stream server details:
   - `STREAM_URL` - the source address of your stream, e.g. `http://ustreamusradio.live:8000/stream`
   - `SOURCE_USER` - usually `source`
   - `SOURCE_PASSWORD` - your Icecast source password
3. Start the streamer:
   ```
   npm start
   ```
   It listens on `ws://localhost:8787` (change `PORT` in `.env` if needed).
4. In the UstreamUs Radio app, open **Settings -> Stream relay** and set **Broadcast relay address** to `ws://localhost:8787`.
5. In the Control Room, press **Broadcast** in the Live Feed panel. The audio playing in the studio is now on your stream.

Press **Stop** to end the broadcast. Keep this window open while broadcasting.
