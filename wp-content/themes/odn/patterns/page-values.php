<?php
/**
 * Title: Our values
 * Slug: odn/page-values
 * Categories: odn, about
 * Description: Our Values page for the network's main site.
 *
 * @package ODN
 */

?>
<!-- wp:paragraph {"className":"is-style-wide-caps","textColor":"muted","fontSize":"small"} -->
<p class="is-style-wide-caps has-muted-color has-text-color has-small-font-size"><?php esc_html_e( 'Values', 'odn' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading"><?php esc_html_e( 'Our values', 'odn' ); ?></h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"large"} -->
<p class="has-large-font-size"><?php esc_html_e( 'We believe journalism is a public good and essential civic infrastructure. The people who do the work of informing communities should have the tools, resources, and power to shape the systems that support it. Access to professional journalism infrastructure should not depend on institutional affiliation, financial resources, or the ability to navigate an increasingly extractive media ecosystem.', 'odn' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:separator {"backgroundColor":"accent","className":"is-style-thick"} -->
<hr class="wp-block-separator has-text-color has-accent-color has-alpha-channel-opacity has-accent-background-color has-background is-style-thick"/>
<!-- /wp:separator -->

<!-- wp:paragraph -->
<p><strong><?php esc_html_e( 'We value independence and autonomy.', 'odn' ); ?></strong> <?php esc_html_e( 'Journalists should retain control over their work, intellectual property, publishing platforms, and editorial decisions. Technology should strengthen their independence, not make them dependent on corporate platforms, algorithms, or institutions whose incentives may conflict with the public interest.', 'odn' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><strong><?php esc_html_e( 'We value collective ownership and shared power.', 'odn' ); ?></strong> <?php esc_html_e( 'Journalism infrastructure should be built and governed by the people who rely on it. Through a cooperative model, independent journalists, creators, and communities can collectively shape the tools, standards, and governance structures that sustain their work. We believe shared infrastructure can create collective strength without requiring individual journalists to surrender their independence.', 'odn' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><strong><?php esc_html_e( 'We value equity, accessibility, and inclusion.', 'odn' ); ?></strong> <?php esc_html_e( 'Everyone doing public-interest reporting should have access to the resources and professional support necessary to do that work. This includes independent journalists, freelancers, community reporters, creators, community members and people historically excluded from traditional journalism institutions. Our infrastructure should reduce barriers to investigative and accountability reporting.', 'odn' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><strong><?php esc_html_e( 'We value safety, dignity, and sustainability.', 'odn' ); ?></strong> <?php esc_html_e( 'Journalists should not have to navigate legal threats, harassment, digital security risks, isolation, or burnout alone. Shared safety resources, secure workflows, peer support, and continuity planning are essential components of a healthy journalism ecosystem. We recognize that these risks are not distributed equally and that infrastructure must account for the disproportionate threats faced by journalists from marginalized communities.', 'odn' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><strong><?php esc_html_e( 'We value transparency, trust, and shared responsibility.', 'odn' ); ?></strong> <?php esc_html_e( 'The systems supporting journalism should be understandable, accountable, and governed through clear principles. We are committed to open documentation, transparent decision-making, accessible governance, and building technology that serves its members rather than extracting value from them.', 'odn' ); ?></p>
<!-- /wp:paragraph -->

<!-- wp:paragraph -->
<p><?php esc_html_e( 'Ultimately,', 'odn' ); ?> <strong><?php esc_html_e( 'we believe the future of journalism depends not only on who gets to tell stories, but also on who owns, governs, and sustains the infrastructure that makes those stories possible.', 'odn' ); ?></strong></p>
<!-- /wp:paragraph -->

<!-- wp:group {"style":{"spacing":{"padding":{"top":"var:preset|spacing|40","bottom":"var:preset|spacing|40","left":"var:preset|spacing|40","right":"var:preset|spacing|40"},"margin":{"top":"var:preset|spacing|50"}}},"backgroundColor":"accent","textColor":"on-accent","layout":{"type":"constrained"}} -->
<div class="wp-block-group has-on-accent-color has-accent-background-color has-text-color has-background" style="margin-top:var(--wp--preset--spacing--50);padding-top:var(--wp--preset--spacing--40);padding-right:var(--wp--preset--spacing--40);padding-bottom:var(--wp--preset--spacing--40);padding-left:var(--wp--preset--spacing--40)">
	<!-- wp:heading {"level":3} -->
	<h3 class="wp-block-heading"><?php esc_html_e( 'If you share our values, join us.', 'odn' ); ?></h3>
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
