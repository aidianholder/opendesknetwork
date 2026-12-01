<?php
/**
 * FOIA Bot knowledge base (RAG). Not populated yet: this file is the place
 * to plug one in. There are two ways, and the rest of the bot needs no changes
 * for either.
 *
 * 1. OpenAI vector stores (least code). Upload the reference documents (the
 *    PDFs in ODN/foia_docs, state statutes, open-government guides…) to an
 *    OpenAI vector store, then add to wp-config.php:
 *
 *        define( 'ODN_FOIA_BOT_VECTOR_STORE_IDS', 'vs_abc123' ); // comma-separate several
 *
 *    The model then gets OpenAI's file_search tool over those stores, searches
 *    them when it needs to, and the prompt tells it to prefer them over the web.
 *
 * 2. Your own embeddings. Embed the documents yourself (for example with
 *    text-embedding-3-small) into any store, then hook odn_foia_bot_context to
 *    return the passages that best match the user's message. They're sent to
 *    the model as reference material ahead of that message:
 *
 *        add_filter( 'odn_foia_bot_context', function ( $context, $message, $chat_id ) {
 *            return my_search_passages( $message, 5 ); // string of passages with their sources
 *        }, 10, 3 );
 *
 * Other hooks: odn_foia_bot_tools (add tools), odn_foia_bot_run_tool (handle
 * your own function tools), odn_foia_bot_instructions, odn_foia_bot_model,
 * odn_foia_bot_request_body.
 *
 * @package ODN_Network
 */

defined( 'ABSPATH' ) || exit;

/**
 * Vector store IDs to search, from ODN_FOIA_BOT_VECTOR_STORE_IDS.
 *
 * @return string[]
 */
function odn_foia_bot_vector_store_ids() {
	$ids = defined( 'ODN_FOIA_BOT_VECTOR_STORE_IDS' ) ? (string) ODN_FOIA_BOT_VECTOR_STORE_IDS : '';
	$ids = array_values( array_filter( array_map( 'trim', explode( ',', $ids ) ) ) );
	return (array) apply_filters( 'odn_foia_bot_vector_store_ids', $ids );
}

/**
 * Adds file search over the knowledge base when vector stores are configured.
 *
 * @param array[] $tools Tools.
 * @return array[]
 */
function odn_foia_bot_add_file_search( $tools ) {
	$ids = odn_foia_bot_vector_store_ids();
	if ( $ids ) {
		$tools[] = array(
			'type'             => 'file_search',
			'vector_store_ids' => $ids,
			'max_num_results'  => 8,
		);
	}
	return $tools;
}
add_filter( 'odn_foia_bot_tools', 'odn_foia_bot_add_file_search' );

/**
 * Credits knowledge-base documents the model cited, alongside web sources.
 *
 * @param array $sources  url => title from web citations.
 * @param array $response Decoded Responses API response.
 * @return array
 */
function odn_foia_bot_file_citations( $sources, $response ) {
	foreach ( isset( $response['output'] ) ? (array) $response['output'] : array() as $item ) {
		if ( ! isset( $item['type'] ) || 'message' !== $item['type'] ) {
			continue;
		}
		foreach ( (array) $item['content'] as $part ) {
			foreach ( isset( $part['annotations'] ) ? (array) $part['annotations'] : array() as $note ) {
				if ( isset( $note['type'] ) && 'file_citation' === $note['type'] && ! empty( $note['filename'] ) ) {
					$sources[ 'file:' . $note['filename'] ] = $note['filename'];
				}
			}
		}
	}
	return $sources;
}
add_filter( 'odn_foia_bot_sources', 'odn_foia_bot_file_citations', 10, 2 );
