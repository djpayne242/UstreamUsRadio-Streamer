<?php
/**
 * Plugin Name: UstreamUsRadio Player
 * Description: Live player for UstreamUsRadio: stream settings in the WordPress backend, sticky bottom bar, big play button and now-playing straight from the station app.
 * Version: 1.2.1
 * Requires at least: 5.0
 * Requires PHP: 7.4
 * Author: UstreamUs Radio
 * License: GPL-2.0-or-later
 * Text Domain: ustreamusradio
 */

if (!defined('ABSPATH')) {
    exit;
}

class UstreamUs_Radio_Player
{
    const OPTION = 'ustreamus_radio_player';
    const VERSION = '1.2.1';
    const DEFAULT_APP = 'https://stream-pro-radio.base44.app';

    public static function init()
    {
        // An older single-file copy of this plugin may still be active; let it run alone.
        if (class_exists('UstreamusRadio_Player')) {
            return;
        }
        add_action('admin_menu', array(__CLASS__, 'adminMenu'));
        add_action('admin_init', array(__CLASS__, 'registerSettings'));
        add_action('wp_enqueue_scripts', array(__CLASS__, 'assets'));
        add_action('wp_footer', array(__CLASS__, 'renderPlayer'));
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
            'accent' => '#ff2d00',
            'show_bar' => 1,
        ));
    }

    public static function adminMenu()
    {
        add_menu_page(
            'UstreamUsRadio',
            'UstreamUsRadio',
            'manage_options',
            'ustreamusradio-player',
            array(__CLASS__, 'settingsPage'),
            'dashicons-format-audio',
            58
        );
        add_options_page(
            'UstreamUsRadio Player',
            'UstreamUsRadio Player',
            'manage_options',
            'ustreamusradio-player',
            array(__CLASS__, 'settingsPage')
        );
    }

    public static function registerSettings()
    {
        register_setting('ustreamusradio_player', self::OPTION, array(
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
            'accent' => preg_match('/^#[0-9a-fA-F]{3,6}$/', $accent) ? $accent : '#ff2d00',
            'show_bar' => empty($input['show_bar']) ? 0 : 1,
        );
    }

    // Reads the station app's public now-playing feed (also carries the app's Stream URL).
    public static function fetchNow($appUrl)
    {
        if (!$appUrl) {
            return array('error' => 'No station app address set.');
        }
        $res = wp_remote_get(untrailingslashit($appUrl) . '/api/public-routes/now', array(
            'timeout' => 8,
            'redirection' => 3,
        ));
        if (is_wp_error($res)) {
            return array('error' => $res->get_error_message());
        }
        $code = (int) wp_remote_retrieve_response_code($res);
        if ($code < 200 || $code >= 300) {
            return array('error' => 'HTTP ' . $code);
        }
        $data = json_decode(wp_remote_retrieve_body($res), true);
        if (!is_array($data)) {
            return array('error' => 'Unexpected answer from the app.');
        }
        return $data;
    }

    // Checks that the stream address answers in the browser (HTTP status and type).
    public static function probeStream($url)
    {
        if (!$url) {
            return array('ok' => false, 'msg' => 'No stream address set.');
        }
        $args = array('timeout' => 6, 'redirection' => 3, 'headers' => array('Icy-MetaData' => '0'));
        $res = wp_remote_head($url, $args);
        $code = is_wp_error($res) ? 0 : (int) wp_remote_retrieve_response_code($res);
        if (is_wp_error($res) || $code === 405 || $code === 501 || $code === 0) {
            // Some Icecast/Shoutcast mounts refuse HEAD: pull the first kilobyte instead.
            $args['limit_response_size'] = 1024;
            $res = wp_remote_get($url, $args);
        }
        if (is_wp_error($res)) {
            return array('ok' => false, 'msg' => $res->get_error_message());
        }
        $code = (int) wp_remote_retrieve_response_code($res);
        $type = (string) wp_remote_retrieve_header($res, 'content-type');
        return array(
            'ok' => $code >= 200 && $code < 400,
            'code' => $code,
            'type' => $type,
        );
    }

    public static function settingsPage()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $s = self::settings();
        $opt = self::OPTION;
        $now = self::fetchNow($s['app_url']);
        $appStream = (!empty($now['streamUrl']) && is_string($now['streamUrl'])) ? $now['streamUrl'] : '';
        $effective = $s['stream_url'] !== '' ? $s['stream_url'] : $appStream;
        $probe = $effective ? self::probeStream($effective) : null;
        $siteHttps = (is_ssl() || stripos(get_option('siteurl'), 'https://') === 0);
        ?>
        <div class="wrap">
            <h1>UstreamUsRadio Player <?php echo esc_html(self::VERSION); ?></h1>
            <p>The stream settings for the player on your website. The player bar, the big play button and the shortcode all play the stream set here (or the Stream URL saved in the app).</p>

            <form method="post" action="options.php">
                <?php settings_fields('ustreamusradio_player'); ?>
                <h2>Stream &amp; connection</h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="usrp-stream">Stream URL</label></th>
                        <td>
                            <input id="usrp-stream" class="large-text" type="url" name="<?php echo esc_attr($opt); ?>[stream_url]" value="<?php echo esc_attr($s['stream_url']); ?>" placeholder="http://localhost:8787/stream" />
                            <p class="description">The stream the player plays, for example http://localhost:8787/stream (the UstreamUsRadio Streamer) or https://ustreamusradio.live/stream. Leave empty to use the Stream URL saved in the station app (Settings → Live → Stream URL).</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="usrp-app">Station app address</label></th>
                        <td>
                            <input id="usrp-app" class="large-text" type="url" name="<?php echo esc_attr($opt); ?>[app_url]" value="<?php echo esc_attr($s['app_url']); ?>" placeholder="https://stream-pro-radio.base44.app" />
                            <p class="description">Connects the player to your UstreamUsRadio app: it asks the app what is playing, the recently played list, and the app's Stream URL when the field above is empty.</p>
                        </td>
                    </tr>
                </table>

                <h2>Player</h2>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="usrp-accent">Player colour</label></th>
                        <td>
                            <input id="usrp-accent" class="regular-text" type="text" name="<?php echo esc_attr($opt); ?>[accent]" value="<?php echo esc_attr($s['accent']); ?>" />
                            <p class="description">Accent colour for the play button. Hex value, for example #ff2d00.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Player bar</th>
                        <td>
                            <label><input type="checkbox" name="<?php echo esc_attr($opt); ?>[show_bar]" value="1" <?php checked($s['show_bar'], 1); ?> /> Show the sticky player bar at the bottom of every page</label>
                        </td>
                    </tr>
                </table>
                <?php submit_button(); ?>
            </form>

            <h2>Connection status</h2>
            <table class="widefat striped" style="max-width:820px">
                <tbody>
                    <tr>
                        <th style="width:220px">Station app</th>
                        <td>
                            <?php if (!empty($now['error'])) { ?>
                                <span style="color:#b32d2e">Not reachable: <?php echo esc_html($now['error']); ?></span>
                            <?php } else { ?>
                                <span style="color:#007a33">Connected</span>
                                <?php if (!empty($now['station']['name'])) { ?>
                                    &middot; Station: <strong><?php echo esc_html($now['station']['name']); ?></strong>
                                <?php } ?>
                                <?php if (!empty($now['track']['title'])) { ?>
                                    &middot; Now playing: <?php echo esc_html($now['track']['title']); ?>
                                <?php } ?>
                            <?php } ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Stream URL in the app</th>
                        <td>
                            <?php if ($appStream) { ?>
                                <code><?php echo esc_html($appStream); ?></code>
                            <?php } else { ?>
                                Not set in the app. Add one in the app under Settings → Live → Stream URL, or set the Stream URL above.
                            <?php } ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Stream the player plays</th>
                        <td>
                            <?php if ($effective) { ?>
                                <code><?php echo esc_html($effective); ?></code>
                                <em>(<?php echo $s['stream_url'] !== '' ? 'set here in WordPress' : 'from the app'; ?>)</em>
                            <?php } else { ?>
                                <span style="color:#b32d2e">No stream address yet.</span>
                            <?php } ?>
                        </td>
                    </tr>
                    <tr>
                        <th>Stream check</th>
                        <td>
                            <?php if (!$probe) { ?>
                                Set a Stream URL above to check it.
                            <?php } elseif (!empty($probe['ok'])) { ?>
                                <span style="color:#007a33">Reachable</span> &middot; HTTP <?php echo esc_html($probe['code']); ?><?php echo !empty($probe['type']) ? ' &middot; ' . esc_html($probe['type']) : ''; ?>
                            <?php } else { ?>
                                <span style="color:#b32d2e">Not reachable<?php echo isset($probe['code']) && $probe['code'] ? ' (HTTP ' . esc_html($probe['code']) . ')' : ''; ?>: <?php echo esc_html(isset($probe['msg']) ? $probe['msg'] : 'no answer'); ?></span>
                            <?php } ?>
                        </td>
                    </tr>
                    <?php if ($effective && $siteHttps && stripos($effective, 'http://') === 0) { ?>
                        <tr>
                            <th>Mixed content</th>
                            <td><span style="color:#b32d2e">This site is https, so browsers block an http stream. Use an https stream address.</span></td>
                        </tr>
                    <?php } ?>
                </tbody>
            </table>

            <?php if ($effective && !($siteHttps && stripos($effective, 'http://') === 0)) { ?>
                <h2>Hear it</h2>
                <p>Press play to check the stream in this browser:</p>
                <audio controls preload="none" src="<?php echo esc_attr($effective); ?>" style="width:100%;max-width:560px"></audio>
            <?php } ?>

            <h2>Shortcode</h2>
            <p>Place the player bar inside a page with <code>[ustreamus_player]</code>. Any element with the attribute <code>data-usrp-toggle</code> starts and stops the stream (the theme's big play button uses it).</p>
        </div>
        <?php
    }

    public static function assets()
    {
        wp_enqueue_style('ustreamusradio-player', plugins_url('assets/player.css', __FILE__), array(), self::VERSION);
        wp_enqueue_script('ustreamusradio-player', plugins_url('assets/player.js', __FILE__), array(), self::VERSION, true);
        $s = self::settings();
        wp_localize_script('ustreamusradio-player', 'UstreamusPlayer', array(
            'app' => untrailingslashit($s['app_url']),
            'stream' => $s['stream_url'],
        ));
    }

    public static function playerHtml()
    {
        $s = self::settings();
        $name = get_bloginfo('name');
        ob_start();
        ?>
        <div id="usrp" class="usrp" data-usrp-app="<?php echo esc_attr(untrailingslashit($s['app_url'])); ?>" data-usrp-stream="<?php echo esc_attr($s['stream_url']); ?>" style="--usrp-accent: <?php echo esc_attr($s['accent']); ?>">
            <div class="usrp__drawer" data-usrp-drawer hidden>
                <p class="usrp__drawer-h">Recently played</p>
                <ul class="usrp__list" data-usrp-recent></ul>
            </div>
            <div class="usrp__bar">
                <button type="button" class="usrp__play" data-usrp-toggle aria-label="Play">
                    <svg class="usrp__i-play" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                    <svg class="usrp__i-pause" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 5h4v14H6zm8 0h4v14h-4z"/></svg>
                </button>
                <div class="usrp__cover"><img data-usrp-cover alt="" /></div>
                <div class="usrp__meta">
                    <p class="usrp__title" data-usrp-title><?php echo esc_html($name); ?></p>
                    <p class="usrp__artist" data-usrp-artist>Press play to listen</p>
                </div>
                <p class="usrp__stats">Listeners: <span data-usrp-listeners>–</span></p>
                <div class="usrp__actions">
                    <button type="button" class="usrp__btn" data-usrp-prev aria-label="Restart stream"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M6 6h2v12H6zm3.5 6L18 18V6z"/></svg></button>
                    <button type="button" class="usrp__btn" data-usrp-next aria-label="Reconnect"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16 6h2v12h-2zM6 18l8.5-6L6 6z"/></svg></button>
                </div>
                <div class="usrp__time"><span data-usrp-time>00:00</span><span class="usrp__track"><span data-usrp-track></span></span></div>
                <div class="usrp__vol">
                    <button type="button" class="usrp__btn" data-usrp-mute aria-label="Mute"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 9v6h4l5 5V4L7 9H3zm13.5 3a4.5 4.5 0 0 0-2.5-4v8a4.5 4.5 0 0 0 2.5-4z"/></svg></button>
                    <input type="range" min="0" max="100" value="60" data-usrp-volume aria-label="Volume" />
                </div>
                <button type="button" class="usrp__listbtn" data-usrp-list aria-label="Recently played"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 6h13v2H3zm0 5h13v2H3zm0 5h9v2H3zm15-9v8.5a2.5 2.5 0 1 1-2-2.45V7l4-1v2z"/></svg></button>
            </div>
        </div>
        <?php
        return trim(ob_get_clean());
    }

    public static function renderPlayer()
    {
        if (class_exists('UstreamusRadio_Player')) {
            return;
        }
        $s = self::settings();
        if (empty($s['show_bar'])) {
            return;
        }
        echo self::playerHtml();
    }

    public static function shortcode()
    {
        if (class_exists('UstreamusRadio_Player')) {
            return '';
        }
        return self::playerHtml();
    }
}

UstreamUs_Radio_Player::init();