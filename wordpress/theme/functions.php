<?php
if (!defined('ABSPATH')) {
    exit;
}

define('USTREAMUS_THEME_VERSION', '1.0.0');

function ustreamus_setup()
{
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo', array('height' => 64, 'width' => 240, 'flex-height' => true, 'flex-width' => true));
    register_nav_menus(array('primary' => 'Primary menu'));
}
add_action('after_setup_theme', 'ustreamus_setup');

function ustreamus_assets()
{
    wp_enqueue_style('ustreamus-fonts', 'https://fonts.googleapis.com/css2?family=Inter+Tight:wght@400;500;600;700;800;900&family=Permanent+Marker&display=swap', array(), null);
    wp_enqueue_style('ustreamus-style', get_stylesheet_uri(), array('ustreamus-fonts'), USTREAMUS_THEME_VERSION);
    wp_enqueue_script('ustreamus-theme', get_template_directory_uri() . '/assets/theme.js', array(), USTREAMUS_THEME_VERSION, true);
}
add_action('wp_enqueue_scripts', 'ustreamus_assets');

function ustreamus_app_url()
{
    $opts = get_option('ustreamus_radio_player', array());
    $url = is_array($opts) && !empty($opts['app_url']) ? $opts['app_url'] : '';
    if (!$url) {
        $url = get_theme_mod('ustreamus_app_url', 'https://stream-pro-radio.base44.app');
    }
    return untrailingslashit($url);
}

function ustreamus_api($path)
{
    $key = 'ustreamus_api_' . md5($path);
    $cached = get_transient($key);
    if (is_array($cached)) {
        return $cached;
    }
    $response = wp_remote_get(ustreamus_app_url() . $path, array(
        'timeout' => 4,
        'headers' => array('Accept' => 'application/json'),
    ));
    if (is_wp_error($response)) {
        return array();
    }
    $data = json_decode(wp_remote_retrieve_body($response), true);
    if (!is_array($data)) {
        return array();
    }
    set_transient($key, $data, 60);
    return $data;
}

function ustreamus_now_data()
{
    return ustreamus_api('/api/public-routes/now');
}

function ustreamus_schedule()
{
    $data = ustreamus_api('/api/public-routes/schedule');
    return isset($data['shows']) && is_array($data['shows']) ? $data['shows'] : array();
}

function ustreamus_station_name()
{
    $data = ustreamus_now_data();
    return !empty($data['station']['name']) ? $data['station']['name'] : get_bloginfo('name');
}

function ustreamus_station_tagline()
{
    $data = ustreamus_now_data();
    return !empty($data['station']['tagline']) ? $data['station']['tagline'] : 'Streaming the islands, all day';
}

function ustreamus_station_hero()
{
    $name = ustreamus_station_name();
    if (preg_match('/^(.*?)(radio)$/i', $name, $m) && trim($m[1]) !== '') {
        return array('name' => trim($m[1]), 'script' => $m[2]);
    }
    return array('name' => $name, 'script' => 'Radio');
}

function ustreamus_minutes($time)
{
    $parts = explode(':', (string) $time);
    return ((int) $parts[0]) * 60 + (isset($parts[1]) ? (int) $parts[1] : 0);
}

function ustreamus_time_label($time)
{
    $parts = explode(':', (string) $time);
    if (count($parts) < 2) {
        return (string) $time;
    }
    $h = ((int) $parts[0]) % 24;
    $m = $parts[1];
    $suffix = $h >= 12 ? 'pm' : 'am';
    $hour = $h % 12 === 0 ? 12 : $h % 12;
    return $hour . ($m === '00' ? '' : ':' . $m) . ' ' . $suffix;
}

function ustreamus_time_range($show)
{
    return ustreamus_time_label($show['start_time']) . ' - ' . ustreamus_time_label($show['end_time']);
}

function ustreamus_day_names()
{
    return array(
        0 => 'Sunday',
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
    );
}

function ustreamus_day_order()
{
    return array(1, 2, 3, 4, 5, 6, 0);
}

function ustreamus_now_parts()
{
    $data = ustreamus_now_data();
    $tz = !empty($data['station']['timezone']) ? $data['station']['timezone'] : 'America/Nassau';
    try {
        $now = new DateTimeImmutable('now', new DateTimeZone($tz));
    } catch (Exception $e) {
        $now = new DateTimeImmutable('now');
    }
    return array(
        'day' => (int) $now->format('w'),
        'minutes' => ((int) $now->format('G')) * 60 + (int) $now->format('i'),
    );
}

function ustreamus_current_show($shows)
{
    $p = ustreamus_now_parts();
    foreach ($shows as $show) {
        $start = ustreamus_minutes($show['start_time']);
        $end = ustreamus_minutes($show['end_time']);
        $day = (int) $show['day_of_week'];
        if ($start === $end) {
            continue;
        }
        if ($start < $end) {
            if ($day === $p['day'] && $p['minutes'] >= $start && $p['minutes'] < $end) {
                return $show;
            }
        } else {
            if ($day === $p['day'] && $p['minutes'] >= $start) {
                return $show;
            }
            if ((($p['day'] + 6) % 7) === $day && $p['minutes'] < $end) {
                return $show;
            }
        }
    }
    return null;
}

function ustreamus_next_show($shows)
{
    $p = ustreamus_now_parts();
    $best = null;
    $best_delta = PHP_INT_MAX;
    foreach ($shows as $show) {
        $day = (int) $show['day_of_week'];
        $start = ustreamus_minutes($show['start_time']);
        $delta = (($day - $p['day'] + 7) % 7) * 1440 + $start - $p['minutes'];
        if ($delta <= 0) {
            $delta += 7 * 1440;
        }
        if ($delta < $best_delta) {
            $best_delta = $delta;
            $best = $show;
        }
    }
    return $best;
}

function ustreamus_shows_by_day($shows)
{
    $grouped = array();
    foreach ($shows as $show) {
        $day = (int) $show['day_of_week'];
        if (!isset($grouped[$day])) {
            $grouped[$day] = array();
        }
        $grouped[$day][] = $show;
    }
    foreach ($grouped as $day => $list) {
        usort($list, function ($a, $b) {
            return ustreamus_minutes($a['start_time']) - ustreamus_minutes($b['start_time']);
        });
        $grouped[$day] = $list;
    }
    return $grouped;
}

function ustreamus_show_image($index)
{
    $images = array(
        'https://images.unsplash.com/photo-1590602847861-f357a9332bbc?auto=format&fit=crop&w=800&q=70',
        'https://images.unsplash.com/photo-1478737270239-2f02b77fc618?auto=format&fit=crop&w=800&q=70',
        'https://images.unsplash.com/photo-1516280440614-37939bbacd81?auto=format&fit=crop&w=800&q=70',
        'https://images.unsplash.com/photo-1493225457124-a3eb161ffa5f?auto=format&fit=crop&w=800&q=70',
        'https://images.unsplash.com/photo-1501386761578-eac5c94b800a?auto=format&fit=crop&w=800&q=70',
        'https://images.unsplash.com/photo-1487180144351-b8472da7d491?auto=format&fit=crop&w=800&q=70',
    );
    return $images[$index % count($images)];
}