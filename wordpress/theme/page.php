<?php get_header(); ?>
<main id="primary" class="usr-main usr-page">
    <div class="usr-wrap">
        <?php while (have_posts()) { the_post(); ?>
            <article class="usr-post">
                <h1 class="usr-page__h"><?php the_title(); ?></h1>
                <div class="usr-post__c"><?php the_content(); ?></div>
            </article>
        <?php } ?>
    </div>
</main>
<?php get_footer(); ?>