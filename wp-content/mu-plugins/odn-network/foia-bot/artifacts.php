<?php
/**
 * FOIA Bot artifacts: documents the bot drafts (mostly records request
 * letters), saved per conversation and downloadable as Word, Markdown or text.
 *
 * Each artifact is a private odn_foia_artifact post whose parent is the
 * conversation. The Markdown lives in post meta, not post_content, so the
 * text isn't run through the HTML filters applied to posts.
 *
 * @package ODN_Network
 */

defined( 'ABSPATH' ) || exit;

/**
 * Download formats: extension => label.
 *
 * @return array<string,string>
 */
function odn_foia_bot_download_formats() {
	$formats = array();
	if ( class_exists( 'ZipArchive' ) ) {
		$formats['docx'] = __( 'Word', 'odn' );
	}
	$formats['md']  = __( 'Markdown', 'odn' );
	$formats['txt'] = __( 'Text', 'odn' );
	return $formats;
}

/**
 * Creates or revises an artifact.
 *
 * @param int    $chat_id     Conversation ID.
 * @param string $title       Title.
 * @param string $filename    Suggested file name (no extension).
 * @param string $content     Markdown.
 * @param int    $artifact_id Artifact to revise, or 0 for a new one.
 * @return int|WP_Error Artifact ID.
 */
function odn_foia_bot_save_artifact( $chat_id, $title, $filename, $content, $artifact_id = 0 ) {
	$title    = sanitize_text_field( $title );
	$filename = sanitize_title( $filename ? $filename : $title );
	if ( '' === trim( $content ) ) {
		return new WP_Error( 'odn_foia_artifact_empty', 'The document was empty.' );
	}

	$existing = $artifact_id ? get_post( $artifact_id ) : null;
	if ( $existing && ( 'odn_foia_artifact' !== $existing->post_type || (int) $existing->post_parent !== (int) $chat_id ) ) {
		$existing = null; // Not one of this conversation's artifacts: save as new instead.
	}

	$postarr = array(
		'post_type'   => 'odn_foia_artifact',
		'post_status' => 'private',
		'post_author' => (int) get_post_field( 'post_author', $chat_id ),
		'post_parent' => (int) $chat_id,
		'post_title'  => $title ? $title : __( 'Untitled document', 'odn' ),
	);

	if ( $existing ) {
		$postarr['ID'] = $existing->ID;
		$id            = wp_update_post( wp_slash( $postarr ), true );
		$version       = (int) get_post_meta( $existing->ID, '_odn_foia_version', true ) + 1;
	} else {
		$id      = wp_insert_post( wp_slash( $postarr ), true );
		$version = 1;
	}
	if ( is_wp_error( $id ) ) {
		return $id;
	}

	update_post_meta( $id, '_odn_foia_content', wp_slash( $content ) );
	update_post_meta( $id, '_odn_foia_filename', $filename ? $filename : 'foia-document-' . $id );
	update_post_meta( $id, '_odn_foia_version', $version );

	return (int) $id;
}

/**
 * Shapes an artifact for the app.
 *
 * @param WP_Post $post Artifact.
 * @return array
 */
function odn_foia_bot_artifact_data( $post ) {
	return array(
		'id'       => $post->ID,
		'title'    => $post->post_title,
		'filename' => (string) get_post_meta( $post->ID, '_odn_foia_filename', true ),
		'content'  => (string) get_post_meta( $post->ID, '_odn_foia_content', true ),
		'version'  => (int) get_post_meta( $post->ID, '_odn_foia_version', true ),
		'updated'  => get_post_modified_time( 'c', true, $post ),
	);
}

/**
 * A conversation's artifacts, newest first.
 *
 * @param int $chat_id Conversation ID.
 * @return array[]
 */
function odn_foia_bot_list_artifacts( $chat_id ) {
	$posts = get_posts(
		array(
			'post_type'      => 'odn_foia_artifact',
			'post_status'    => 'private',
			'post_parent'    => (int) $chat_id,
			'orderby'        => 'modified',
			'order'          => 'DESC',
			'posts_per_page' => -1,
		)
	);
	return array_map( 'odn_foia_bot_artifact_data', $posts );
}

