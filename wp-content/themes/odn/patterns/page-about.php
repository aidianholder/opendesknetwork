<?php
/**
 * Title: About the network
 * Slug: odn/page-about
 * Categories: odn, about
 * Description: About page for the network's main site.
 *
 * @package ODN
 */

?>
<!-- wp:paragraph {"className":"is-style-wide-caps","textColor":"muted","fontSize":"small"} -->
<p class="is-style-wide-caps has-muted-color has-text-color has-small-font-size"><?php esc_html_e( 'About', 'odn' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading"><?php esc_html_e( 'A shared desk for independent accountability journalism', 'odn' ); ?></h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"large"} -->
<p class="has-large-font-size"><?php esc_html_e( 'The Open Desk Network is a cooperative infrastructure for independent accountability and investigative journalism. It gives reporters, creators and community members the tools and support of a newsroom without requiring them to work for one.', 'odn' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Each journalist retains control over their reporting and intellectual property. The network provides the shared infrastructure behind their work, including website hosting, security, technical support, publishing tools and a common space where readers can discover reporting from across the network.', 'odn' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'We exist to strengthen journalism that serves the public interest by examining how power is exercised, how institutions operate and how decisions affect communities. We prioritize accountability and investigative reporting because this work requires time, resources and institutional support that independent journalists are increasingly expected to provide on their own.', 'odn' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:separator {"backgroundColor":"accent","className":"is-style-thick"} -->
<hr class="wp-block-separator has-text-color has-accent-color has-alpha-channel-opacity has-accent-background-color has-background is-style-thick"/>
<!-- /wp:separator -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'A network.', 'odn' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Open Desk connects independent publishers through a shared network. Open Desk is being developed to provide shared back-office resources, including public records and FOIA tracking, document management, safety planning, editorial support and reporting workflows.', 'odn' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'These resources help independent journalists access professional infrastructure that has traditionally been concentrated within established newsrooms. The network is designed to reduce the administrative and technical burdens of independent publishing, giving journalists more time and resources to focus on reporting.', 'odn' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Our standards.', 'odn' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Independence and accountability go hand in hand. Publishers participating in Open Desk are expected to uphold standards of accuracy, transparency, and responsible sourcing. Each desk is editorially independent; the network does not assign, edit or approve stories.', 'odn' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'We are not an open publishing platform for every kind of content or ideology. We exist to support journalism that investigates power, exposes wrongdoing, examines institutions, documents injustice and gives communities access to information they need to hold decision-makers accountable.', 'odn' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'We believe journalism carries responsibilities: to accuracy, evidence, transparency, human dignity and the public interest.', 'odn' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Open Desk is not a platform for propaganda, political recruitment, hate movements, conspiracy-driven disinformation or content designed to target and endanger communities. Nor is it a general-purpose social network, advertising platform or content monetization service.', 'odn' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading -->
<h2 class="wp-block-heading"><?php esc_html_e( 'Who we are.', 'odn' ); ?></h2>
<!-- /wp:heading -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Open Desk Network is being built by a collaborative team of journalists and technologists working to make independent journalism more sustainable.', 'odn' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'We believe access to professional journalism infrastructure should not depend on employment at an established newsroom, financial resources or institutional affiliation.', 'odn' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Our goal is to build a cooperative network where journalists retain ownership of their work, share the resources they need and remain accountable to the communities they serve.', 'odn' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:group {"style":{"spacing":{"padding":{"top":"var:preset|spacing|40","bottom":"var:preset|spacing|40","left":"var:preset|spacing|40","right":"var:preset|spacing|40"},"margin":{"top":"var:preset|spacing|50"}}},"backgroundColor":"accent","textColor":"on-accent","layout":{"type":"constrained"}} -->
<div class="wp-block-group has-on-accent-color has-accent-background-color has-text-color has-background" style="margin-top:var(--wp--preset--spacing--50);padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)">
	<!-- wp:heading {"level":3} -->
	<h3 class="wp-block-heading"><?php esc_html_e( 'Want a desk of your own?', 'odn' ); ?></h3>
	<!-- /wp:heading -->

	<!-- wp:buttons -->
	<div class="wp-block-buttons">
		<!-- wp:button -->
		<div class="wp-block-button"><a class="wp-block-button__link wp-element-button" href="<?php echo esc_url( home_url( '/join/' ) ); ?>"><?php esc_html_e( 'Apply to join', 'odn' ); ?></a></div>
		<!-- /wp:button -->
	</div>
	<!-- /wp:buttons -->
</div>
<!-- /wp:group -->
