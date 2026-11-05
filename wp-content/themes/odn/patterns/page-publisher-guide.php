<?php
/**
 * Title: Publisher guide
 * Slug: odn/page-publisher-guide
 * Inserter: no
 * Description: How-to guide for publishers, shown on the network's main site. Every step here was walked through as a Publisher; re-check them after a major WordPress update.
 *
 * @package ODN
 */

$odn_site_example = 'yourname.' . preg_replace( '/^www\./', '', get_network()->domain );
$odn_max_upload   = str_replace( '.0 ', ' ', size_format( wp_max_upload_size(), 1 ) );

$odn_h2 = function ( $id, $text ) {
	printf( "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\" id=\"%s\">%s</h2>\n<!-- /wp:heading -->\n\n", esc_attr( $id ), wp_kses_post( $text ) );
};
$odn_h3 = function ( $text ) {
	printf( "<!-- wp:heading {\"level\":3} -->\n<h3 class=\"wp-block-heading\">%s</h3>\n<!-- /wp:heading -->\n\n", wp_kses_post( $text ) );
};
$odn_p = function ( $text ) {
	printf( "<!-- wp:paragraph -->\n<p>%s</p>\n<!-- /wp:paragraph -->\n\n", wp_kses_post( $text ) );
};
$odn_list = function ( $items, $ordered = false ) {
	$tag = $ordered ? 'ol' : 'ul';
	echo $ordered ? "<!-- wp:list {\"ordered\":true} -->\n" : "<!-- wp:list -->\n";
	echo '<' . $tag . " class=\"wp-block-list\">\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	foreach ( $items as $item ) {
		printf( "<!-- wp:list-item -->\n<li>%s</li>\n<!-- /wp:list-item -->\n", wp_kses_post( $item ) );
	}
	echo '</' . $tag . ">\n<!-- /wp:list -->\n\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
};
?>
<!-- wp:paragraph {"className":"is-style-wide-caps","textColor":"muted","fontSize":"small"} -->
<p class="is-style-wide-caps has-muted-color has-text-color has-small-font-size">For publishers</p>
<!-- /wp:paragraph -->

<!-- wp:heading {"level":1} -->
<h1 class="wp-block-heading">Publisher guide</h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"fontSize":"large"} -->
<p class="has-large-font-size">Your desk is your own site on the Open Desk Network. Here’s how to get in, publish your work, and make the site look like yours.</p>
<!-- /wp:paragraph -->

<?php
$odn_list(
	array(
		'<a href="#sign-in">Signing in</a>',
		'<a href="#publish">Publishing stories and pages</a>',
		'<a href="#site-editor">The Site Editor</a>',
		'<a href="#identity">Name, logo and icon</a>',
		'<a href="#styles">Colours and fonts</a>',
		'<a href="#header-footer">Header and footer layouts</a>',
		'<a href="#header-image">Your header image</a>',
		'<a href="#menu">Your menu</a>',
		'<a href="#css">Custom CSS</a>',
		'<a href="#block-styles">Block styles and page layouts</a>',
		'<a href="#undo">Undoing changes</a>',
		'<a href="#settings">Settings and your profile</a>',
		'<a href="#limits">What the network looks after</a>',
	)
);
?>
<!-- wp:separator {"backgroundColor":"accent","className":"is-style-thick"} -->
<hr class="wp-block-separator has-text-color has-accent-color has-alpha-channel-opacity has-accent-background-color has-background is-style-thick"/>
<!-- /wp:separator -->

<?php
$odn_h2( 'sign-in', 'Signing in' );
$odn_list(
	array(
		'Go to your site’s address with <code>/wp-admin</code> on the end: <code>https://' . esc_html( $odn_site_example ) . '/wp-admin</code>.',
		'The first time, choose <strong>Lost your password?</strong> and enter your username or email. We’ll email you a link to set your password.',
		'You’ll land on your dashboard. Its left-hand menu is where everything below starts.',
	),
	true
);
$odn_p( 'Your account belongs to your site. You won’t see other publishers’ sites in your dashboard, and they won’t see yours.' );

