<?php
/**
 * Ixion Child Theme functions and definitions
 */

namespace gardenClubOfMpls\IxionChild;

/**
 * Get the file modification time as a version string for cache busting.
 *
 * * This is a helper function when enqueuing the child theme's stylesheet.
 *
 * @param string $relative_path The path to the file relative to the theme root.
 * @return string|int The modification time or the theme version as a fallback.
 */
function _get_asset_version(string $relative_path ): int|string   {
    $absolute_path = get_stylesheet_directory() . '/' . $relative_path;

    if ( file_exists( $absolute_path ) ) {
        return filemtime( $absolute_path );
    }

    // Fallback to the version number of the child-theme if the absolute path to the file isn't found.
    return wp_get_theme( 'ixion-child' )->get( 'Version' );
}

add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\enqueue_frontend_styles' );
add_action( 'wp_enqueue_scripts', __NAMESPACE__ . '\\enqueue_frontend_scripts');
/**
 * Enqueue the parent and child theme stylesheets to display on the front-end of the website.
 *
 * * This function ensures that the parent theme's styles are loaded first,
 * followed by the child theme's overrides to maintain correct CSS specificity.
 *
 * @since 1.0.2
 * @since 1.3.4 Refactor enqueue_frontend_styles() to separate the enqueuing of scripts and styles.
 * @since 1.6.1 Add new control statement and script to load stylesheet for 'ixion-child-protected-secondary-navigation'.
 * @return void
 */
function enqueue_frontend_styles(): void    {

	$current_post = get_post();
	$is_protected = ( $current_post instanceof \WP_Post ) && ! empty( $current_post->post_password );

	$scripts = [
        'parent-style' => [
            'file'      => '/style.css',
            'deps'      => [],
            'condition' => true,
            'is_parent' => true // A flag to tell the loop this belongs to the parent theme
        ],
        'child-style' => [
            'file'      => '/style.css',
            'deps'      => ['parent-style'],
            'condition' => true
        ],
        'ixion-child-variables' => [
            'file'      => '/assets/css/variables.css',
            'deps'      => [],
            'condition' => true
        ],
        'ixion-child-accordion-styles' => [
            'file'      => '/assets/css/accordion-styles.css',
            'deps'      => ['ixion-child-variables'],
            'condition' => true
        ],
        'ixion-child-list-styles' => [
            'file'      => '/assets/css/lists.css',
            'deps'      => ['ixion-child-variables'],
            'condition' => true
        ],
        'ixion-child-hero-section' => [
            'file'      => '/assets/css/hero-section.css',
            'deps'      => ['ixion-child-variables'],
            'condition' => true
        ],
        'ixion-child-main' => [
            'file'      => '/assets/css/main-style.css',
            'deps'      => ['ixion-child-variables'],
            'condition' => true
        ],
		'ixion-child-protected-secondary-navigation' => [
			'file'      => '/assets/css/protected-secondary-navigation.css',
			'deps'      => [ 'ixion-child-variables' ],
			'condition' => $is_protected,
		],
    ];

    foreach ($scripts as $handle => $config) {
        if (!$config['condition']) {
            continue;
        }

        // Resolve native WordPress directory paths and URLs
        if ( $config['is_parent'] ?? false ) {
            $file_path = get_template_directory() . $config['file'];
            $file_url  = get_template_directory_uri() . $config['file'];
        } else {
            $file_path = get_stylesheet_directory() . $config['file'];
            $file_url  = get_stylesheet_directory_uri() . $config['file'];
        }

        if (file_exists($file_path)) {
            wp_enqueue_style(
                $handle,
                $file_url,
                $config['deps'],
                _get_asset_version($config['file']),
            );
        }
    }
}

/**
 * Enqueue JavaScript to toggle the primary navigation submenu list items on mobile view.
 *
 * @since 1.3.4 Refactor to separate the enqueuing of scripts and styles.
 *
 * @return void
 */
function enqueue_frontend_scripts(): void {

    $js_scripts = [
        'ixion-child-nav-toggle-js' => [
            'file' => '/assets/js/navigation-toggle.js',
            'deps' => [],
            'in_footer' => true,
            'condition' => true,
        ],
    ];

    foreach ($js_scripts as $handle => $config) {

        if (!$config['condition']) {
            continue;
        }

        $file_path = get_stylesheet_directory() . $config['file'];
        $file_url  = get_stylesheet_directory_uri() . $config['file'];

        if (file_exists($file_path)) {
            wp_enqueue_script(
                $handle,
                $file_url,
                $config['deps'],
                _get_asset_version($config['file']),
                $config['in_footer']
            );
        }
    }
}

