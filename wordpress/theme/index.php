<?php get_header(); ?>
<main id="primary" class="usr-main usr-page">
    <div class="usr-wrap">
        <h1 class="usr-page__h"><?php echo esc_html(get_bloginfo('name')); ?></h1>
        <?php if (have_posts()) { ?>
            <?php while (have_posts()) { the_post(); ?>
                <article class="usr-post">
                    <h2><a href="<?php the_permalink(); ?>"><?php the_title(); ?></a></h2>
                    <div class="usr-post__c"><?php the_excerpt(); ?></div>
                </article>
            <?php } ?>
        <?php } else { ?>
            <p class="usr-empty">Nothing here yet.</p>
        <?php } ?>
    </div>
</main>
<?php get_footer(); ?>