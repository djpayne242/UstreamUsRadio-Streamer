<!doctype html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>
<?php $usr_hero = ustreamus_station_hero(); ?>
<header class="usr-head" id="usr-head">
    <div class="usr-head__in">
        <a class="usr-logo" href="<?php echo esc_url(home_url('/')); ?>" aria-label="<?php echo esc_attr(get_bloginfo('name')); ?>">
            <?php if (has_custom_logo()) { the_custom_logo(); } else { ?>
                <span class="usr-logo__name"><?php echo esc_html($usr_hero['name']); ?></span>
                <span class="usr-logo__script"><?php echo esc_html($usr_hero['script']); ?></span>
            <?php } ?>
        </a>

        <nav class="usr-nav" aria-label="Main menu">
            <a href="<?php echo esc_url(home_url('/')); ?>">Home</a>
            <a href="#shows">Shows</a>
            <a href="#schedule">Schedule</a>
            <a href="#songs">Songs</a>
            <a href="#news">News</a>
            <a href="#contacts">Contacts</a>
        </nav>

        <div class="usr-head__right">
            <a class="usr-soc" href="#" aria-label="TikTok"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M16.6 5.82A4.28 4.28 0 0 1 15.54 3h-3.09v12.4a2.59 2.59 0 1 1-1.84-2.48V9.77a5.66 5.66 0 1 0 4.93 5.62V8.9a7.35 7.35 0 0 0 4.46 1.5V7.31a4.24 4.24 0 0 1-3.4-1.49z"/></svg></a>
            <a class="usr-soc" href="#" aria-label="Instagram"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M7.8 2h8.4A5.8 5.8 0 0 1 22 7.8v8.4a5.8 5.8 0 0 1-5.8 5.8H7.8A5.8 5.8 0 0 1 2 16.2V7.8A5.8 5.8 0 0 1 7.8 2zm0 2A3.8 3.8 0 0 0 4 7.8v8.4A3.8 3.8 0 0 0 7.8 20h8.4a3.8 3.8 0 0 0 3.8-3.8V7.8A3.8 3.8 0 0 0 16.2 4H7.8zm9.3 1.5a1.2 1.2 0 1 1 0 2.4 1.2 1.2 0 0 1 0-2.4zM12 7a5 5 0 1 1 0 10 5 5 0 0 1 0-10zm0 2a3 3 0 1 0 0 6 3 3 0 0 0 0-6z"/></svg></a>
            <a class="usr-soc" href="#" aria-label="Facebook"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M13.5 22v-8h2.7l.4-3.1h-3.1V8.9c0-.9.3-1.5 1.6-1.5h1.6V4.6c-.3 0-1.3-.1-2.4-.1-2.4 0-4 1.5-4 4.2v2.2H7.6V14h2.7v8h3.2z"/></svg></a>
            <button type="button" class="usr-btn-red" data-usrp-toggle aria-label="Play the station">Listen live</button>
        </div>
    </div>
</header>