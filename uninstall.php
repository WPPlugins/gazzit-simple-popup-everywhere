<?php
/**
 * Uninstall handler for GazzIT Simple Popup Everywhere.
 *
 * WordPress only runs this file when the plugin is deleted from the Plugins
 * screen (never on plain deactivation), and only after the person confirms
 * that in the dialog WordPress itself shows - so no extra confirmation is
 * needed here.
 *
 * This file is loaded on its own, without the plugin's main file, so the
 * "gazzit-simplepopup" post type and "gazzit-simplepopup-category" taxonomy
 * that PublicClass normally registers on `init` are NOT registered here.
 * get_posts() doesn't need that (post_type is just a plain column in
 * wp_posts), but get_terms() can behave inconsistently against an
 * unregistered taxonomy depending on the WordPress version - so both are
 * quickly re-registered below, just enough for cleanup to work reliably.
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

/**
 * Delete every popup post (and its meta/comments) plus the popup category
 * terms on the current site.
 */
function gazzit_simplepopup_uninstall_current_site() {

    // Minimal re-registration, just so get_posts()/get_terms() below have
    // something valid to work against. No labels, UI, or rewrite rules
    // needed for a one-off cleanup run.
    register_post_type(
        'gazzit-simplepopup',
        array(
            'public' => false,
        )
    );
    register_taxonomy(
        'gazzit-simplepopup-category',
        'gazzit-simplepopup',
        array(
            'public' => false,
        )
    );

    $popup_ids = get_posts(
        array(
            'post_type'        => 'gazzit-simplepopup',
            'post_status'      => 'any',
            'numberposts'      => -1,
            'fields'           => 'ids',
            'suppress_filters' => true,
        )
    );

    foreach ( $popup_ids as $popup_id ) {
        // true = force delete, bypassing the trash - matches the fact that
        // the person just confirmed permanent removal of the whole plugin.
        wp_delete_post( $popup_id, true );
    }

    $term_ids = get_terms(
        array(
            'taxonomy'   => 'gazzit-simplepopup-category',
            'hide_empty' => false,
            'fields'     => 'ids',
        )
    );

    if ( ! is_wp_error( $term_ids ) ) {
        foreach ( $term_ids as $term_id ) {
            wp_delete_term( $term_id, 'gazzit-simplepopup-category' );
        }
    }

    // No wp_options are currently used by the plugin (all settings live in
    // post meta, cleaned up automatically by wp_delete_post() above), but
    // this is here so a future option-based setting doesn't need a second
    // uninstall.php update to be cleaned up too.
    delete_option( 'gazzit_simplepopup_options' );
}

if ( is_multisite() ) {
    $gazzit_simplepopup_site_ids = get_sites( array( 'fields' => 'ids' ) );

    foreach ( $gazzit_simplepopup_site_ids as $gazzit_simplepopup_site_id ) {
        switch_to_blog( $gazzit_simplepopup_site_id );
        gazzit_simplepopup_uninstall_current_site();
        restore_current_blog();
    }
} else {
    gazzit_simplepopup_uninstall_current_site();
}