$odn_h2( 'publish', 'Publishing stories and pages' );
$odn_h3( 'Write a story' );
$odn_list(
	array(
		'Go to <strong>Posts → Add Post</strong>.',
		'Add a title and start typing. Each paragraph, image or quote is a “block”; type <code>/</code> on a new line to choose one, such as <code>/image</code>.',
		'In the sidebar, set a <strong>featured image</strong> and an <strong>excerpt</strong>. Your front page uses both on the story’s card.',
		'Add categories and tags if you use them.',
		'Choose <strong>Publish</strong>. To schedule a story instead, change its publish date in the sidebar first.',
	),
	true
);
$odn_p( 'Your latest story also appears next to your name on the network’s front page. That list can take up to 15 minutes to update.' );
$odn_h3( 'Images and other uploads' );
$odn_p( 'Each file can be up to <strong>' . esc_html( $odn_max_upload ) . '</strong>. If a photo is bigger than that, resize it first; about 2,000 pixels wide is plenty for the web.' );
$odn_h3( 'Video and other embeds' );
$odn_p( 'Paste a link to a YouTube video, a social post or similar on its own line and it will embed. Scripts and raw embed code pasted into a story are removed when you save, to keep the network secure. If you need something that link embeds can’t do, ask the network team.' );
$odn_h3( 'Add a page' );
$odn_p( 'Go to <strong>Pages → Add Page</strong>. For an About page, there’s a ready-made layout: click the <strong>+</strong> at the top left, open <strong>Patterns</strong>, choose <strong>Open Desk Network</strong>, then <strong>About the journalist</strong>, and replace its text and photo with your own. Published pages join your menu automatically.' );

$odn_h2( 'site-editor', 'The Site Editor' );
$odn_p( 'Design changes happen in the Site Editor: go to <strong>Appearance → Editor</strong>. Its sidebar has <strong>Identity</strong>, <strong>Styles</strong>, <strong>Pages</strong>, <strong>Navigation</strong>, <strong>Patterns</strong> and <strong>Templates</strong>.' );
$odn_p( 'Everything you change here affects your site only, and nothing goes live until you save. Depending on where you are, that’s either a <strong>Save</strong> button at the top of the screen, or <strong>Review 1 change…</strong> at the bottom of the sidebar followed by <strong>Save</strong>.' );
$odn_p( 'Two things you may see while editing that visitors won’t: a grey box in your header is the empty spot for a logo, and “Page List: Cannot retrieve Pages” just means you haven’t published a page yet.' );

$odn_h2( 'identity', 'Name, logo and icon' );
$odn_p( 'Under <strong>Identity</strong> you can set your site title, tagline, logo and site icon (the small image in browser tabs). Use a square icon of at least 512 × 512 pixels. Until you add one, your site uses the network’s “Open” mark.' );

$odn_h2( 'styles', 'Colours and fonts' );
$odn_p( 'Open <strong>Styles</strong>, then:' );
$odn_list(
	array(
		'<strong>Browse styles</strong> switches your whole colour scheme: the default yellow, Press Red, Ink (dark) or Newsroom Grey.',
		'<strong>Typography</strong> and <strong>Colors</strong> fine-tune fonts and colours across the site.',
		'<strong>Blocks</strong> changes one kind of block everywhere, such as all quotes or all buttons.',
	)
);

$odn_h2( 'header-footer', 'Header and footer layouts' );
$odn_p( 'Go to <strong>Appearance → Header &amp; Footer</strong>, choose a layout for each, and click <strong>Save Changes</strong>. Your choice applies to every page of your site at once. Visitors may keep seeing the old layout for a few minutes.' );
$odn_p( 'There are four header layouts (<strong>Classic</strong>, <strong>Banner</strong>, <strong>Desk Green</strong> and <strong>Image</strong>) and three footer layouts (<strong>Desk Green</strong>, <strong>Paper</strong> and <strong>Banner</strong>). Their colours follow the style you picked under <a href="#styles">Colours and fonts</a>.' );
$odn_p( 'Use this screen rather than the <strong>Replace</strong> option in the Site Editor: this setting decides the layout for every template, so a layout swapped there won’t stick.' );
$odn_h3( 'Changing what’s inside a layout' );
$odn_p( 'On the same screen, click <strong>Edit the … layout</strong> below your choice. Now you can move, restyle, add or remove what’s inside it, then click <strong>Save</strong>. Each layout keeps your edits if you switch away and come back.' );

