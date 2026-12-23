<?php
/**
 * Plugin Name: Lesson Progress Tracker
 * Description: Organize public lessons by course with private completion status for each learner.
 * Version: 1.0.1
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Carlos Martínez Romero
 * Author URI: https://carlosmr.com
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: lesson-progress-tracker
 * Domain Path: /languages
 */

namespace CarlosMR\cmr_lesson;

defined( 'ABSPATH' ) || exit;

add_action( 'init', static function () {
    // WordPress 6.8+ discovers Domain Path. Older standalone ZIPs need an es_ES fallback.
    if ( version_compare( get_bloginfo( 'version' ), '6.8', '>=' ) || 'es_ES' !== determine_locale() ) return;
    if ( is_textdomain_loaded( 'lesson-progress-tracker' ) || is_readable( WP_LANG_DIR . '/plugins/lesson-progress-tracker-es_ES.mo' ) ) return;
    load_textdomain( 'lesson-progress-tracker', __DIR__ . '/languages/lesson-progress-tracker-es_ES.mo' );
}, 0 );

const TYPE = 'cmr_lesson';
const TOPIC = 'cmr_lesson_topic';

function register_content() {
    register_post_type( TYPE, array(
        'labels' => array( 'name' => __('Lessons', 'lesson-progress-tracker'), 'singular_name' => __('Lesson', 'lesson-progress-tracker'), 'add_new_item' => __('Lesson', 'lesson-progress-tracker') ),
        'public' => true, 'show_ui' => true, 'show_in_rest' => true,
        'has_archive' => false, 'rewrite' => false,
        'menu_icon' => 'dashicons-book-alt',
        'supports' => array( 'title', 'editor', 'excerpt', 'thumbnail', 'revisions', 'page-attributes' ),
    ) );
    register_taxonomy( TOPIC, TYPE, array(
        'label' => __('Courses', 'lesson-progress-tracker'), 'hierarchical' => true, 'show_admin_column' => true,
        'public' => false, 'show_ui' => true, 'show_in_rest' => true, 'rewrite' => false,
    ) );
}
add_action( 'init', __NAMESPACE__ . '\\register_content' );


function progress_key( $id ) {
    return '_cmr_done_' . ( is_multisite() ? get_current_blog_id() . '_' : '' ) . absint( $id );
}

function details( $id ) {
    if ( ! is_user_logged_in() ) return '<a href="' . esc_url( wp_login_url( get_permalink( $id ) ) ) . '">' . esc_html( __('Sign in to save progress', 'lesson-progress-tracker') ) . '</a>';
    $done = get_user_meta( get_current_user_id(), progress_key( $id ), true );
    $html = '<form method="post" action="' . esc_url( admin_url( 'admin-post.php' ) ) . '">'
        . '<input type="hidden" name="cmr_check" value="' . esc_attr( wp_create_nonce( 'cmr_lesson_' . $id ) ) . '">'
        . '<input type="hidden" name="action" value="cmr_progress"><input type="hidden" name="lesson" value="' . absint( $id ) . '">'
        . '<button name="done" value="' . ( $done ? '0' : '1' ) . '">' . esc_html( $done ? __('Completed · Undo', 'lesson-progress-tracker') : __('Mark complete', 'lesson-progress-tracker') ) . '</button></form>';
    return $html;
}

add_filter( 'the_content', static function ( $content ) {
    if ( ! is_singular( TYPE ) || ! in_the_loop() || ! is_main_query() || post_password_required() ) return $content;
    return $content . '<div class="cmr-lesson">' . details( get_the_ID() ) . '</div>';
} );

// Public, read-only filters must also work in bookmarks and cached pages.
add_filter( 'query_vars', static function ( $vars ) {
    $vars[] = 'cmr_lesson_page';
    return $vars;
} );

function param( $key ) {
    $value = get_query_var( $key, '' );
    return is_string( $value ) ? sanitize_text_field( wp_unslash( $value ) ) : '';
}

add_shortcode( 'cmr_lessons', static function ( $atts ) {
    static $busy = false;
    if ( $busy ) return '';
    $busy = true;
    $limit = min( 50, max( 1, absint( $atts['limit'] ?? 12 ) ) );
    $page = max( 1, absint( param( 'cmr_lesson_page' ) ) );
    $topic = sanitize_title( $atts['topic'] ?? '' );
    $args = array(
        'post_type' => TYPE, 'post_status' => 'publish', 'has_password' => false,
        'no_found_rows' => true,
        'orderby' => array( 'menu_order' => 'ASC', 'title' => 'ASC', 'ID' => 'ASC' ),
    );
    $html = '<section class="cmr-lesson">';

    if ( $topic ) $args['tax_query'] = array( array( 'taxonomy' => TOPIC, 'field' => 'slug', 'terms' => $topic ) );

    // One extra result tells us whether to offer Next without counting every match.
    $args['posts_per_page'] = $limit + 1;
    $args['offset'] = ( $page - 1 ) * $limit;
    $list = new \WP_Query( $args );
    $has_more = count( $list->posts ) > $limit;
    $items = array_slice( $list->posts, 0, $limit );

    if ( is_user_logged_in() ) {
        $done = 0;
        $first = 0;
        foreach ( $items as $lesson ) {
            if ( get_user_meta( get_current_user_id(), progress_key( $lesson->ID ), true ) ) $done++;
            elseif ( ! $first ) $first = $lesson->ID;
        }
        $html .= '<p>' . esc_html( __('Completed on this page', 'lesson-progress-tracker') ) . ' ' . $done . '/' . count( $items ) . '</p>';
        if ( $first ) $html .= '<a href="' . esc_url( get_permalink( $first ) ) . '">' . esc_html( __('Continue', 'lesson-progress-tracker') ) . '</a>';
    }
    if ( ! $items ) $html .= '<p>' . esc_html( __('No results.', 'lesson-progress-tracker') ) . '</p>';
    foreach ( $items as $item ) {
        $id = $item->ID;
        $title = esc_html( get_the_title( $id ) );
        $html .= '<article style="margin-block:1.5em;padding-block:1em;border-bottom:1px solid currentColor">' . get_the_post_thumbnail( $id, 'medium' )
            . '<h3><a href="' . esc_url( get_permalink( $id ) ) . '">' . $title . '</a></h3>'
            . wpautop( esc_html( get_the_excerpt( $item ) ) ) . details( $id ) . '</article>';
    }
    if ( $page > 1 ) $html .= '<a href="' . esc_url( add_query_arg( 'cmr_lesson_page', $page - 1 ) ) . '">' . esc_html( __('Previous', 'lesson-progress-tracker') ) . '</a> ';
    if ( $has_more ) $html .= '<a href="' . esc_url( add_query_arg( 'cmr_lesson_page', $page + 1 ) ) . '">' . esc_html( __('Next', 'lesson-progress-tracker') ) . '</a>';
    $busy = false;
    return $html . '</section>';
} );


add_action( 'admin_post_cmr_progress', static function () {
    $id = absint( $_POST['lesson'] ?? 0 );
    check_admin_referer( 'cmr_lesson_' . $id, 'cmr_check' );
    if ( ! $id || TYPE !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) || post_password_required( $id ) || ! current_user_can( 'read_post', $id ) ) wp_die( 403 );
    if ( ! empty( $_POST['done'] ) ) {
        update_user_meta( get_current_user_id(), progress_key( $id ), 1 );
    } else {
        delete_user_meta( get_current_user_id(), progress_key( $id ) );
    }
    wp_safe_redirect( wp_get_referer() ?: get_permalink( $id ) );
    exit;
} );
