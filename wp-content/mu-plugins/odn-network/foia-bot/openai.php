<?php
/**
 * FOIA Bot's conversation with the OpenAI Responses API.
 *
 * One user message is one "turn": we send it with the bot's instructions and
 * tools, run any function calls the model makes (create_artifact), send their
 * results back, and repeat until the model answers in text. OpenAI keeps the
 * conversation's state, so each request only carries what's new and points at
 * the previous response by ID.
 *
 * @package ODN_Network
 */

defined( 'ABSPATH' ) || exit;

// Most model round trips in one turn (each artifact saved costs one).
const ODN_FOIA_BOT_MAX_STEPS = 6;

/**
 * The bot's instructions: prompt.md, plus how to use this app's tools and who
 * is asking.
 *
 * @return string
 */
function odn_foia_bot_instructions() {
	$prompt = (string) @file_get_contents( ODN_FOIA_BOT_DIR . '/prompt.md' ); // phpcs:ignore WordPress.PHP.NoSilencedErrors

	$user    = wp_get_current_user();
	$context = array(
		'Today’s date: ' . wp_date( 'F j, Y' ) . '.',
		'The reporter: ' . $user->display_name . ', writing for ' . get_bloginfo( 'name' ) . ' (' . home_url( '/' ) . ').',
	);

	$app = <<<'TXT'
## How this app works

- Use web search to look up current statutes, regulations, case law, agency records policies, fee schedules and response deadlines, and to find the right public records officer or custodian (name, title, email, mailing address, online portal). Prefer official government and court sources. Cite your sources with links.
- If a knowledge base (file search) is available, search it first for statutes and precedents, and say which document you relied on. Use web search to fill gaps and to confirm anything that may have changed.
- When you write a records request letter, appeal, or any other document the reporter will send or keep, call the create_artifact tool with the complete document in Markdown. The reporter downloads it from the app. Do not paste the whole document into your reply; briefly say what you drafted and anything they should check or fill in.
- To revise a document you already created, call create_artifact again with its artifact_id and the complete revised text.
- In letters, use square-bracket placeholders like [PHONE NUMBER] for details you don't know. Never invent contact details, statute numbers or case citations; if you couldn't verify one, say so.
- You are a research aid, not a lawyer. When a reporter faces a denial or litigation, suggest they consult a media lawyer or press-freedom hotline.
TXT;

	$instructions = trim( $prompt ) . "\n\n" . $app . "\n\n## Context\n\n" . implode( "\n", $context );

	return (string) apply_filters( 'odn_foia_bot_instructions', $instructions );
}

/**
 * The tools offered to the model: web search, artifacts, and (via the
 * odn_foia_bot_tools filter) anything else, such as file search over a
 * knowledge base (see knowledge.php).
 *
 * @return array[]
 */
function odn_foia_bot_tools() {
	$tools = array(
		array(
			'type'                => 'web_search',
			'search_context_size' => 'medium',
			'user_location'       => array(
				'type'    => 'approximate',
				'country' => 'US',
			),
		),
		array(
			'type'        => 'function',
			'name'        => 'create_artifact',
			'description' => 'Save a document the reporter can download, such as a public records request letter, appeal, or records checklist. Pass artifact_id to replace an existing artifact with a revised version.',
			'strict'      => true,
			'parameters'  => array(
				'type'                 => 'object',
				'additionalProperties' => false,
				'required'             => array( 'title', 'filename', 'content', 'artifact_id' ),
				'properties'           => array(
					'title'       => array(
						'type'        => 'string',
						'description' => 'Short human-readable title, e.g. "CPRA request to LAPD for use-of-force reports".',
					),
					'filename'    => array(
						'type'        => 'string',
						'description' => 'Suggested file name without extension, e.g. "lapd-use-of-force-cpra-request".',
					),
					'content'     => array(
						'type'        => 'string',
						'description' => 'The complete document in Markdown.',
					),
					'artifact_id' => array(
						'type'        => array( 'integer', 'null' ),
						'description' => 'ID of the artifact to revise, or null to create a new one.',
					),
				),
			),
		),
	);

	return (array) apply_filters( 'odn_foia_bot_tools', $tools );
}

/**
 * Sends one request to the Responses API.
 *
 * @param array $body Request body.
 * @return array|WP_Error Decoded response.
 */
