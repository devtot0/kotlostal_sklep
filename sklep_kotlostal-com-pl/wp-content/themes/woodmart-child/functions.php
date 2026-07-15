<?php
/**
 * Enqueue script and styles for child theme
 */
function woodmart_child_enqueue_styles() {
	wp_enqueue_style( 'child-style', get_stylesheet_directory_uri() . '/style.css', array( 'woodmart-style' ), woodmart_get_theme_info( 'Version' ) );
}
add_action( 'wp_enqueue_scripts', 'woodmart_child_enqueue_styles', 10010 );

// Przeniesienie atrybutów do meta sekcji produktu
add_action( 'woocommerce_product_meta_end', 'custom_show_product_attributes_in_meta' );
function custom_show_product_attributes_in_meta() {
    global $product;

    // Pobierz atrybuty
    $attributes = $product->get_attributes();
    if ( ! $attributes ) {
        return;
    }

    echo '<div class="product-attributes-meta" style="margin-top: 10px;">';
    echo '<h4>' . __( 'Atrybuty:', 'woocommerce' ) . '</h4>';
    echo '<ul class="product-attributes-list" style="list-style:none; margin:0; padding:0;">';

    foreach ( $attributes as $attribute ) {
        $name  = wc_attribute_label( $attribute->get_name() );
        $values = array();

        if ( $attribute->is_taxonomy() ) {
            $terms = wp_get_post_terms( $product->get_id(), $attribute->get_name(), 'all' );
            foreach ( $terms as $term ) {
                $values[] = $term->name;
            }
        } else {
            $values = $attribute->get_options();
        }

        echo '<li><strong>' . esc_html( $name ) . ':</strong> ' . esc_html( implode( ', ', $values ) ) . '</li>';
    }

    echo '</ul>';
    echo '</div>';
}