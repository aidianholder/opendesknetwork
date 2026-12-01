<?php
/**
 * FOIA Bot: a public-records research assistant in the admin (Dashboard → FOIA Bot).
 *
 * The browser only ever talks to this site's REST API. This file holds the
 * OpenAI key server-side and calls the OpenAI Responses API with web search, so
 * the key never reaches the browser.
 *
 * Configure in wp-config.php (outside this repo, so the key is never committed):
 *
 *     define( 'ODN_OPENAI_API_KEY', 'sk-...' );
 *
 * or set the OPENAI_API_KEY environment variable on the server. Optional:
 *
 *     define( 'ODN_FOIA_BOT_MODEL', 'gpt-6.2-astra' );         // Any Responses API model with web search.
 *     define( 'ODN_FOIA_BOT_HOURLY_LIMIT', 40 );                // Messages per user per hour.
 *     define( 'ODN_FOIA_BOT_VECTOR_STORE_IDS', 'vs_abc,vs_def' ); // See foia-bot/knowledge.php.
 *
 * Conversations and artifacts (request letters etc.) are private posts on the
 * current site, visible only to the user who made them.
 *
 * The bot's instructions live in foia-bot/prompt.md.
 *
 * @package ODN_Network
 */

defined( 'ABSPATH' ) || exit;

define( 'ODN_FOIA_BOT_DIR', ODN_NETWORK_DIR . '/foia-bot' );

require ODN_FOIA_BOT_DIR . '/openai.php';
require ODN_FOIA_BOT_DIR . '/artifacts.php';
require ODN_FOIA_BOT_DIR . '/knowledge.php';

/**
 * The OpenAI API key, from wp-config.php or the server environment.
 *
 * @return string Empty when not configured.
 */
function odn_foia_bot_api_key() {
	if ( defined( 'ODN_OPENAI_API_KEY' ) && ODN_OPENAI_API_KEY ) {
		return (string) ODN_OPENAI_API_KEY;
	}
	$key = getenv( 'OPENAI_API_KEY' );
	if ( ! $key && isset( $_SERVER['OPENAI_API_KEY'] ) ) {
		$key = $_SERVER['OPENAI_API_KEY']; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
	}
	return $key ? trim( (string) $key ) : '';
}

/**
 * The model the bot uses.
 *
 * @return string
 */
function odn_foia_bot_model() {
	$model = defined( 'ODN_FOIA_BOT_MODEL' ) && ODN_FOIA_BOT_MODEL ? ODN_FOIA_BOT_MODEL : 'gpt-6.2-astra';
	return (string) apply_filters( 'odn_foia_bot_model', $model );
}

/**
 * Capability needed to use the bot. Publishers and super admins both have it.
 *
 * @return string
 */
function odn_foia_bot_capability() {
	return (string) apply_filters( 'odn_foia_bot_capability', 'edit_posts' );
}

/**
 * Registers the private post types that hold conversations and artifacts.
 */
function odn_foia_bot_register_post_types() {
	$args = array(
		'public'       => false,
		'show_ui'      => false,
		'show_in_rest' => false,
		'rewrite'      => false,
		'query_var'    => false,
		'can_export'   => false,
		'supports'     => array( 'title', 'author' ),
	);
	register_post_type( 'odn_foia_chat', $args + array( 'label' => __( 'FOIA Bot conversations', 'odn' ) ) );
	register_post_type( 'odn_foia_artifact', $args + array( 'label' => __( 'FOIA Bot artifacts', 'odn' ) ) );
}
add_action( 'init', 'odn_foia_bot_register_post_types' );

/**
 * Adds the FOIA Bot screen to the admin menu.
 */
function odn_foia_bot_add_menu() {
	$hook = add_menu_page(
		__( 'FOIA Bot', 'odn' ),
		__( 'FOIA Bot', 'odn' ),
		odn_foia_bot_capability(),
		'odn-foia-bot',
		'odn_foia_bot_render_page',
		'dashicons-media-document',
		27
	);
	add_action( "admin_print_scripts-{$hook}", 'odn_foia_bot_enqueue' );
}
add_action( 'admin_menu', 'odn_foia_bot_add_menu' );

/**
 * Loads the chat app on the FOIA Bot screen.
 */
function odn_foia_bot_enqueue() {
	// content_url(), not plugins_url(): the mu-plugin may be symlinked in development.
	$base = content_url( 'mu-plugins/odn-network/foia-bot/' );
	wp_enqueue_style( 'odn-foia-bot', $base . 'app.css', array(), filemtime( ODN_FOIA_BOT_DIR . '/app.css' ) );
	wp_enqueue_script( 'odn-foia-bot', $base . 'app.js', array( 'wp-api-fetch' ), filemtime( ODN_FOIA_BOT_DIR . '/app.js' ), true );
	wp_localize_script(
		'odn-foia-bot',
		'odnFoiaBot',
		array(
			'configured'  => '' !== odn_foia_bot_api_key(),
			'downloadUrl' => admin_url( 'admin-post.php' ),
			'nonce'       => wp_create_nonce( 'odn_foia_download' ),
			'formats'     => odn_foia_bot_download_formats(),
		)
	);
}