function odn_foia_bot_request( $body ) {
	$response = wp_remote_post(
		'https://api.openai.com/v1/responses',
		array(
			'timeout' => (int) apply_filters( 'odn_foia_bot_timeout', 180 ),
			'headers' => array(
				'Authorization' => 'Bearer ' . odn_foia_bot_api_key(),
				'Content-Type'  => 'application/json',
			),
			'body'    => wp_json_encode( $body ),
		)
	);

	if ( is_wp_error( $response ) ) {
		return new WP_Error( 'odn_foia_http', __( 'Couldn’t reach OpenAI. Please try again.', 'odn' ) . ' (' . $response->get_error_message() . ')' );
	}

	$status = (int) wp_remote_retrieve_response_code( $response );
	$data   = json_decode( wp_remote_retrieve_body( $response ), true );

	if ( $status >= 400 || ! is_array( $data ) ) {
		$detail = is_array( $data ) && isset( $data['error']['message'] ) ? $data['error']['message'] : '';
		switch ( $status ) {
			case 401:
				$message = __( 'OpenAI rejected the API key. A network admin needs to check it.', 'odn' );
				break;
			case 429:
				$message = __( 'OpenAI is rate-limiting requests or the account is out of credit. Please try again shortly.', 'odn' );
				break;
			default:
				$message = __( 'OpenAI returned an error.', 'odn' );
		}
		return new WP_Error( 'odn_foia_api', trim( $message . ' ' . $detail ), array( 'status' => $status ) );
	}

	if ( isset( $data['status'] ) && 'failed' === $data['status'] ) {
		$detail = isset( $data['error']['message'] ) ? $data['error']['message'] : '';
		return new WP_Error( 'odn_foia_api', trim( __( 'The request failed.', 'odn' ) . ' ' . $detail ) );
	}

	return $data;
}

/**
 * Rebuilds the conversation as plain input items, for when OpenAI no longer
 * has the previous response (it keeps them for a limited time).
 *
 * @param array[] $messages Stored messages, the last being the new user message.
 * @return array[]
 */
function odn_foia_bot_replay_input( $messages ) {
	$input = array();
	foreach ( $messages as $message ) {
		if ( ! empty( $message['error'] ) || '' === (string) $message['text'] ) {
			continue;
		}
		$input[] = array(
			'role'    => 'user' === $message['role'] ? 'user' : 'assistant',
			'content' => $message['text'],
		);
	}
	return $input;
}

/**
 * Runs one turn of the conversation.
 *
 * @param int     $chat_id  Conversation ID.
 * @param string  $text     The user's message.
 * @param array[] $messages All stored messages, ending with this one.
 * @return array|WP_Error [ text, sources => [ [url, title] ], artifacts => int[] ]
 */
function odn_foia_bot_run_turn( $chat_id, $text, $messages ) {
	if ( function_exists( 'set_time_limit' ) ) {
		@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors
	}

	$previous = (string) get_post_meta( $chat_id, '_odn_foia_response_id', true );
	$input    = array(
		array(
			'role'    => 'user',
			'content' => $text,
		),
	);

	// Retrieved passages from a local knowledge base, if one is wired up (see knowledge.php).
	$context = (string) apply_filters( 'odn_foia_bot_context', '', $text, $chat_id );
	if ( '' !== $context ) {
		array_unshift(
			$input,
			array(
				'role'    => 'developer',
				'content' => "Reference material from the knowledge base for the next message:\n\n" . $context,
			)
		);
	}

	$base = array(
		'model'        => odn_foia_bot_model(),
		'instructions' => odn_foia_bot_instructions(),
		'tools'        => odn_foia_bot_tools(),
		'tool_choice'  => 'auto',
		'include'      => array( 'web_search_call.action.sources' ),
		'store'        => true,
	);
	$base = (array) apply_filters( 'odn_foia_bot_request_body', $base, $chat_id );

	$reply_text = array();
	$sources    = array();
	$artifacts  = array();
	$replayed   = false;

	for ( $step = 0; $step < ODN_FOIA_BOT_MAX_STEPS; $step++ ) {
		$body = $base + array( 'input' => $input );
		if ( '' !== $previous ) {
			$body['previous_response_id'] = $previous;
		}

		$response = odn_foia_bot_request( $body );

		// OpenAI has expired the stored conversation: resend it from our copy, once.
		if ( is_wp_error( $response ) && '' !== $previous && ! $replayed && 0 === $step
			&& false !== stripos( $response->get_error_message(), 'previous' ) ) {
			$replayed = true;
			$previous = '';
			$input    = odn_foia_bot_replay_input( $messages );
			--$step;
			continue;
		}
		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$previous = (string) $response['id'];
		update_post_meta( $chat_id, '_odn_foia_response_id', $previous );

		$parsed       = odn_foia_bot_parse_output( $response );
		$reply_text[] = $parsed['text'];
		foreach ( $parsed['sources'] as $url => $title ) {
			if ( ! isset( $sources[ $url ] ) || '' === $sources[ $url ] ) {
				$sources[ $url ] = $title;
			}
		}

		if ( ! $parsed['calls'] ) {
			break;
		}

		// Run the model's function calls and send their results back.
		$input = array();
		foreach ( $parsed['calls'] as $call ) {
			$result = odn_foia_bot_run_tool( $call['name'], $call['arguments'], $chat_id );
			if ( isset( $result['artifact_id'] ) ) {
				$artifacts[] = (int) $result['artifact_id'];
			}
			$input[] = array(
				'type'    => 'function_call_output',
				'call_id' => $call['call_id'],
				'output'  => wp_json_encode( $result ),
			);
		}
	}

	$reply = trim( implode( "\n\n", array_filter( $reply_text ) ) );
	if ( '' === $reply ) {
		$reply = $artifacts ? __( 'I’ve saved the document. You can download it from the panel on the right.', 'odn' ) : __( 'Sorry, I couldn’t finish that. Please try again.', 'odn' );
	}

	$list = array();
	foreach ( $sources as $url => $title ) {
		$list[] = array(
			'url'   => $url,
			'title' => $title,
		);
	}

	return array(
		'text'      => $reply,
		'sources'   => $list,
		'artifacts' => array_values( array_unique( $artifacts ) ),
	);
}

