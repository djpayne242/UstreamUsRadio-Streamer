<?php
/**
 * Plugin Name: UstreamUsRadio Player 1.0.0
 * Description: Live player for UstreamUsRadio: sticky bottom bar, big play button and now-playing straight from the station app.
 * Version: 1.0.0
 * Requires at least: 5.0
 * Requires PHP: 7.4
 * Author: UstreamUs Radio
 * License: GPL-2.0-or-later
 * Text Domain: ustreamusradio
 */

if (!defined('ABSPATH')) {
    exit;
}

class UstreamusRadio_Player
{
    const OPTION = 'ustreamus_radio_player';
    const VERSION = '1.0.0';
    const DEFAULT_APP = 'https://stream-pro-radio.base44.app';

    public static function init()
    {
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

    public static function settingsPage()
    {
        if (!current_user_can('manage_options')) {
            return;
        }
        $s = self::settings();
        $opt = self::OPTION;
        ?>
        <div class="wrap">
            <h1>UstreamUsRadio Player 1.0.0</h1>
            <p>The sticky player bar and the big play button. It reads the stream address and now-playing from your station app.</p>
            <form method="post" action="options.php">
                <?php settings_fields('ustreamusradio_player'); ?>
                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="usrp-app">Station app address</label></th>
                        <td>
                            <input id="usrp-app" class="regular-text" type="url" name="<?php echo esc_attr($opt); ?>[app_url]" value="<?php echo esc_attr($s['app_url']); ?>" placeholder="https://stream-pro-radio.base44.app" />
                            <p class="description">Address of your UstreamUsRadio app. The player asks it for the stream address and what is playing.</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="usrp-stream">Stream address</label></th>
                        <td>
                            <input id="usrp-stream" class="regular-text" type="url" name="<?php echo esc_attr($opt); ?>[stream_url]" value="<?php echo esc_attr($s['stream_url']); ?>" placeholder="http://ustreamusradio.live:8000/stream" />
                            <p class="description">Optional. Leave empty to use the Stream URL saved in the app settings.</p>
                        </td>
                    </tr>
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
        $s = self::settings();
        if (empty($s['show_bar'])) {
            return;
        }
        echo self::playerHtml();
    }

    public static function shortcode()
    {
        return self::playerHtml();
    }
}

UstreamusRadio_Player::init();