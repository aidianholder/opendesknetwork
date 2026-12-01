/**
 * FOIA Bot chat app (Dashboard → FOIA Bot). No build step.
 *
 * Talks only to this site's REST API (odn/v1/foia-bot/…); the OpenAI key stays
 * on the server.
 */
( function () {
	'use strict';

	var cfg = window.odnFoiaBot || {};
	var apiFetch = window.wp && window.wp.apiFetch;
	var root = document.getElementById( 'odn-foia-bot' );
	if ( ! root || ! apiFetch ) {
		return;
	}

	var state = {
		chats: [],
		chatId: 0,
		messages: [],
		artifacts: [],
		busy: false,
	};

	// ---------------------------------------------------------------- Markdown

	function esc( s ) {
		return String( s )
			.replace( /&/g, '&amp;' )
			.replace( /</g, '&lt;' )
			.replace( />/g, '&gt;' )
			.replace( /"/g, '&quot;' );
	}

	function safeUrl( url ) {
		return /^(https?:|mailto:)/i.test( url ) ? url : '';
	}

	// Inline Markdown on already-escaped text.
	function inline( s ) {
		var codes = [];
		s = s.replace( /`([^`]+)`/g, function ( m, c ) {
			codes.push( '<code>' + c + '</code>' );
			return '\u0000' + ( codes.length - 1 ) + '\u0000';
		} );
		s = s.replace( /\[([^\]]+)\]\(([^)\s]+)\)/g, function ( m, text, url ) {
			var href = safeUrl( url.replace( /&amp;/g, '&' ) );
			return href ? '<a href="' + esc( href ) + '" target="_blank" rel="noopener noreferrer">' + text + '</a>' : text;
		} );
		s = s.replace( /(^|[\s(])(https?:\/\/[^\s<)]+)/g, function ( m, pre, url ) {
			return pre + '<a href="' + url + '" target="_blank" rel="noopener noreferrer">' + url + '</a>';
		} );
		s = s.replace( /(\*\*|__)(.+?)\1/g, '<strong>$2</strong>' );
		s = s.replace( /(^|[^\w*])\*(?!\s)(.+?)\*(?!\w)/g, '$1<em>$2</em>' );
		return s.replace( /\u0000(\d+)\u0000/g, function ( m, i ) {
			return codes[ i ];
		} );
	}

	function markdown( src ) {
		var lines = esc( src || '' ).split( /\r?\n/ );
		var out = [];
		var para = [];
		var list = null;
		var code = null;

		function flushPara() {
			if ( para.length ) {
				out.push( '<p>' + para.map( inline ).join( '<br>' ) + '</p>' );
				para = [];
			}
		}
		function flushList() {
			if ( list ) {
				out.push( '<' + list.tag + '>' + list.items.map( function ( i ) {
					return '<li>' + inline( i ) + '</li>';
				} ).join( '' ) + '</' + list.tag + '>' );
				list = null;
			}
		}

		lines.forEach( function ( line ) {
			var m;
			if ( code !== null ) {
				if ( /^\s*```/.test( line ) ) {
					out.push( '<pre><code>' + code.join( '\n' ) + '</code></pre>' );
					code = null;
				} else {
					code.push( line );
				}
				return;
			}
			if ( /^\s*```/.test( line ) ) {
				flushPara();
				flushList();
				code = [];
				return;
			}
			if ( ! line.trim() ) {
				flushPara();
				flushList();
				return;
			}
			if ( ( m = line.match( /^\s{0,3}(#{1,6})\s+(.*)$/ ) ) ) {
				flushPara();
				flushList();
				var level = Math.min( 6, m[ 1 ].length + 2 );
				out.push( '<h' + level + '>' + inline( m[ 2 ].replace( /\s*#+\s*$/, '' ) ) + '</h' + level + '>' );
				return;
			}
			if ( /^\s{0,3}([-*_])(\s*\1){2,}\s*$/.test( line ) ) {
				flushPara();
				flushList();
				out.push( '<hr>' );
				return;
			}
			if ( ( m = line.match( /^\s*([-*+]|\d+[.)])\s+(.*)$/ ) ) ) {
				flushPara();
				var tag = /\d/.test( m[ 1 ] ) ? 'ol' : 'ul';
				if ( ! list || list.tag !== tag ) {
					flushList();
					list = { tag: tag, items: [] };
				}
				list.items.push( m[ 2 ] );
				return;
			}
			if ( ( m = line.match( /^\s{0,3}&gt;\s?(.*)$/ ) ) ) {
				flushPara();
				flushList();
				out.push( '<blockquote>' + inline( m[ 1 ] ) + '</blockquote>' );
				return;
			}
			if ( list && /^\s{2,}\S/.test( line ) ) {
				list.items[ list.items.length - 1 ] += ' ' + line.trim();
				return;
			}
			flushList();
			para.push( line.replace( /(\s{2,}|\\)$/, '' ) );
		} );
		if ( code !== null ) {
			out.push( '<pre><code>' + code.join( '\n' ) + '</code></pre>' );
		}
		flushPara();
		flushList();
		return out.join( '' );
	}

	// ---------------------------------------------------------------- Helpers

	function el( tag, attrs, children ) {
		var node = document.createElement( tag );
		Object.keys( attrs || {} ).forEach( function ( k ) {
			if ( k === 'html' ) {
				node.innerHTML = attrs[ k ];
			} else if ( k === 'text' ) {
				node.textContent = attrs[ k ];
			} else if ( k.indexOf( 'on' ) === 0 ) {
				node.addEventListener( k.slice( 2 ), attrs[ k ] );
			} else if ( attrs[ k ] !== false && attrs[ k ] !== null && attrs[ k ] !== undefined ) {
				node.setAttribute( k, attrs[ k ] === true ? '' : attrs[ k ] );
			}
		} );
		( children || [] ).forEach( function ( c ) {
			if ( c ) {
				node.appendChild( typeof c === 'string' ? document.createTextNode( c ) : c );
			}
		} );
		return node;
	}

	function api( path, options ) {
		return apiFetch( Object.assign( { path: '/odn/v1/foia-bot' + path }, options || {} ) );
	}

	function downloadUrl( id, format ) {
		return cfg.downloadUrl + '?action=odn_foia_download&id=' + id + '&format=' + format + '&_wpnonce=' + encodeURIComponent( cfg.nonce );
	}

	function errorText( err ) {
		return ( err && err.message ) || 'Something went wrong. Please try again.';
	}

	// ---------------------------------------------------------------- Layout

	var listEl = el( 'ul', { class: 'odn-foia__chats' } );
	var threadEl = el( 'div', { class: 'odn-foia__thread', 'aria-live': 'polite' } );
	var artifactsEl = el( 'div', { class: 'odn-foia__artifacts-list' } );
	var input = el( 'textarea', {
		class: 'odn-foia__input',
		rows: 3,
		placeholder: 'Ask about a records law, a custodian, or say what records you want and from which agency…',
		'aria-label': 'Message FOIA Bot',
	} );
	var sendBtn = el( 'button', { type: 'submit', class: 'button button-primary' }, [ 'Send' ] );
	var form = el( 'form', { class: 'odn-foia__composer' }, [ input, sendBtn ] );

	root.innerHTML = '';
	root.appendChild( el( 'aside', { class: 'odn-foia__sidebar' }, [
		el( 'button', { type: 'button', class: 'button odn-foia__new', onclick: newChat }, [ '+ New conversation' ] ),
		listEl,
	] ) );
	root.appendChild( el( 'section', { class: 'odn-foia__main' }, [ threadEl, form ] ) );
	root.appendChild( el( 'aside', { class: 'odn-foia__artifacts' }, [
		el( 'h2', { text: 'Documents' } ),
		artifactsEl,
	] ) );

	form.addEventListener( 'submit', function ( e ) {
		e.preventDefault();
		send();
	} );
	input.addEventListener( 'keydown', function ( e ) {
		if ( e.key === 'Enter' && ! e.shiftKey && ! e.isComposing ) {
			e.preventDefault();
			send();
		}
	} );

	// ---------------------------------------------------------------- Render

	function renderChats() {
		listEl.innerHTML = '';
		state.chats.forEach( function ( chat ) {
			var current = chat.id === state.chatId;
			listEl.appendChild( el( 'li', { class: current ? 'is-current' : '' }, [
				el( 'button', {
					type: 'button',
					class: 'odn-foia__chat',
					'aria-current': current ? 'true' : null,
					onclick: function () {
						openChat( chat.id );
					},
				}, [ chat.title || 'Untitled' ] ),
				el( 'button', {
					type: 'button',
					class: 'odn-foia__delete',
					title: 'Delete conversation',
					'aria-label': 'Delete conversation: ' + chat.title,
					onclick: function () {
						deleteChat( chat );
					},
				}, [ '×' ] ),
			] ) );
		} );
	}

	function renderMessage( m ) {
		var cls = 'odn-foia__msg odn-foia__msg--' + m.role + ( m.error ? ' is-error' : '' );
		var body = m.role === 'user' ? el( 'div', { class: 'odn-foia__text', text: m.text } ) : el( 'div', { class: 'odn-foia__text', html: markdown( m.text ) } );
		var node = el( 'div', { class: cls }, [ body ] );

		if ( m.artifacts && m.artifacts.length ) {
			var chips = el( 'div', { class: 'odn-foia__chips' } );
			m.artifacts.forEach( function ( id ) {
				var a = state.artifacts.filter( function ( x ) {
					return x.id === id;
				} )[ 0 ];
				if ( a ) {
					chips.appendChild( el( 'button', {
						type: 'button',
						class: 'odn-foia__chip',
						onclick: function () {
							focusArtifact( id );
						},
					}, [ '📄 ' + a.title ] ) );
				}
			} );
			node.appendChild( chips );
		}

		if ( m.sources && m.sources.length ) {
			var list = el( 'ol', { class: 'odn-foia__sources' } );
			m.sources.forEach( function ( s ) {
				var href = safeUrl( s.url );
				var label = s.title || s.url.replace( /^file:/, '' );
				list.appendChild( el( 'li', {}, [
					href ? el( 'a', { href: href, target: '_blank', rel: 'noopener noreferrer' }, [ label ] ) : label,
				] ) );
			} );
			node.appendChild( el( 'details', { class: 'odn-foia__sources-wrap' }, [
				el( 'summary', { text: 'Sources (' + m.sources.length + ')' } ),
				list,
			] ) );
		}
		return node;
	}

	function renderThread() {
		threadEl.innerHTML = '';
		if ( ! state.messages.length ) {
			threadEl.appendChild( el( 'div', { class: 'odn-foia__empty', html:
				'<h2>What records are you after?</h2>' +
				'<p>FOIA Bot can explain public records law, find the right custodian, suggest records worth asking for, and draft request letters you can download.</p>' +
				'<p>Try: <em>“Draft a CPRA request to the Oakland Police Department for body-camera footage of the March 3 protest.”</em></p>',
			} ) );
		}
		state.messages.forEach( function ( m ) {
			threadEl.appendChild( renderMessage( m ) );
		} );
		if ( state.busy ) {
			threadEl.appendChild( el( 'div', { class: 'odn-foia__msg odn-foia__msg--assistant is-thinking' }, [
				el( 'span', { class: 'spinner is-active' } ),
				'Researching… web searches can take up to a minute.',
			] ) );
		}
		threadEl.scrollTop = threadEl.scrollHeight;
	}

	function renderArtifacts() {
		artifactsEl.innerHTML = '';
		if ( ! state.artifacts.length ) {
			artifactsEl.appendChild( el( 'p', { class: 'description', text: 'Letters and other documents FOIA Bot drafts will appear here, ready to download.' } ) );
			return;
		}
		state.artifacts.forEach( function ( a ) {
			var links = el( 'div', { class: 'odn-foia__downloads' } );
			Object.keys( cfg.formats || {} ).forEach( function ( fmt ) {
				links.appendChild( el( 'a', { class: 'button button-small', href: downloadUrl( a.id, fmt ) }, [ cfg.formats[ fmt ] ] ) );
			} );
			links.appendChild( el( 'button', {
				type: 'button',
				class: 'button button-small',
				onclick: function ( e ) {
					var btn = e.currentTarget;
					navigator.clipboard.writeText( a.content ).then( function () {
						btn.textContent = 'Copied';
						setTimeout( function () {
							btn.textContent = 'Copy';
						}, 1500 );
					} );
				},
			}, [ 'Copy' ] ) );

			artifactsEl.appendChild( el( 'div', { class: 'odn-foia__artifact', id: 'odn-foia-artifact-' + a.id }, [
				el( 'h3', { text: a.title } ),
				el( 'p', { class: 'odn-foia__meta', text: a.version > 1 ? 'Version ' + a.version : '' } ),
				links,
				el( 'details', {}, [
					el( 'summary', { text: 'Preview' } ),
					el( 'div', { class: 'odn-foia__preview', html: markdown( a.content ) } ),
				] ),
			] ) );
		} );
	}

	function focusArtifact( id ) {
		var node = document.getElementById( 'odn-foia-artifact-' + id );
		if ( node ) {
			node.querySelector( 'details' ).open = true;
			node.scrollIntoView( { behavior: 'smooth', block: 'nearest' } );
			node.classList.add( 'is-flash' );
			setTimeout( function () {
				node.classList.remove( 'is-flash' );
			}, 1200 );
		}
	}

	function render() {
		renderChats();
		renderArtifacts();
		renderThread();
		input.disabled = state.busy;
		sendBtn.disabled = state.busy;
	}

	// ---------------------------------------------------------------- Actions

	function loadChats() {
		return api( '/chats' ).then( function ( chats ) {
			state.chats = chats;
			renderChats();
		} );
	}

	function openChat( id ) {
		if ( state.busy ) {
			return;
		}
		api( '/chats/' + id ).then( function ( chat ) {
			state.chatId = chat.id;
			state.messages = chat.messages;
			state.artifacts = chat.artifacts;
			render();
			input.focus();
		} ).catch( function ( err ) {
			window.alert( errorText( err ) ); // eslint-disable-line no-alert
		} );
	}

	function newChat() {
		if ( state.busy ) {
			return;
		}
		state.chatId = 0;
		state.messages = [];
		state.artifacts = [];
		render();
		input.focus();
	}

	function deleteChat( chat ) {
		// eslint-disable-next-line no-alert
		if ( state.busy || ! window.confirm( 'Delete “' + chat.title + '” and its documents?' ) ) {
			return;
		}
		api( '/chats/' + chat.id, { method: 'DELETE' } ).then( function () {
			if ( chat.id === state.chatId ) {
				newChat();
			}
			return loadChats();
		} );
	}

	function send() {
		var text = input.value.trim();
		if ( ! text || state.busy ) {
			return;
		}
		state.busy = true;
		state.messages.push( { role: 'user', text: text } );
		input.value = '';
		render();

		api( '/chats/' + state.chatId + '/messages', { method: 'POST', data: { message: text } } )
			.then( function ( res ) {
				state.chatId = res.id;
				state.messages.push( res.message );
				state.artifacts = res.artifacts;
				var others = state.chats.filter( function ( c ) {
					return c.id !== res.id;
				} );
				state.chats = [ { id: res.id, title: res.title, updated: res.updated } ].concat( others );
			} )
			.catch( function ( err ) {
				state.messages.push( { role: 'assistant', text: errorText( err ), error: true } );
				// Give the text back so it isn't lost.
				if ( ! input.value ) {
					input.value = text;
				}
			} )
			.then( function () {
				state.busy = false;
				render();
				input.focus();
			} );
	}

	render();
	loadChats();
}() );