/**
 * Serves an artifact download: admin-post.php?action=odn_foia_download&id=…&format=docx|md|txt
 */
function odn_foia_bot_handle_download() {
	check_admin_referer( 'odn_foia_download' );

	$id     = isset( $_GET['id'] ) ? absint( $_GET['id'] ) : 0;
	$format = isset( $_GET['format'] ) ? sanitize_key( $_GET['format'] ) : 'md';
	$post   = get_post( $id );

	if ( ! current_user_can( odn_foia_bot_capability() ) || ! $post || 'odn_foia_artifact' !== $post->post_type
		|| (int) $post->post_author !== get_current_user_id() ) {
		wp_die( esc_html__( 'Document not found.', 'odn' ), '', array( 'response' => 404 ) );
	}
	if ( ! isset( odn_foia_bot_download_formats()[ $format ] ) ) {
		wp_die( esc_html__( 'Unknown format.', 'odn' ), '', array( 'response' => 400 ) );
	}

	$data = odn_foia_bot_artifact_data( $post );
	$name = ( $data['filename'] ? $data['filename'] : 'foia-document' ) . '.' . $format;

	switch ( $format ) {
		case 'docx':
			$body = odn_foia_bot_markdown_to_docx( $data['content'], $data['title'] );
			if ( is_wp_error( $body ) ) {
				wp_die( esc_html( $body->get_error_message() ) );
			}
			$type = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
			break;
		case 'txt':
			$body = odn_foia_bot_markdown_to_text( $data['content'] );
			$type = 'text/plain; charset=utf-8';
			break;
		default:
			$body = $data['content'];
			$type = 'text/markdown; charset=utf-8';
	}

	nocache_headers();
	header( 'Content-Type: ' . $type );
	header( 'Content-Disposition: attachment; filename="' . $name . '"' );
	header( 'Content-Length: ' . strlen( $body ) );
	header( 'X-Content-Type-Options: nosniff' );
	echo $body; // phpcs:ignore WordPress.Security.EscapeOutput
	exit;
}
add_action( 'admin_post_odn_foia_download', 'odn_foia_bot_handle_download' );

/**
 * Strips inline Markdown: **bold**, *italic*, `code`, [text](url) → text (url).
 *
 * @param string $text Markdown.
 * @return string
 */
function odn_foia_bot_strip_inline_markdown( $text ) {
	$text = preg_replace( '/\[([^\]]+)\]\(([^)\s]+)\)/', '$1 ($2)', $text );
	$text = preg_replace( '/(\*\*|__)(.+?)\1/', '$2', $text );
	$text = preg_replace( '/(?<![\w*])\*(?!\s)(.+?)(?<!\s)\*(?!\w)/', '$1', $text );
	$text = preg_replace( '/`([^`]+)`/', '$1', $text );
	return $text;
}

/**
 * Markdown → plain text, for the .txt download.
 *
 * @param string $markdown Markdown.
 * @return string
 */
function odn_foia_bot_markdown_to_text( $markdown ) {
	$lines = array();
	foreach ( preg_split( '/\R/', $markdown ) as $line ) {
		$line = preg_replace( '/^\s{0,3}#{1,6}\s+/', '', $line );
		$line = preg_replace( '/^\s{0,3}>\s?/', '', $line );
		$line = preg_replace( '/^\s*[-*+]\s+/', '• ', $line );
		if ( preg_match( '/^\s{0,3}([-*_])(\s*\1){2,}\s*$/', $line ) ) {
			$line = '';
		}
		$lines[] = odn_foia_bot_strip_inline_markdown( $line );
	}
	return trim( implode( "\r\n", $lines ) ) . "\r\n";
}

/**
 * Inline Markdown → WordprocessingML runs (bold, italic, links as "text (url)").
 *
 * @param string $text Markdown for one line.
 * @return string
 */
