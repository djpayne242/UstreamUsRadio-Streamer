<?php
/**
 * Plugin Name:       UstreamUs Radio Player
 * Description:       Connects this WordPress site to your UstreamUs Radio station app and adds a live player that shows what is on air.
 * Version:           1.0.0
 * Requires at least: 5.0
 * Requires PHP:      7.4
 * Author:            UstreamUs Radio
 * License:           GPL-2.0-or-later
 */

if (!defined('ABSPATH')) {
    exit;
}

class Ustreamus_Radio_Player
{
    const OPTION = 'ustreamus_radio_player';
    const DEFAULT_APP = 'https://stream-pro-radio.base44.app';

    public static function init()
    {
        add_action('admin_menu', array(__CLASS__, 'adminMenu'));
        add_action('admin_init', array(__CLASS__, 'registerSettings'));
        add_action('wp_head', array(__CLASS__, 'printStyles'));
        add_action('wp_footer', array(__CLASS__, 'printFooter'));
        add_shortcode('ustreamus_player', array(__CLASS__, 'shortcode'));
    }

    public static function settings()
    {
        $saved = get_option(self::OPTION, array());
        if (!is_array($saved)) {
            $saved = array();
        }
        return wp_parse_args($saved, array(
            'app_url' => self::DEFAULT_APP,
            'stream_url' => '',
            'accent' => '#e60f0f',
            'show_float' => 1,
        ));
    }

    public static function adminMenu()
    {
        add_options_page(
            'UstreamUs Radio Player',
            'UstreamUs Radio Player',
            'manage_options',
            'ustreamus-radio-player',
            array(__CLASS__, 'settingsPage')
        );
    }

    public static function registerSettings()
    {
        register_setting('ustreamus_radio_player', self::OPTION, array(
            'type' => 'array',
            'sanitize_callback' => array(__CLASS__, 'sanitize'),
        ));
    }

    public static function sanitize($input)
    {
        $input = is_array($input) ? $input : array();
        $accent = isset($input['accent']) ? trim($input['accent']) : '';
        return array(
            'app_url' => isset($input['app_url']) ? untrailingslashit(esc_url_raw(trim($input['app_url']))) : '',
            'stream_url' => isset($input['stream_url']) ? esc_url_raw(trim($input['stream_url'])) : '',
            'accent' => preg_match('/^#[0-9a-fA-F]{3,6}$/', $accent) ? $accent : '#e60f0f',
            'show_float' => empty($input['show_float']) ? 0 : 1,
        );
    }

