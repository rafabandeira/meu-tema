<?php get_header(); ?>

<div class="row">
    <div class="col-md-8">
        <?php if ( have_posts() ) : ?>
            <?php while ( have_posts() ) : the_post(); ?>
                
                <article <?php post_class('mb-5'); ?>>
                    <h1 class="mb-3"><?php the_title(); ?></h1>
                    <p class="text-muted mb-4"><?php echo get_the_date(); ?> | <?php the_author_posts_link(); ?></p>

                    <?php if ( has_post_thumbnail() ) : ?>
                        <div class="mb-4">
                            <?php the_post_thumbnail( 'large', ['class' => 'img-fluid rounded'] ); ?>
                        </div>
                    <?php endif; ?>

                    <div class="content"><?php the_content(); ?></div>

                    <div class="mt-4">
                        <?php the_tags( '<span class="badge bg-primary me-2">', '</span><span class="badge bg-primary me-2">', '</span>' ); ?>
                    </div>

                    <nav class="mt-5 d-flex justify-content-between">
                        <div><?php previous_post_link('%link', '← Post Anterior'); ?></div>
                        <div><?php next_post_link('%link', 'Próximo Post →'); ?></div>
                    </nav>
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
