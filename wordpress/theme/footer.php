<?php $usr_hero = ustreamus_station_hero(); ?>
<footer class="usr-foot">
    <div class="usr-wrap">
        <p class="usr-foot__logo"><?php echo esc_html($usr_hero['name']); ?> <span class="usr-logo__script"><?php echo esc_html($usr_hero['script']); ?></span></p>
        <p class="usr-foot__tag"><?php echo esc_html(ustreamus_station_tagline()); ?></p>
        <p class="usr-foot__copy">&copy; <?php echo esc_html(date_i18n('Y')); ?> <?php echo esc_html(ustreamus_station_name()); ?>. All rights reserved.</p>
    </div>
</footer>
<?php wp_footer(); ?>
</body>
</html>