add_action( 'enqueue_block_editor_assets', __NAMESPACE__ . '\\enqueue_block_editor_styles' );
/**
 * Enqueue the block editor styles for the child-theme.
 *
 * Ensure that the child-theme's block editor styles override the default link styles
 * * imposed by the parent theme.
 *
 * @since 1.0.1
 * @return void
 */
function enqueue_block_editor_styles(): void {

    // Load the `variables.css` file first so that they can be used by the `admin-style.css` file.
    $css_variables_path = 'assets/css/variables.css';

    wp_enqueue_style(
        'ixion-child-variables-admin',
        get_stylesheet_directory_uri() . '/' . $css_variables_path,
        array(),
        _get_asset_version( $css_variables_path )
    );

    $admin_styles_path = 'assets/css/admin-style.css';

    wp_enqueue_style(
        'ixion-child-admin',
        get_stylesheet_directory_uri() . '/' .  $admin_styles_path,
        array( 'ixion-child-variables-admin' ),
        _get_asset_version( $admin_styles_path )
    );
}

add_action( 'after_setup_theme', __NAMESPACE__ . '\\register_theme_features', 20 );

/**
 * Register theme features, editor styles, custom color palette, and navigation menus.
 *
 * This function adds branded colors to the editor sidebar, enables editor-style
 * support, enqueues the child-theme stylesheet to ensure the back-end
 * visually matches the front-end, and registers the secondary navigation menu
 * location for password-protected pages.
 *
 * @return void
 * @since 1.0.2 Initial release. Add theme-based color-customizations to the desktop and mobile navigation menus.
 * @since 1.0.6 Add theme support for `/assets/css/main-style.css`.
 * @since 1.0.7 Add theme support for responsive embeds (images, icons) passed into the footer.
 * @since 1.6.1 Add 'Secondary Protected Menu` via `register_nav_menus()`.
 */
function register_theme_features(): void   {

    // 1. Register the custom color palette
    add_theme_support('editor-color-palette', array(
        array(
            'name' => __('Brand Strong Yellow', 'ixion-child'),
            'slug' => 'brand-strong-yellow',
            'color' => '#c1a01e',
        ),
        array(
            'name' => __('Brand Text Main', 'ixion-child'),
            'slug' => 'brand-text-main',
            'color' => '#333333',
        ),
        array(
            'name' => __('Brand Green Dark', 'ixion-child'),
            'slug' => 'brand-green-dark',
            'color' => '#527a55',
        ),
        array(
            'name' => __('Brand Green Light', 'ixion-child'),
            'slug' => 'brand-green-light',
            'color' => '#cbd8cb',
        ),
        array(
            'name' => __('Brand White Lime', 'ixion-child'),
            'slug' => 'brand-white-lime',
            'color' => '#f8faf8',
        ),
    ));

    // 2. Enable the editor styles feature
    add_theme_support('editor-styles');

    // 3. Point the editor to the child-theme's main stylesheet so the editor looks like the front-end.
    add_editor_style('assets/css/main-style.css');

    // 4. Enable support for `align-wide` rendering of images.
    add_theme_support( 'align-wide' );

    // 5. Enable responsive embedded content to maintain a proper aspect ratio across devices.
    add_theme_support( 'responsive-embeds' );

	// 6. Register the secondary navigation menu location for password-protected member pages.
	register_nav_menus(
		array(
			'secondary-protected' => esc_html__( 'Secondary Protected Menu', 'ixion-child' ),
		)
	);
}

/**
 * Load custom pattern registrations.
 */
require_once get_stylesheet_directory() . '/includes/register-design-patterns.php';
require_once get_stylesheet_directory() . '/includes/shortcode-secondary-protected-navigation.php';

/**
 * Disable 'Content-Only Mode' isolation for unsynced patterns in WordPress 7.0.
 *
 * This restores unrestricted, immediate access to the full block structure.
 *
 * @since 1.3.2
 *
 * @param array $settings The current block editor settings.
 * @return array The updated block editor settings.
 */
add_filter( 'block_editor_settings_all', function( $settings ) {
    $settings['disableContentOnlyForUnsyncedPatterns'] = true;
    return $settings;
} );