/**
 * Renders the FOIA Bot screen. The app in app.js fills #odn-foia-bot.
 */
function odn_foia_bot_render_page() {
	echo '<div class="wrap odn-foia-wrap">';
	echo '<h1>' . esc_html__( 'FOIA Bot', 'odn' ) . '</h1>';

	if ( '' === odn_foia_bot_api_key() ) {
		echo '<div class="notice notice-warning"><p>';
		if ( is_super_admin() ) {
			echo wp_kses_post(
				__( 'FOIA Bot needs an OpenAI API key. Add <code>define( \'ODN_OPENAI_API_KEY\', \'sk-…\' );</code> to <code>wp-config.php</code>, or set the <code>OPENAI_API_KEY</code> environment variable on the server.', 'odn' )
			);
		} else {
			esc_html_e( 'FOIA Bot isn’t set up yet. Please ask a network admin to configure it.', 'odn' );
		}
		echo '</p></div></div>';
		return;
	}

	echo '<div id="odn-foia-bot" class="odn-foia"><p>' . esc_html__( 'Loading…', 'odn' ) . '</p></div>';
	echo '<noscript><p>' . esc_html__( 'FOIA Bot needs JavaScript.', 'odn' ) . '</p></noscript>';
	echo '</div>';
}

/**
 * Registers the REST routes the chat app uses.
 */
function odn_foia_bot_register_routes() {
	$can = function () {
		return current_user_can( odn_foia_bot_capability() );
	};
	$id  = array(
		'id' => array(
			'type'     => 'integer',
			'required' => true,
		),
	);

	register_rest_route(
		'odn/v1',
		'/foia-bot/chats',
		array(
			'methods'             => 'GET',
			'callback'            => 'odn_foia_bot_rest_list_chats',
			'permission_callback' => $can,
		)
	);
	register_rest_route(
		'odn/v1',
		'/foia-bot/chats/(?P<id>\d+)',
		array(
			array(
				'methods'             => 'GET',
				'callback'            => 'odn_foia_bot_rest_get_chat',
				'permission_callback' => $can,
				'args'                => $id,
			),
			array(
				'methods'             => 'DELETE',
				'callback'            => 'odn_foia_bot_rest_delete_chat',
				'permission_callback' => $can,
				'args'                => $id,
			),
		)
	);
	register_rest_route(
		'odn/v1',
		'/foia-bot/chats/(?P<id>\d+)/messages',
		array(
			'methods'             => 'POST',
			'callback'            => 'odn_foia_bot_rest_send',
			'permission_callback' => $can,
			'args'                => $id + array(
				'message' => array(
					'type'      => 'string',
					'required'  => true,
					'minLength' => 1,
					'maxLength' => 20000,
				),
			),
		)
	);
}
add_action( 'rest_api_init', 'odn_foia_bot_register_routes' );

/**
 * Loads a conversation the current user owns.
 *
 * @param int $id Post ID.
 * @return WP_Post|WP_Error
 */
function odn_foia_bot_get_owned_chat( $id ) {
	$post = get_post( (int) $id );
	if ( ! $post || 'odn_foia_chat' !== $post->post_type || (int) $post->post_author !== get_current_user_id() ) {
		return new WP_Error( 'odn_foia_not_found', __( 'Conversation not found.', 'odn' ), array( 'status' => 404 ) );
	}
	return $post;
}

/**
 * The stored messages of a conversation.
 *
 * Each is [ role => user|assistant, text, sources => [ [url, title] ], artifacts => int[], time ].
 *
 * @param int $chat_id Conversation ID.
 * @return array[]
 */
function odn_foia_bot_get_messages( $chat_id ) {
	$messages = get_post_meta( $chat_id, '_odn_foia_messages', true );
	return is_array( $messages ) ? $messages : array();
}

/**
 * Shapes a conversation for the app.
 *
 * @param WP_Post $post Conversation.
 * @return array
 */
function odn_foia_bot_chat_summary( $post ) {
	return array(
		'id'      => $post->ID,
		'title'   => $post->post_title,
		'updated' => get_post_modified_time( 'c', true, $post ),
	);
}

/**
 * GET /foia-bot/chats: the current user's conversations, newest first.
 *
 * @return array
 */
function odn_foia_bot_rest_list_chats() {
	$posts = get_posts(
		array(
			'post_type'      => 'odn_foia_chat',
			'post_status'    => 'private',
			'author'         => get_current_user_id(),
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'posts_per_page' => 100,
		)
	);
	return array_map( 'odn_foia_bot_chat_summary', $posts );
}

/**
 * GET /foia-bot/chats/<id>: one conversation with its messages and artifacts.
 *
 * @param WP_REST_Request $request Request.
 * @return array|WP_Error
 */
