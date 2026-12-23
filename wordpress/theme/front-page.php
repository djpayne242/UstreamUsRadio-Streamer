<?php
get_header();

$shows = ustreamus_schedule();
$now = ustreamus_now_data();
$on_air = ustreamus_current_show($shows);
$next = ustreamus_next_show($shows);
$hero = ustreamus_station_hero();
$tagline = ustreamus_station_tagline();
$track = isset($now['track']) && is_array($now['track']) ? $now['track'] : array();
$recent = isset($now['recent']) && is_array($now['recent']) ? $now['recent'] : array();
$by_day = ustreamus_shows_by_day($shows);
$days = ustreamus_day_names();
$order = ustreamus_day_order();
$hero_bg = 'https://images.unsplash.com/photo-1496442226666-8d4d0e62e6e9?auto=format&fit=crop&w=2000&q=75';
?>
<main id="primary" class="usr-main">

    <section class="usr-hero">
        <div class="usr-hero__bg" style="background-image:url('<?php echo esc_url($hero_bg); ?>')"></div>
        <div class="usr-hero__shade"></div>
        <div class="usr-hero__inner">
            <p class="usr-livebar" data-usrp-live><span class="usr-livebar__dot"></span> Now live</p>
            <h1 class="usr-hero__title">
                <span class="usr-hero__name"><?php echo esc_html($hero['name']); ?></span>
                <span class="usr-hero__script"><?php echo esc_html($hero['script']); ?></span>
            </h1>
            <p class="usr-hero__tag"><?php echo esc_html($tagline); ?></p>

            <button type="button" class="usr-bigplay" data-usrp-toggle aria-label="Play the station">
                <svg class="usr-i-play" viewBox="0 0 24 24" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                <svg class="usr-i-pause" viewBox="0 0 24 24" aria-hidden="true"><path d="M6 5h4v14H6zm8 0h4v14h-4z"/></svg>
            </button>

            <div class="usr-cards">
                <article class="usr-card">
                    <p class="usr-card__k">Now <em>on air</em></p>
                    <div class="usr-card__row">
                        <img class="usr-card__thumb" src="<?php echo esc_url(ustreamus_show_image(0)); ?>" alt="" />
                        <div>
                            <p class="usr-card__t"><?php echo esc_html($on_air ? $on_air['name'] : ustreamus_station_name()); ?></p>
                            <p class="usr-card__s"><?php echo esc_html($on_air && !empty($on_air['presenter']) ? $on_air['presenter'] : $tagline); ?></p>
                        </div>
                    </div>
                </article>
                <article class="usr-card">
                    <p class="usr-card__k">Coming <em>next</em></p>
                    <div class="usr-card__row">
                        <img class="usr-card__thumb" src="<?php echo esc_url(ustreamus_show_image(1)); ?>" alt="" />
                        <div>
                            <p class="usr-card__t"><?php echo esc_html($next ? $next['name'] : 'Around the clock music'); ?></p>
                            <p class="usr-card__s"><?php echo esc_html($next ? $days[(int) $next['day_of_week']] . ' at ' . ustreamus_time_label($next['start_time']) : $tagline); ?></p>
                        </div>
                    </div>
                </article>
                <article class="usr-card">
                    <p class="usr-card__k">Song <em>playing</em></p>
                    <div class="usr-card__row">
                        <img class="usr-card__thumb" data-usrp-card-cover alt="" />
                        <div>
                            <p class="usr-card__t" data-usrp-card-title><?php echo esc_html(!empty($track['title']) ? $track['title'] : 'Live stream'); ?></p>
                            <p class="usr-card__s" data-usrp-card-artist><?php echo esc_html(!empty($track['artist']) ? $track['artist'] : ustreamus_station_name()); ?></p>
                        </div>
                    </div>
                </article>
            </div>
        </div>
    </section>

    <section id="shows" class="usr-sec usr-sec--alt">
        <div class="usr-wrap">
            <h2 class="usr-h2">Our <span>shows</span></h2>
            <p class="usr-lead">Presenters and programmes from the <?php echo esc_html(ustreamus_station_name()); ?> weekly line-up.</p>
            <div class="usr-grid">
                <?php if (empty($shows)) { ?>
                    <p class="usr-empty">Shows are coming soon.</p>
                <?php } else { ?>
                    <?php foreach ($shows as $i => $show) { ?>
                        <article class="usr-tile">
                            <img src="<?php echo esc_url(ustreamus_show_image($i)); ?>" alt="" loading="lazy" />
                            <div class="usr-tile__body">
                                <span class="usr-show__tag"><?php echo esc_html($days[(int) $show['day_of_week']]); ?></span>
                                <h3 class="usr-tile__t"><?php echo esc_html($show['name']); ?></h3>
                                <p class="usr-show__time"><?php echo esc_html(ustreamus_time_range($show)); ?></p>
                                <?php if (!empty($show['presenter'])) { ?>
                                    <p class="usr-show__p"><?php echo esc_html($show['presenter']); ?></p>
                                <?php } ?>
                                <?php if (!empty($show['notes'])) { ?>
                                    <p class="usr-tile__d"><?php echo esc_html($show['notes']); ?></p>
                                <?php } ?>
                            </div>
                        </article>
                    <?php } ?>
                <?php } ?>
            </div>
        </div>
    </section>

    <section id="schedule" class="usr-sec">
        <div class="usr-wrap">
            <h2 class="usr-h2">Weekly <span>schedule</span></h2>
            <div class="usr-tabs" role="tablist">
                <?php $usr_first = true; foreach ($order as $d) { ?>
                    <button type="button" class="usr-tab<?php echo $usr_first ? ' is-active' : ''; ?>" data-usr-tab="<?php echo esc_attr($d); ?>" role="tab"><?php echo esc_html($days[$d]); ?></button>
                <?php $usr_first = false; } ?>
            </div>
            <?php $usr_first = true; foreach ($order as $d) { ?>
                <div class="usr-day<?php echo $usr_first ? ' is-active' : ''; ?>" data-usr-day="<?php echo esc_attr($d); ?>">
                    <?php $usr_list = isset($by_day[$d]) ? $by_day[$d] : array(); ?>
                    <?php if (empty($usr_list)) { ?>
                        <p class="usr-empty">Automation all day. No shows scheduled.</p>
                    <?php } else { ?>
                        <?php foreach ($usr_list as $i => $show) { ?>
                            <article class="usr-show">
                                <img class="usr-show__img" src="<?php echo esc_url(ustreamus_show_image($i + $d)); ?>" alt="" loading="lazy" />
                                <div class="usr-show__body">
                                    <span class="usr-show__tag"><?php echo esc_html($days[$d]); ?></span>
                                    <h3 class="usr-show__t"><?php echo esc_html($show['name']); ?></h3>
                                    <p class="usr-show__time"><?php echo esc_html(ustreamus_time_range($show)); ?></p>
                                    <?php if (!empty($show['presenter'])) { ?>
                                        <p class="usr-show__p">Presented by <?php echo esc_html($show['presenter']); ?></p>
                                    <?php } ?>
                                    <?php if (!empty($show['notes'])) { ?>
                                        <p class="usr-show__p"><?php echo esc_html($show['notes']); ?></p>
                                    <?php } ?>
                                </div>
                            </article>
                        <?php } ?>
                    <?php } ?>
                </div>
            <?php $usr_first = false; } ?>
        </div>
    </section>

    <section id="songs" class="usr-sec usr-sec--alt">
        <div class="usr-wrap">
            <h2 class="usr-h2">Recently <span>played</span></h2>
            <div class="usr-songs">
                <?php if (empty($recent)) { ?>
                    <p class="usr-empty">Nothing played yet.</p>
                <?php } else { ?>
                    <?php foreach ($recent as $i => $item) { ?>
                        <div class="usr-song">
                            <span class="usr-song__n"><?php echo esc_html(str_pad($i + 1, 2, '0', STR_PAD_LEFT)); ?></span>
                            <span class="usr-song__t"><?php echo esc_html(isset($item['title']) ? $item['title'] : ''); ?></span>
                            <span class="usr-song__a"><?php echo esc_html(isset($item['artist']) ? $item['artist'] : ''); ?></span>
                        </div>
                    <?php } ?>
                <?php } ?>
            </div>
        </div>
    </section>

    <section id="news" class="usr-sec">
        <div class="usr-wrap">
            <h2 class="usr-h2">Latest <span>news</span></h2>
            <?php $usr_posts = get_posts(array('numberposts' => 3)); ?>
            <?php if (empty($usr_posts)) { ?>
                <p class="usr-empty">No news yet.</p>
            <?php } else { ?>
                <div class="usr-news">
                    <?php foreach ($usr_posts as $usr_post) { setup_postdata($usr_post); ?>
                        <article class="usr-tile">
                            <?php if (has_post_thumbnail($usr_post)) { ?>
                                <a href="<?php echo esc_url(get_permalink($usr_post)); ?>"><?php echo get_the_post_thumbnail($usr_post, 'medium_large'); ?></a>
                            <?php } ?>
                            <div class="usr-tile__body">
                                <span class="usr-show__tag"><?php echo esc_html(get_the_date('', $usr_post)); ?></span>
                                <h3 class="usr-tile__t"><a href="<?php echo esc_url(get_permalink($usr_post)); ?>"><?php echo esc_html(get_the_title($usr_post)); ?></a></h3>
                                <p class="usr-tile__d"><?php echo esc_html(wp_trim_words(get_the_excerpt($usr_post), 22)); ?></p>
                            </div>
                        </article>
                    <?php } wp_reset_postdata(); ?>
                </div>
            <?php } ?>
        </div>
    </section>

    <section id="contacts" class="usr-sec usr-sec--alt">
        <div class="usr-wrap usr-contact">
            <h2 class="usr-h2">Get in <span>touch</span></h2>
            <p class="usr-lead">Requests, shout-outs, advertising and everything else at <?php echo esc_html(ustreamus_station_name()); ?>.</p>
            <div class="usr-contact__row">
                <a class="usr-btn-red" href="mailto:<?php echo esc_attr(get_option('admin_email')); ?>">Email the station</a>
                <a class="usr-btn-line" href="<?php echo esc_url(ustreamus_app_url()); ?>">Open the studio app</a>
            </div>
        </div>
    </section>

</main>
<?php get_footer(); ?>