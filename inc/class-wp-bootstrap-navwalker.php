<?php
class WP_Bootstrap_Navwalker extends Walker_Nav_Menu {
    public function start_lvl( &$output, $depth = 0, $args = null ) {
        $indent = str_repeat("\t", $depth);
        $output .= "\n$indent<ul class=\"dropdown-menu\">\n";
    }

    public function start_el(  &$output, $item, $depth = 0, $args = null, $id = 0  ) {
        $indent = ( $depth ) ? str_repeat( "\t", $depth ) : '';
        $classes   = empty( $item->classes ) ? [] : (array) $item->classes;

        if (in_array('menu-item-has-children', $classes)) $classes[] = 'dropdown';

        $class_names = join( ' ', apply_filters( 'nav_menu_css_class', array_filter( $classes ), $item, $args ) );
        $output .= $indent . '<li class="' . esc_attr( $class_names ) . '">';

        $atts = [
            'title'  => ! empty( $item->attr_title ) ? $item->attr_title : '',
            'target' => ! empty( $item->target )     ? $item->target     : '',
            'rel'    => ! empty( $item->xfn )        ? $item->xfn        : '',
            'href'   => ! empty( $item->url )        ? $item->url        : '',
        ];

        if (in_array('menu-item-has-children', $classes)) {
            $atts['class'] = 'nav-link dropdown-toggle';
            $atts['data-bs-toggle'] = 'dropdown';
        } else {
            $atts['class'] = $depth ? 'dropdown-item' : 'nav-link';
        }

        $attributes = '';
        foreach ( $atts as $attr => $value ) {
            if ( ! empty( $value ) ) {
                $attributes .= ' ' . $attr . '="' . esc_attr( $value ) . '"';
            }
        }

        $title = apply_filters( 'the_title', $item->title, $item->ID );
        $item_output  = $args->before;
        $item_output .= '<a'. $attributes .'>';
        $item_output .= $args->link_before . $title . $args->link_after;
        $item_output .= '</a>';
        $item_output .= $args->after;
        $output .= $item_output;
    }
}
