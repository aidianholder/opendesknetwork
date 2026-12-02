<?php
/**
 * Defaults applied to every new site on the network.
 *
 * @package ODN_Network
 */

defined( 'ABSPATH' ) || exit;

// Largest upload per file, in KB. Phone photos often run to several MB.
const ODN_UPLOAD_LIMIT_KB = 10240;

/**
 * Sets up a freshly created site: Publisher role, network theme, and the
 * site's owner as its Publisher rather than an Administrator.
 *
 * Runs after core's own initialisation (priority 10), which makes the owner an
 * administrator.
 *
 * @param WP_Site $site New site.
 * @param array   $args Arguments passed to wp_insert_site(), including user_id.
 */
function odn_initialize_site( $site, $args ) {
	switch_to_blog( $site->blog_id );

	odn_install_roles();
	odn_remove_default_content();

	if ( wp_get_theme( ODN_DEFAULT_THEME )->exists() ) {
		switch_theme( ODN_DEFAULT_THEME );
	}

	// Core starts subdomain sites on http (it can't assume a wildcard certificate).
	// Every site here gets its own certificate, so follow the main site's scheme.
	if ( 'https' === wp_parse_url( get_home_url( get_main_site_id() ), PHP_URL_SCHEME ) ) {
		update_option( 'home', set_url_scheme( get_option( 'home' ), 'https' ) );
		update_option( 'siteurl', set_url_scheme( get_option( 'siteurl' ), 'https' ) );
	}

	if ( ! empty( $args['user_id'] ) && ! is_super_admin( $args['user_id'] ) ) {
		$owner = new WP_User( $args['user_id'] );
		$owner->set_role( 'publisher' );
	}

	restore_current_blog();
}
add_action( 'wp_initialize_site', 'odn_initialize_site', 20, 2 );

/**
 * Removes WordPress's sample post, page and comment from the current site.
 */
function odn_remove_default_content() {
	$hello = get_page_by_path( 'hello-world', OBJECT, 'post' );
	if ( $hello ) {
		wp_delete_post( $hello->ID, true );
	}
	$sample = get_page_by_path( 'sample-page' );
	if ( $sample ) {
		wp_delete_post( $sample->ID, true );
	}
}

/**
 * Raises the network's upload limit from the multisite default, once per
 * environment. Network admins can change it afterwards under Network Admin →
 * Settings → Max upload file size.
 */
function odn_maybe_raise_upload_limit() {
	if ( get_site_option( 'odn_upload_limit_applied' ) ) {
		return;
	}
	update_site_option( 'odn_upload_limit_applied', 1 );
	if ( (int) get_site_option( 'fileupload_maxk', 0 ) < ODN_UPLOAD_LIMIT_KB ) {
		update_site_option( 'fileupload_maxk', ODN_UPLOAD_LIMIT_KB );
	}
}
add_action( 'init', 'odn_maybe_raise_upload_limit', 1 );

/**
 * Creates a published page from a theme pattern unless one exists at that path.
 *
 * @param string $slug     Page slug.
 * @param string $title    Page title.
 * @param string $pattern  Pattern slug for the content.
 * @param string $template Page template slug.
 * @return int|WP_Error Page ID.
 */
function odn_ensure_page( $slug, $title, $pattern, $template ) {
	$page = get_page_by_path( $slug );
	if ( $page ) {
		return $page->ID;
	}

	$owner = get_user_by( 'email', get_option( 'admin_email' ) );
	$id    = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_author'  => $owner ? $owner->ID : 0,
			'post_title'   => $title,
			'post_name'    => $slug,
			'post_content' => sprintf( '<!-- wp:pattern {"slug":"%s"} /-->', $pattern ),
		),
		true
	);
	if ( ! is_wp_error( $id ) ) {
		update_post_meta( $id, '_wp_page_template', $template );
	}
	return $id;
}

/**
 * Adds the publisher guide to the main site on the first request after a deploy.
 *
 * Runs once per environment, tracked by an option, so a deleted page stays deleted.
 */
function odn_maybe_add_publisher_guide() {
	if ( ! is_main_site() || get_stylesheet() !== ODN_DEFAULT_THEME || get_option( 'odn_publisher_guide_added' ) ) {
		return;
	}
	update_option( 'odn_publisher_guide_added', 1 );
	odn_ensure_page( 'publisher-guide', 'Publisher guide', 'odn/page-publisher-guide', 'page-no-title' );
}
add_action( 'init', 'odn_maybe_add_publisher_guide', 20 );

/**
 * Adds a page link to the main site's main menu unless it's already there.
 *
 * @param int $page_id  Page to link.
 * @param int $after_id Page whose link the new one goes after; appended if not found.
 */
