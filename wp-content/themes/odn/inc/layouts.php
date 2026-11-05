<?php
/**
 * One-click header and footer layouts (Appearance → Header & Footer).
 *
 * In a block theme, each template names its own header and footer, so swapping
 * a layout in the Site Editor changes only that template. This setting applies
 * one choice to every template by rewriting the template-part slug as templates
 * are loaded, so the live site and the Site Editor always agree and no template
 * needs saving. Until a site saves the setting, its templates are left as they are.
 *
 * @package ODN
 */

defined( 'ABSPATH' ) || exit;

/**
 * The layouts on offer: area => template part slug => [name, description].
 *
 * @return array<string,array<string,string[]>>
 */
function odn_layout_choices() {
	return array(
		'header' => array(
			'header'        => array( __( 'Classic', 'odn' ), __( 'Title and menu on paper, above a yellow rule.', 'odn' ) ),
			'header-banner' => array( __( 'Banner', 'odn' ), __( 'Large centred title on a colour band with a torn edge.', 'odn' ) ),
			'header-desk'   => array( __( 'Desk Green', 'odn' ), __( 'Title and menu on dark green.', 'odn' ) ),
			'header-image'  => array( __( 'Image', 'odn' ), __( 'Large title over a full-width image you choose.', 'odn' ) ),
		),
		'footer' => array(
			'footer'        => array( __( 'Desk Green', 'odn' ), __( 'Title, menu and network badge on dark green.', 'odn' ) ),
			'footer-paper'  => array( __( 'Paper', 'odn' ), __( 'Centred and light, below a yellow rule.', 'odn' ) ),
			'footer-banner' => array( __( 'Banner', 'odn' ), __( 'A single row on a colour band with a torn edge.', 'odn' ) ),
		),
	);
}

/**
 * Points a template's header and footer at the site's chosen layouts.
 *
 * @param string $content Template block markup.
 * @return string
 */
function odn_apply_layouts_to_content( $content ) {
	foreach ( odn_layout_choices() as $area => $choices ) {
		$selected = get_option( "odn_{$area}_layout" );
		if ( ! isset( $choices[ $selected ] ) ) {
			continue;
		}
		$slugs   = implode( '|', array_map( 'preg_quote', array_keys( $choices ) ) );
		$content = preg_replace( '/(<!--\s*wp:template-part\s+\{[^}]*"slug":")(?:' . $slugs . ')(")/', '${1}' . $selected . '${2}', $content );
	}
	return $content;
}

/**
 * Applies the chosen layouts to a single loaded template.
 *
 * @param WP_Block_Template|null $template Template.
 * @param string                 $id       Template ID.
 * @param string                 $type     wp_template or wp_template_part.
 * @return WP_Block_Template|null
 */
function odn_apply_layouts_to_template( $template, $id, $type ) {
	if ( $template && 'wp_template' === $type ) {
		$template->content = odn_apply_layouts_to_content( $template->content );
	}
	return $template;
}
add_filter( 'get_block_template', 'odn_apply_layouts_to_template', 10, 3 );

/**
 * Applies the chosen layouts to a list of loaded templates.
 *
 * @param WP_Block_Template[] $templates Templates.
 * @param array               $query     Query.
 * @param string              $type      wp_template or wp_template_part.
 * @return WP_Block_Template[]
 */
function odn_apply_layouts_to_templates( $templates, $query, $type ) {
	if ( 'wp_template' === $type ) {
		foreach ( $templates as $template ) {
			$template->content = odn_apply_layouts_to_content( $template->content );
		}
	}
	return $templates;
}
add_filter( 'get_block_templates', 'odn_apply_layouts_to_templates', 10, 3 );

/**
 * Registers the settings and the Appearance screen.
 */