function odn_foia_bot_docx_runs( $text ) {
	$text = preg_replace( '/\[([^\]]+)\]\(([^)\s]+)\)/', '$1 ($2)', $text );
	$text = preg_replace( '/`([^`]+)`/', '$1', $text );

	$xml    = '';
	$tokens = preg_split( '/(\*\*.+?\*\*|__.+?__|(?<![\w*])\*(?!\s).+?(?<!\s)\*(?!\w))/', $text, -1, PREG_SPLIT_DELIM_CAPTURE | PREG_SPLIT_NO_EMPTY );
	foreach ( $tokens as $token ) {
		$props = '';
		if ( preg_match( '/^(\*\*|__)(.+)\1$/s', $token, $m ) ) {
			$props = '<w:rPr><w:b/></w:rPr>';
			$token = $m[2];
		} elseif ( preg_match( '/^\*(.+)\*$/s', $token, $m ) ) {
			$props = '<w:rPr><w:i/></w:rPr>';
			$token = $m[1];
		}
		$xml .= '<w:r>' . $props . '<w:t xml:space="preserve">' . htmlspecialchars( $token, ENT_XML1 | ENT_QUOTES, 'UTF-8' ) . '</w:t></w:r>';
	}
	return $xml;
}

/**
 * Markdown → .docx bytes. Handles what letters use: headings, paragraphs
 * (single line breaks kept, for address blocks), bullet and numbered lists,
 * block quotes, rules, bold, italic and links.
 *
 * @param string $markdown Markdown.
 * @param string $title    Document title (file properties).
 * @return string|WP_Error
 */