/**
 * Pulls the reply text, cited sources and function calls out of a response.
 *
 * @param array $response Decoded Responses API response.
 * @return array [ text, sources => url => title, calls => [ [call_id, name, arguments] ] ]
 */
function odn_foia_bot_parse_output( $response ) {
	$text    = array();
	$sources = array();
	$calls   = array();

	foreach ( isset( $response['output'] ) ? (array) $response['output'] : array() as $item ) {
		$type = isset( $item['type'] ) ? $item['type'] : '';

		if ( 'message' === $type ) {
			foreach ( (array) $item['content'] as $part ) {
				if ( isset( $part['type'] ) && 'output_text' === $part['type'] ) {
					$text[] = (string) $part['text'];
					foreach ( isset( $part['annotations'] ) ? (array) $part['annotations'] : array() as $note ) {
						if ( isset( $note['type'], $note['url'] ) && 'url_citation' === $note['type'] ) {
							$sources[ $note['url'] ] = isset( $note['title'] ) ? (string) $note['title'] : '';
						}
					}
				}
			}
		} elseif ( 'function_call' === $type ) {
			$calls[] = array(
				'call_id'   => (string) $item['call_id'],
				'name'      => (string) $item['name'],
				'arguments' => (string) $item['arguments'],
			);
		}
	}

	return array(
		'text'    => trim( implode( "\n\n", $text ) ),
		'sources' => (array) apply_filters( 'odn_foia_bot_sources', $sources, $response ),
		'calls'   => $calls,
	);
}

/**
 * Runs a function call from the model.
 *
 * @param string $name      Tool name.
 * @param string $arguments JSON arguments.
 * @param int    $chat_id   Conversation ID.
 * @return array Result sent back to the model.
 */
function odn_foia_bot_run_tool( $name, $arguments, $chat_id ) {
	$args = json_decode( $arguments, true );
	if ( ! is_array( $args ) ) {
		return array( 'error' => 'Arguments were not valid JSON.' );
	}

	if ( 'create_artifact' === $name ) {
		$saved = odn_foia_bot_save_artifact(
			$chat_id,
			isset( $args['title'] ) ? (string) $args['title'] : '',
			isset( $args['filename'] ) ? (string) $args['filename'] : '',
			isset( $args['content'] ) ? (string) $args['content'] : '',
			isset( $args['artifact_id'] ) ? (int) $args['artifact_id'] : 0
		);
		if ( is_wp_error( $saved ) ) {
			return array( 'error' => $saved->get_error_message() );
		}
		return array(
			'artifact_id' => $saved,
			'status'      => 'saved',
			'note'        => 'The reporter can now see and download this document.',
		);
	}

	/**
	 * Handles a function tool added through odn_foia_bot_tools.
	 *
	 * @param array|null $result    Result to send back to the model, or null if unhandled.
	 * @param string     $name      Tool name.
	 * @param array      $args      Decoded arguments.
	 * @param int        $chat_id   Conversation ID.
	 */
	$result = apply_filters( 'odn_foia_bot_run_tool', null, $name, $args, $chat_id );
	return is_array( $result ) ? $result : array( 'error' => "Unknown tool: {$name}" );
}