$odn_h2( 'header-image', 'Your header image' );
$odn_list(
	array(
		'Go to <strong>Appearance → Header &amp; Footer</strong>, choose the <strong>Image</strong> header and click <strong>Save Changes</strong>.',
		'Click <strong>Edit the Image layout</strong>.',
		'Click the image. Then click the leftmost toolbar button, <strong>Select parent block: Cover</strong>.',
		'Click <strong>Replace</strong> in the toolbar, then <strong>Upload</strong> or <strong>Open Media Library</strong>. A wide image, about 2,000 pixels across, works best.',
		'In the sidebar, set <strong>Resolution</strong> to <strong>Full Size</strong>, so the image stays sharp across wide screens.',
		'Click <strong>Save</strong>.',
	),
	true
);
$odn_p( 'With the Cover block still selected, its sidebar settings also control the height, and the colour and strength of the overlay. A stronger overlay helps your title stay readable over a busy photo.' );

$odn_h2( 'menu', 'Your menu' );
$odn_p( 'Your menu starts by listing every published page. To change that, go to <strong>Navigation</strong> in the Site Editor, click <strong>⋮</strong> at the top of the sidebar and choose <strong>Edit</strong>. You can then add links with the <strong>+</strong> button, or drag items to reorder them.' );

$odn_h2( 'css', 'Custom CSS' );
$odn_p( 'If you know CSS, you can go further. It applies to your site only.' );
$odn_list(
	array(
		'<strong>For the whole site:</strong> open <strong>Styles</strong>, click <strong>⋮</strong> at the top of the panel, then <strong>Additional CSS</strong>.',
		'<strong>For one kind of block:</strong> go to <strong>Styles → Blocks</strong>, pick the block, then open <strong>Advanced</strong>.',
	)
);
$odn_p( 'For example, to space out the letters in your site title:' );
?>
<!-- wp:code -->
<pre class="wp-block-code"><code>.wp-block-site-title { letter-spacing: 0.05em; }</code></pre>
<!-- /wp:code -->

<?php
$odn_p( 'CSS only: anything containing HTML tags is rejected when you save.' );

$odn_h2( 'block-styles', 'Block styles and page layouts' );
$odn_p( 'Select a block while writing or editing, and look for <strong>Styles</strong> in its sidebar. Along with WordPress’s own options, the theme adds:' );
$odn_list(
	array(
		'<strong>Torn edge</strong> and <strong>Torn top edge</strong> on Group and Cover blocks: a torn-paper edge, as on the network’s banner. Give the block some padding so the tear doesn’t cut into your text.',
		'<strong>Wide caps</strong> on paragraphs and headings: spaced-out capitals, like the “Desk Network” lettering.',
		'<strong>Thick rule</strong> on separators.',
		'<strong>Framed</strong> on images.',
	)
);
$odn_p( 'For a page, use the <strong>Template</strong> setting in the sidebar to pick <strong>Page without title</strong>, <strong>Wide page</strong> or <strong>Landing</strong>. Landing has no title and leaves the layout of the page up to you.' );

$odn_h2( 'undo', 'Undoing changes' );
$odn_list(
	array(
		'<strong>Styles:</strong> open <strong>Styles</strong>, click <strong>⋮</strong>, then <strong>Reset styles</strong>. This returns colours, fonts and custom CSS to the theme’s defaults, so copy any CSS you want to keep first.',
		'<strong>A template:</strong> go to <strong>Templates</strong>, open the template’s <strong>Actions</strong> menu and choose <strong>Reset</strong>.',
	)
);

$odn_h2( 'settings', 'Settings and your profile' );
$odn_list(
	array(
		'<strong>Settings → General:</strong> site title, tagline and time zone.',
		'<strong>Settings → Reading:</strong> whether your front page shows your latest stories or a page you choose.',
		'<strong>Settings → Discussion:</strong> whether readers can comment, and how comments are moderated. Approve or remove them under <strong>Comments</strong>.',
		'<strong>Profile:</strong> your name, email, bio and password.',
		'<strong>Tools → Export:</strong> download a copy of your stories and pages at any time.',
	)
);

$odn_h2( 'limits', 'What the network looks after' );
$odn_p( 'Some things are reserved for the network team, because they affect every site: installing or changing plugins and themes, adding people to a site, and deleting a site. If you need one of these, or you get stuck, ask the network team.' );
