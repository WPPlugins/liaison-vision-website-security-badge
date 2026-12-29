<?php
/**
 * Removes the plugin's one option when it is deleted.
 *
 * @package LiaisonBadge
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

if ( is_multisite() ) {
	$liaison_badge_sites = get_sites(
		array(
			'fields' => 'ids',
			'number' => 0,
		)
	);
	foreach ( $liaison_badge_sites as $liaison_badge_site ) {
		switch_to_blog( $liaison_badge_site );
		delete_option( 'liaison_badge' );
		restore_current_blog();
	}
} else {
	delete_option( 'liaison_badge' );
}