function odn_register_layout_settings() {
	foreach ( odn_layout_choices() as $area => $choices ) {
		register_setting(
			'odn_layouts',
			"odn_{$area}_layout",
			array(
				'type'              => 'string',
				'sanitize_callback' => function ( $value ) use ( $choices, $area ) {
					return isset( $choices[ $value ] ) ? $value : $area;
				},
			)
		);
	}
}
add_action( 'admin_init', 'odn_register_layout_settings' );

/**
 * Lets anyone who can edit the site's appearance save these settings.
 *
 * @return string
 */
function odn_layout_settings_capability() {
	return 'edit_theme_options';
}
add_filter( 'option_page_capability_odn_layouts', 'odn_layout_settings_capability' );

/**
 * Adds Appearance → Header & Footer.
 */
function odn_add_layouts_page() {
	add_theme_page(
		__( 'Header & Footer', 'odn' ),
		__( 'Header & Footer', 'odn' ),
		'edit_theme_options',
		'odn-layouts',
		'odn_render_layouts_page'
	);
}
add_action( 'admin_menu', 'odn_add_layouts_page' );

/**
 * Loads the screen's stylesheet.
 *
 * @param string $hook Current admin page.
 */
function odn_enqueue_layouts_page_style( $hook ) {
	if ( 'appearance_page_odn-layouts' === $hook ) {
		wp_enqueue_style(
			'odn-admin-layouts',
			get_theme_file_uri( 'assets/css/admin-layouts.css' ),
			array(),
			filemtime( get_theme_file_path( 'assets/css/admin-layouts.css' ) )
		);
	}
}
add_action( 'admin_enqueue_scripts', 'odn_enqueue_layouts_page_style' );

/**
 * Renders Appearance → Header & Footer.
 */
function odn_render_layouts_page() {
	$headings = array(
		'header' => __( 'Header', 'odn' ),
		'footer' => __( 'Footer', 'odn' ),
	);
	?>
	<div class="wrap odn-layouts">
		<h1><?php esc_html_e( 'Header & Footer', 'odn' ); ?></h1>
		<?php settings_errors(); ?>
		<p><?php esc_html_e( 'Choose a layout for each. Your choice applies to every page of your site. Colours follow your site’s style.', 'odn' ); ?></p>

		<form method="post" action="options.php">
			<?php settings_fields( 'odn_layouts' ); ?>
			<?php foreach ( odn_layout_choices() as $area => $choices ) : ?>
				<?php $current = get_option( "odn_{$area}_layout", $area ); ?>
				<fieldset class="odn-layouts__group">
					<legend><h2><?php echo esc_html( $headings[ $area ] ); ?></h2></legend>
					<div class="odn-layouts__choices">
						<?php foreach ( $choices as $slug => list( $name, $description ) ) : ?>
							<label class="odn-layouts__choice">
								<input type="radio" name="<?php echo esc_attr( "odn_{$area}_layout" ); ?>" value="<?php echo esc_attr( $slug ); ?>" <?php checked( $current, $slug ); ?> />
								<span class="odn-layouts__mock odn-layouts__mock--<?php echo esc_attr( $slug ); ?>" aria-hidden="true"></span>
								<strong><?php echo esc_html( $name ); ?></strong>
								<span class="odn-layouts__description"><?php echo esc_html( $description ); ?></span>
							</label>
						<?php endforeach; ?>
					</div>
					<p>
						<?php
						printf(
							'<a href="%s">%s</a>',
							esc_url( admin_url( 'site-editor.php?p=' . rawurlencode( '/wp_template_part/' . get_stylesheet() . '//' . $current ) . '&canvas=edit' ) ),
							/* translators: %s: layout name. */
							esc_html( sprintf( __( 'Edit the %s layout', 'odn' ), $choices[ $current ][0] ) )
						);
						?>
						<?php
						if ( 'header-image' === $current ) {
							echo ' &middot; ' . esc_html__( 'This is where you change the header image.', 'odn' );
						}
						?>
					</p>
				</fieldset>
			<?php endforeach; ?>
			<?php submit_button(); ?>
		</form>
	</div>
	<?php
}
