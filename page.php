<?php get_header(); ?>

<div class="row">
    <div class="col-md-8">
        <?php if ( have_posts() ) : ?>
            <?php while ( have_posts() ) : the_post(); ?>
                <article <?php post_class('mb-5'); ?>>
                    <h1 class="mb-4"><?php the_title(); ?></h1>
                    <div class="content"><?php the_content(); ?></div>
                </article>

                <?php if ( comments_open() || get_comments_number() ) : ?>
                    <div class="comments mt-5">
                        <?php comments_template(); ?>
                    </div>
                <?php endif; ?>
            <?php endwhile; ?>
        <?php endif; ?>
    </div>

    <div class="col-md-4">
        <?php get_sidebar(); ?>
    </div>
</div>

<?php get_footer(); ?>