function odn_foia_bot_rest_get_chat( $request ) {
	$post = odn_foia_bot_get_owned_chat( $request['id'] );
	if ( is_wp_error( $post ) ) {
		return $post;
	}
	return odn_foia_bot_chat_summary( $post ) + array(
		'messages'  => odn_foia_bot_get_messages( $post->ID ),
		'artifacts' => odn_foia_bot_list_artifacts( $post->ID ),
	);
}

/**
 * DELETE /foia-bot/chats/<id>: deletes a conversation and its artifacts.
 *
 * @param WP_REST_Request $request Request.
 * @return array|WP_Error
 */
function odn_foia_bot_rest_delete_chat( $request ) {
	$post = odn_foia_bot_get_owned_chat( $request['id'] );
	if ( is_wp_error( $post ) ) {
		return $post;
	}
	foreach ( odn_foia_bot_list_artifacts( $post->ID ) as $artifact ) {
		wp_delete_post( $artifact['id'], true );
	}
	wp_delete_post( $post->ID, true );
	return array( 'deleted' => true );
}

/**
 * Counts this hour's messages for the current user and enforces the limit.
 *
 * @return true|WP_Error
 */
function odn_foia_bot_check_rate_limit() {
	$limit = (int) apply_filters( 'odn_foia_bot_hourly_limit', defined( 'ODN_FOIA_BOT_HOURLY_LIMIT' ) ? ODN_FOIA_BOT_HOURLY_LIMIT : 40 );
	if ( $limit <= 0 || is_super_admin() ) {
		return true;
	}
	$key   = 'odn_foia_rate_' . get_current_user_id() . '_' . gmdate( 'YmdH' );
	$count = (int) get_site_transient( $key );
	if ( $count >= $limit ) {
		return new WP_Error( 'odn_foia_rate_limited', __( 'You’ve reached this hour’s FOIA Bot limit. Please try again later.', 'odn' ), array( 'status' => 429 ) );
	}
	set_site_transient( $key, $count + 1, HOUR_IN_SECONDS );
	return true;
}

/**
 * POST /foia-bot/chats/<id>/messages: sends a message (id 0 starts a new
 * conversation) and returns the bot's reply.
 *
 * @param WP_REST_Request $request Request.
 * @return array|WP_Error
 */
function odn_foia_bot_rest_send( $request ) {
	if ( '' === odn_foia_bot_api_key() ) {
		return new WP_Error( 'odn_foia_not_configured', __( 'FOIA Bot isn’t set up yet.', 'odn' ), array( 'status' => 503 ) );
	}

	$text = trim( (string) $request['message'] );
	if ( '' === $text ) {
		return new WP_Error( 'odn_foia_empty', __( 'Please type a message.', 'odn' ), array( 'status' => 400 ) );
	}

	$limited = odn_foia_bot_check_rate_limit();
	if ( is_wp_error( $limited ) ) {
		return $limited;
	}

	if ( (int) $request['id'] ) {
		$chat = odn_foia_bot_get_owned_chat( $request['id'] );
		if ( is_wp_error( $chat ) ) {
			return $chat;
		}
		$chat_id = $chat->ID;
	} else {
		$chat_id = wp_insert_post(
			wp_slash(
				array(
					'post_type'   => 'odn_foia_chat',
					'post_status' => 'private',
					'post_author' => get_current_user_id(),
					'post_title'  => wp_trim_words( $text, 10, '…' ),
				)
			),
			true
		);
		if ( is_wp_error( $chat_id ) ) {
			return $chat_id;
		}
	}

	$messages   = odn_foia_bot_get_messages( $chat_id );
	$messages[] = array(
		'role' => 'user',
		'text' => $text,
		'time' => gmdate( 'c' ),
	);
	update_post_meta( $chat_id, '_odn_foia_messages', wp_slash( $messages ) );

	$reply = odn_foia_bot_run_turn( $chat_id, $text, $messages );

	if ( is_wp_error( $reply ) ) {
		$assistant = array(
			'role'  => 'assistant',
			'text'  => $reply->get_error_message(),
			'error' => true,
			'time'  => gmdate( 'c' ),
		);
	} else {
		$assistant = array(
			'role'      => 'assistant',
			'text'      => $reply['text'],
			'sources'   => $reply['sources'],
			'artifacts' => $reply['artifacts'],
			'time'      => gmdate( 'c' ),
		);
	}
	$messages[] = $assistant;
	update_post_meta( $chat_id, '_odn_foia_messages', wp_slash( $messages ) );

	// Bump the modified date so the conversation moves to the top of the list.
	wp_update_post( array( 'ID' => $chat_id ) );

	return odn_foia_bot_chat_summary( get_post( $chat_id ) ) + array(
		'message'   => $assistant,
		'artifacts' => odn_foia_bot_list_artifacts( $chat_id ),
	);
}