function odn_add_page_to_main_menu( $page_id, $after_id = 0 ) {
	$nav = get_page_by_path( 'main-menu', OBJECT, 'wp_navigation' );
	if ( ! $nav || ! $page_id || preg_match( '/"id":' . (int) $page_id . '\b/', $nav->post_content ) ) {
		return;
	}

	$link = sprintf(
		'<!-- wp:navigation-link {"label":"%s","type":"page","id":%d,"url":"%s","kind":"post-type"} /-->',
		esc_attr( get_the_title( $page_id ) ),
		$page_id,
		esc_url( get_permalink( $page_id ) )
	);

	$content = $nav->post_content;
	$pattern = '/<!-- wp:navigation-link \{[^}]*"id":' . (int) $after_id . '\b[^}]*\} \/-->/';
	if ( $after_id && preg_match( $pattern, $content, $m, PREG_OFFSET_CAPTURE ) ) {
		$at      = $m[0][1] + strlen( $m[0][0] );
		$content = substr( $content, 0, $at ) . $link . substr( $content, $at );
	} else {
		$content .= $link;
	}

	wp_update_post(
		wp_slash(
			array(
				'ID'           => $nav->ID,
				'post_content' => $content,
			)
		)
	);
}

/**
 * Adds the Our Values page, and its main menu link after About, to the main site
 * on the first request after a deploy.
 *
 * Runs once per environment, tracked by an option, so a deleted page stays deleted.
 */
function odn_maybe_add_values_page() {
	if ( ! is_main_site() || get_stylesheet() !== ODN_DEFAULT_THEME || get_option( 'odn_values_added' ) ) {
		return;
	}
	update_option( 'odn_values_added', 1 );
	$values_id = odn_ensure_page( 'values', 'Our Values', 'odn/page-values', 'page-no-title' );
	if ( is_wp_error( $values_id ) ) {
		return;
	}
	$about = get_page_by_path( 'about' );
	odn_add_page_to_main_menu( $values_id, $about ? $about->ID : 0 );
}
add_action( 'init', 'odn_maybe_add_values_page', 20 );

/**
 * Links the publisher guide from every site's dashboard.
 */
function odn_add_guide_dashboard_box() {
	add_meta_box(
		'odn_publisher_guide',
		__( 'Publisher guide', 'odn' ),
		function () {
			printf(
				'<p>%s</p><p><a class="button" href="%s">%s</a></p>',
				esc_html__( 'How to publish, change your layouts, colours and header image, and add custom CSS.', 'odn' ),
				esc_url( get_home_url( get_main_site_id(), '/publisher-guide/' ) ),
				esc_html__( 'Open the guide', 'odn' )
			);
		},
		'dashboard',
		'side',
		'high'
	);
}
add_action( 'wp_dashboard_setup', 'odn_add_guide_dashboard_box' );

/**
 * Lists the network's publisher sites (every public site except the main one).
 *
 * @param int $number Maximum sites to return.
 * @return array[] Each with id, name, description, url, icon, latest.
 */
function odn_get_publisher_sites( $number = 100 ) {
	$cached = get_site_transient( 'odn_publisher_sites' );
	if ( is_array( $cached ) ) {
		return array_slice( $cached, 0, $number );
	}

	$sites = get_sites(
		array(
			'number'       => 500,
			'public'       => 1,
			'archived'     => 0,
			'spam'         => 0,
			'deleted'      => 0,
			'site__not_in' => array( get_main_site_id() ),
			'orderby'      => 'domain',
		)
	);

	$out = array();
	foreach ( $sites as $site ) {
		switch_to_blog( $site->blog_id );

		$latest = get_posts(
			array(
				'numberposts'      => 1,
				'post_status'      => 'publish',
				'suppress_filters' => false,
			)
		);

		$out[] = array(
			'id'          => (int) $site->blog_id,
			'name'        => get_bloginfo( 'name' ),
			'description' => get_bloginfo( 'description' ),
			'url'         => home_url( '/' ),
			'icon'        => get_site_icon_url( 192 ),
			'latest'      => $latest ? array(
				'title' => get_the_title( $latest[0] ),
				'url'   => get_permalink( $latest[0] ),
				'date'  => get_the_date( '', $latest[0] ),
			) : null,
		);

		restore_current_blog();
	}

	set_site_transient( 'odn_publisher_sites', $out, 15 * MINUTE_IN_SECONDS );
	return array_slice( $out, 0, $number );
}

/**
 * Drops the cached publisher list when something it shows changes.
 */
function odn_flush_publisher_sites_cache() {
	delete_site_transient( 'odn_publisher_sites' );
}
add_action( 'wp_initialize_site', 'odn_flush_publisher_sites_cache' );
add_action( 'wp_update_site', 'odn_flush_publisher_sites_cache' );
add_action( 'wp_delete_site', 'odn_flush_publisher_sites_cache' );
add_action( 'update_option_blogname', 'odn_flush_publisher_sites_cache' );
add_action( 'update_option_blogdescription', 'odn_flush_publisher_sites_cache' );
add_action( 'update_option_site_icon', 'odn_flush_publisher_sites_cache' );

/**
 * Flushes the list when a post is published or unpublished.
 *
 * @param string  $new_status New status.
 * @param string  $old_status Old status.
 * @param WP_Post $post       Post.
 */
function odn_flush_on_publish( $new_status, $old_status, $post ) {
	if ( 'post' === $post->post_type && ( 'publish' === $new_status || 'publish' === $old_status ) ) {
		odn_flush_publisher_sites_cache();
	}
}
add_action( 'transition_post_status', 'odn_flush_on_publish', 10, 3 );
