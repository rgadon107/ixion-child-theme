<?php
/**
 * Secondary Navigation Shortcode for Password-Protected Pages.
 *
 * Registers the [protected_secondary_menu] shortcode, which renders the
 * 'secondary-protected' nav menu location only after the visitor has
 * authenticated with the page password.
 *
 * @package Ixion_Child
 * @since   1.6.1
 */

declare( strict_types=1 );

namespace gardenClubOfMpls;

add_shortcode( 'protected_secondary_menu', __NAMESPACE__ . '\\render_protected_secondary_menu' );
/**
 * Renders the secondary protected navigation menu when the page is unlocked.
 *
 * @since 1.6.1 Initial release.
 * @return string Rendered navigation HTML or empty string while locked or in REST context.
 */
function render_protected_secondary_menu(): string {
	// Prevent front-end menu rendering during Block Editor REST saves and autosaves.
	if ( defined( 'REST_REQUEST' ) && REST_REQUEST ) {
		return '';
	}

	if ( post_password_required() || ! has_nav_menu( 'secondary-protected' ) ) {
		return '';
	}

	$menu = wp_nav_menu(
		array(
			'theme_location'       => 'secondary-protected',
			'container'            => 'nav',
			'container_class'      => 'protected-secondary-nav',
			'container_aria_label' => esc_attr__( 'Members Section Navigation', 'ixion-child' ),
			'menu_class'           => 'protected-secondary-nav__list',
			'depth'                => 1,
			'fallback_cb'          => false,
			'echo'                 => false,
		)
	);

	return is_string( $menu ) ? $menu : '';
}