    public static function settingsPage()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $s = self::settings();
        $opt = self::OPTION;
        ?>
        <div class="wrap">
            <h1>UstreamUs Radio Player</h1>
            <p>Connects this site to your station app. The player reads the stream address and what is playing from the app, or you can set a stream address below.</p>
            <form method="post" action="options.php">
                <?php settings_fields('ustreamus_radio_player'); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="ustr-app">Station app address</label></th>
                        <td>
                            <input id="ustr-app" class="regular-text" type="url" name="<?php echo esc_attr($opt); ?>[app_url]" value="<?php echo esc_attr($s['app_url']); ?>" placeholder="https://your-station.base44.app" />
                            <p class="description">The address of your UstreamUs Radio app. The player asks it for the stream address and what is playing.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ustr-stream">Stream address</label></th>
                        <td>
                            <input id="ustr-stream" class="regular-text" type="url" name="<?php echo esc_attr($opt); ?>[stream_url]" value="<?php echo esc_attr($s['stream_url']); ?>" placeholder="https://your-stream:8000/stream" />
                            <p class="description">Optional. Leave empty to use the Stream URL saved in the app settings.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ustr-accent">Player colour</label></th>
                        <td>
                            <input id="ustr-accent" class="regular-text" type="text" name="<?php echo esc_attr($opt); ?>[accent]" value="<?php echo esc_attr($s['accent']); ?>" />
                            <p class="description">Accent colour for the play button. Use a hex value such as #e60f0f.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Floating player</th>
                        <td>
                            <label><input type="checkbox" name="<?php echo esc_attr($opt); ?>[show_float]" value="1" <?php checked($s['show_float'], 1); ?> /> Show the player bar at the bottom of every page</label>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>
            <h2>Add the player to a page</h2>
            <p>Place this shortcode on any page or post: <code>[ustreamus_player]</code></p>
        </div>
        <?php
    }

    public static function playerHtml()
    {
        $s = self::settings();
        $name = get_bloginfo('name');
        ob_start();
        ?>
        <div class="ustr-player" data-app="<?php echo esc_attr($s['app_url']); ?>" data-stream="<?php echo esc_attr($s['stream_url']); ?>">
            <button type="button" class="ustr-play" aria-label="Play the station">
                <svg class="ustr-ico ustr-ico-play" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                <svg class="ustr-ico ustr-ico-stop" viewBox="0 0 24 24" aria-hidden="true"><path d="M7 7h10v10H7z"/></svg>
            </button>
            <div class="ustr-info">
                <span class="ustr-lamp">Off air</span>
                <b class="ustr-title"><?php echo esc_html($name); ?></b>
                <span class="ustr-artist">Press play to listen</span>
            </div>
            <label class="ustr-vol">
                <span class="screen-reader-text">Volume</span>
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 10v4h4l5 4V6L7 10H3zm13.5 2a4.5 4.5 0 0 0-2.5-4v8a4.5 4.5 0 0 0 2.5-4z"/></svg>
                <input type="range" min="0" max="100" value="85" />
            </label>
        </div>
        <?php
        return trim(ob_get_clean());
    }

    public static function shortcode()
    {
        return self::playerHtml();
    }

    public static function printStyles()
    {
        $s = self::settings();
        ?>
        <style id="ustreamus-radio-player-css">
        .ustr-player{--ustr-accent: <?php echo esc_attr($s['accent']); ?>;display:flex;align-items:center;gap:12px;width:100%;max-width:520px;padding:10px 14px;border-radius:12px;background:#1f1f1f;color:#f0f0f0;font-family:inherit;line-height:1.25;box-shadow:0 6px 24px rgba(0,0,0,.25)}
        .ustr-player .ustr-play{display:grid;place-items:center;width:44px;height:44px;flex:0 0 auto;border:0;border-radius:50%;background:var(--ustr-accent);color:#fff;cursor:pointer}
        .ustr-player .ustr-play:hover{filter:brightness(1.1)}
        .ustr-player .ustr-ico{width:22px;height:22px;fill:currentColor}
        .ustr-player .ustr-ico-stop{display:none}
        .ustr-player.playing .ustr-ico-play{display:none}
        .ustr-player.playing .ustr-ico-stop{display:block}
        .ustr-player .ustr-info{display:flex;flex-direction:column;min-width:0;flex:1 1 auto}
        .ustr-player .ustr-lamp{font-size:10px;font-weight:700;letter-spacing:.08em;text-transform:uppercase;color:#a0a0a0}
        .ustr-player .ustr-lamp.on{color:var(--ustr-accent)}
        .ustr-player .ustr-title{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:15px}
        .ustr-player .ustr-artist{overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:12px;color:#b0b0b0}
        .ustr-player .ustr-vol{display:flex;align-items:center;gap:6px;flex:0 0 auto;color:#b0b0b0}
        .ustr-player .ustr-vol svg{width:18px;height:18px;fill:currentColor}
        .ustr-player .ustr-vol input{width:70px;accent-color:var(--ustr-accent)}
        .ustr-float{position:fixed;left:16px;right:16px;bottom:16px;z-index:9999;display:flex;justify-content:center;pointer-events:none}
        .ustr-float .ustr-player{pointer-events:auto;border:1px solid #3a3a3a}
        @media (max-width:520px){.ustr-player .ustr-vol{display:none}}
        </style>
        <?php
    }

    public static function printFooter()
    {
        $s = self::settings();
        if (!empty($s['show_float'])) {
            echo '<div class="ustr-float">' . self::playerHtml() . '</div>';
        }
        ?>
        <script id="ustreamus-radio-player-js">
        (function () {
            var players = Array.prototype.slice.call(document.querySelectorAll('.ustr-player'));
            if (!players.length) return;
            var audio = new Audio();
            audio.preload = 'none';
            var appUrl = '';
            var streamUrl = '';
            var want = false;
            var retry = null;

            function each(fn) { players.forEach(fn); }

            function setPlaying(playing) {
                each(function (el) {
                    el.classList.toggle('playing', playing);
                    var b = el.querySelector('.ustr-play');
                    if (b) b.setAttribute('aria-label', playing ? 'Stop the station' : 'Play the station');
                });
            }
            function setTitle(title, artist) {
                each(function (el) {
                    var t = el.querySelector('.ustr-title');
                    var a = el.querySelector('.ustr-artist');
                    if (t && title) t.textContent = title;
                    if (a && artist !== undefined) a.textContent = artist || '';
                });
            }
            function setLamp(text, on) {
                each(function (el) {
                    var lamp = el.querySelector('.ustr-lamp');
                    if (lamp) { lamp.textContent = text; lamp.classList.toggle('on', !!on); }
                });
            }
            function start() {
                if (!streamUrl) { setLamp('No stream set', false); return; }
                want = true;
                clearTimeout(retry);
                audio.src = streamUrl + (streamUrl.indexOf('?') === -1 ? '?' : '&') + 't=' + Date.now();
                var p = audio.play();
                if (p && p.catch) p.catch(function (err) { if (err && err.name === 'NotAllowedError') { want = false; setPlaying(false); } });
                setPlaying(true);
            }
            function stop() {
                want = false;
                clearTimeout(retry);
                audio.pause();
                audio.removeAttribute('src');
                audio.load();
                setPlaying(false);
            }
            function again() {
                if (!want) return;
                clearTimeout(retry);
                retry = setTimeout(start, 3000);
            }
            audio.addEventListener('error', again);
            audio.addEventListener('ended', again);
            ['playing', 'waiting', 'pause'].forEach(function (ev) {
                audio.addEventListener(ev, function () { setPlaying(want && !audio.paused); });
            });

            var savedVol = null;
            try { savedVol = localStorage.getItem('ustrVol'); } catch (e) {}
            if (savedVol !== null) audio.volume = Number(savedVol) / 100;

            players.forEach(function (el) {
                if (!appUrl && el.dataset.app) appUrl = el.dataset.app.replace(/\/+$/, '');
                if (!streamUrl && el.dataset.stream) streamUrl = el.dataset.stream;
                var btn = el.querySelector('.ustr-play');
                if (btn) btn.addEventListener('click', function () { if (want) { stop(); } else { start(); } });
                var vol = el.querySelector('.ustr-vol input');
                if (vol) {
                    if (savedVol !== null) vol.value = savedVol;
                    vol.addEventListener('input', function () {
                        audio.volume = vol.value / 100;
                        try { localStorage.setItem('ustrVol', vol.value); } catch (e) {}
                    });
                }
            });

            function poll() {
                if (!appUrl) return;
                fetch(appUrl + '/api/public-routes/now', { cache: 'no-store' })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(function (data) {
                        if (!data) return;
                        if (!streamUrl && data.streamUrl) streamUrl = data.streamUrl;
                        var t = data.track;
                        if (t && t.title) {
                            setTitle(t.title, t.artist || '');
                            setLamp(data.onAir ? 'On air' : 'Last played', data.onAir);
                        } else if (data.station && data.station.name) {
                            setTitle(data.station.name, data.station.tagline || '');
                        }
                    })
                    .catch(function () {})
                    .then(function () { setTimeout(poll, 15000); });
            }
            poll();
        })();
        </script>
        <?php
    }
}

Ustreamus_Radio_Player::init();