function odn_foia_bot_markdown_to_docx( $markdown, $title = '' ) {
	if ( ! class_exists( 'ZipArchive' ) ) {
		return new WP_Error( 'odn_foia_no_zip', __( 'Word downloads need the PHP zip extension.', 'odn' ) );
	}

	// Group lines into blocks separated by blank lines.
	$body   = '';
	$para   = array();
	$flush  = function () use ( &$para, &$body ) {
		if ( $para ) {
			$runs  = array_map( 'odn_foia_bot_docx_runs', $para );
			$body .= '<w:p>' . implode( '<w:r><w:br/></w:r>', $runs ) . '</w:p>';
			$para  = array();
		}
	};

	foreach ( preg_split( '/\R/', $markdown ) as $line ) {
		if ( '' === trim( $line ) ) {
			$flush();
			continue;
		}
		if ( preg_match( '/^\s{0,3}(#{1,6})\s+(.*)$/', $line, $m ) ) {
			$flush();
			$level = min( 3, strlen( $m[1] ) );
			$body .= '<w:p><w:pPr><w:pStyle w:val="Heading' . $level . '"/></w:pPr>' . odn_foia_bot_docx_runs( trim( $m[2], " #\t" ) ) . '</w:p>';
			continue;
		}
		if ( preg_match( '/^\s{0,3}([-*_])(\s*\1){2,}\s*$/', $line ) ) {
			$flush();
			$body .= '<w:p/>';
			continue;
		}
		if ( preg_match( '/^(\s*)([-*+]|\d+[.)])\s+(.*)$/', $line, $m ) ) {
			$flush();
			$marker = preg_match( '/\d/', $m[2] ) ? $m[2] : '•';
			$indent = 360 + 360 * min( 3, (int) floor( strlen( $m[1] ) / 2 ) );
			$body  .= '<w:p><w:pPr><w:pStyle w:val="ListParagraph"/><w:ind w:left="' . ( $indent + 360 ) . '" w:hanging="360"/></w:pPr>'
				. '<w:r><w:t xml:space="preserve">' . htmlspecialchars( $marker, ENT_XML1, 'UTF-8' ) . "</w:t></w:r><w:r><w:tab/></w:r>"
				. odn_foia_bot_docx_runs( $m[3] ) . '</w:p>';
			continue;
		}
		if ( preg_match( '/^\s{0,3}>\s?(.*)$/', $line, $m ) ) {
			$flush();
			$body .= '<w:p><w:pPr><w:pStyle w:val="Quote"/></w:pPr>' . odn_foia_bot_docx_runs( $m[1] ) . '</w:p>';
			continue;
		}
		// Markdown hard line break (two trailing spaces or a backslash) is just a line break here.
		$para[] = preg_replace( '/(\s{2,}|\\\\)$/', '', rtrim( $line, "\r" ) );
	}
	$flush();

	$ns       = 'xmlns:w="http://schemas.openxmlformats.org/wordprocessingml/2006/main"';
	$document = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
		. '<w:document ' . $ns . '><w:body>' . $body
		. '<w:sectPr><w:pgSz w:w="12240" w:h="15840"/><w:pgMar w:top="1440" w:right="1440" w:bottom="1440" w:left="1440" w:header="720" w:footer="720" w:gutter="0"/></w:sectPr>'
		. '</w:body></w:document>';

	$heading = function ( $level, $size ) {
		return '<w:style w:type="paragraph" w:styleId="Heading' . $level . '"><w:name w:val="heading ' . $level . '"/><w:basedOn w:val="Normal"/><w:next w:val="Normal"/><w:qFormat/>'
			. '<w:pPr><w:keepNext/><w:spacing w:before="240" w:after="120"/><w:outlineLvl w:val="' . ( $level - 1 ) . '"/></w:pPr><w:rPr><w:b/><w:sz w:val="' . $size . '"/></w:rPr></w:style>';
	};
	$styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
		. '<w:styles ' . $ns . '>'
		. '<w:docDefaults><w:rPrDefault><w:rPr><w:rFonts w:ascii="Times New Roman" w:hAnsi="Times New Roman" w:eastAsia="Times New Roman" w:cs="Times New Roman"/><w:sz w:val="24"/><w:szCs w:val="24"/><w:lang w:val="en-US"/></w:rPr></w:rPrDefault>'
		. '<w:pPrDefault><w:pPr><w:spacing w:after="200" w:line="264" w:lineRule="auto"/></w:pPr></w:pPrDefault></w:docDefaults>'
		. '<w:style w:type="paragraph" w:default="1" w:styleId="Normal"><w:name w:val="Normal"/><w:qFormat/></w:style>'
		. $heading( 1, 32 ) . $heading( 2, 28 ) . $heading( 3, 24 )
		. '<w:style w:type="paragraph" w:styleId="ListParagraph"><w:name w:val="List Paragraph"/><w:basedOn w:val="Normal"/><w:pPr><w:spacing w:after="80"/></w:pPr></w:style>'
		. '<w:style w:type="paragraph" w:styleId="Quote"><w:name w:val="Quote"/><w:basedOn w:val="Normal"/><w:pPr><w:ind w:left="720" w:right="720"/></w:pPr><w:rPr><w:i/></w:rPr></w:style>'
		. '</w:styles>';

	$content_types = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
		. '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
		. '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
		. '<Default Extension="xml" ContentType="application/xml"/>'
		. '<Override PartName="/word/document.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml"/>'
		. '<Override PartName="/word/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.wordprocessingml.styles+xml"/>'
		. '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
		. '</Types>';

	$rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
		. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
		. '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="word/document.xml"/>'
		. '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
		. '</Relationships>';

	$doc_rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
		. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
		. '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
		. '</Relationships>';

	$core = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
		. '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
		. '<dc:title>' . htmlspecialchars( $title, ENT_XML1, 'UTF-8' ) . '</dc:title><dc:creator>FOIA Bot</dc:creator>'
		. '<dcterms:created xsi:type="dcterms:W3CDTF">' . gmdate( 'Y-m-d\TH:i:s\Z' ) . '</dcterms:created>'
		. '</cp:coreProperties>';

	$file = wp_tempnam( 'foia-docx' );
	$zip  = new ZipArchive();
	if ( true !== $zip->open( $file, ZipArchive::OVERWRITE ) ) {
		return new WP_Error( 'odn_foia_zip', __( 'Couldn’t create the Word file.', 'odn' ) );
	}
	$zip->addFromString( '[Content_Types].xml', $content_types );
	$zip->addFromString( '_rels/.rels', $rels );
	$zip->addFromString( 'word/document.xml', $document );
	$zip->addFromString( 'word/styles.xml', $styles );
	$zip->addFromString( 'word/_rels/document.xml.rels', $doc_rels );
	$zip->addFromString( 'docProps/core.xml', $core );
	$zip->close();

	$bytes = (string) file_get_contents( $file );
	wp_delete_file( $file );
	return $bytes;
}
