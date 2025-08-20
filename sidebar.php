<?php if ( is_active_sidebar( 'sidebar-principal' ) ) : ?>
    <aside class="sidebar">
        <?php dynamic_sidebar( 'sidebar-principal' ); ?>
    </aside>
<?php else : ?>
    <aside class="sidebar">
        <div class="widget">
            <h3 class="widget-title"><?php _e( 'Barra Lateral', 'meu-tema' ); ?></h3>
            <p><?php _e( 'Adicione widgets em Aparência > Widgets.', 'meu-tema' ); ?></p>
        </div>
    </aside>
<?php endif; ?>
