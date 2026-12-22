/**
 * BLOCK: mrp-block
 *
 * Registering a basic block with Gutenberg.
 */

//

import Cookies from 'js-cookies';

import Icon from '../../components/icon.js';
import logo from '../../components/logo.png';

const { Button } = wp.components;
const { RawHTML } = wp.element;
const { __ } = wp.i18n; // Import __() from wp.i18n
const { registerBlockType } = wp.blocks; // Import registerBlockType() from wp.blocks

// Inline, because newer editors draw blocks in a separate frame, with the theme's styles.
const CARD = {
	// WordPress draws its buttons and focus rings in these: the logo's black
	'--wp-admin-theme-color': '#231f20',
	'--wp-admin-theme-color-darker-10': '#000',
	'--wp-admin-theme-color-darker-20': '#000',
	boxSizing: 'border-box',
	padding: '20px 24px 24px',
	border: '1px solid #ddd',
	borderTop: '4px solid #44aabb',
	borderRadius: 4,
	boxShadow: '0 1px 3px rgba(0, 0, 0, .08)',
	background: '#fff',
	color: '#1e1e1e',
	fontFamily: '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", sans-serif',
	fontSize: 13,
	lineHeight: 1.5,
};
const FIELD = {
	display: 'block',
	boxSizing: 'border-box',
	width: '100%',
	margin: '6px 0 0',
	padding: '10px 12px',
	border: '1px solid #949494',
	borderRadius: 4,
	background: '#f9f9f9',
	color: '#1e1e1e',
	font: '13px/1.6 Menlo, Consolas, Monaco, monospace',
	resize: 'vertical',
};

/**
 * Register: aa Gutenberg Block.
 *
 * Registers a new block provided a unique name and an object defining its
 * behavior. Once registered, the block is made editor as an option to any
 * editor interface where blocks are implemented.
 *
 * @link https://wordpress.org/gutenberg/handbook/block-api/
 * @param  {string}   name     Block name.
 * @param  {Object}   settings Block settings.
 * @return {?WPBlock}          The block, if it has been successfully
 *                             registered; otherwise `undefined`.
 */

registerBlockType( 'cgb/mrp-shortcode-block', {
	// Block name. Block names must be string that contains a namespace prefix. Example: my-plugin/my-custom-block.
	title: __( 'myRealPage - Shortcode' ), // Block title.
	icon: Icon, // Block icon from Dashicons → https://developer.wordpress.org/resource/dashicons/.
	category: 'mrp-blocks', // Block category — Group blocks together based on common traits E.g. common, formatting, layout widgets, embed.
	keywords: [ __( 'mrp-block — myRealPage Shortcode' ), __( 'mrp' ), __( 'myRealPage' ) ],
	attributes: {
		content: {
			type: 'string',
		},
	},

	/**
	 * The edit function describes the structure of your block in the context of the editor.
	 * This represents what the editor will render when the block is used.
	 *
	 * The "edit" property must be a valid function.
	 *
	 * @link https://wordpress.org/gutenberg/handbook/block-api/block-edit-save/
	 *
	 * @param {Object} props Props.
	 * @returns {Mixed} JSX Component.
	 */
	edit: props => {
		let baseURL = 'https://private-office.myrealpage.com';
		let shortcode = '';
		let incomingShortcode = null;
		let pinger = null;
		let shortcodeListener = null;
		let popup = null;

		if ( props.attributes.content ) {
			shortcode = props.attributes.content;
		}

		// For development
		if ( window.location.href.startsWith( 'http://192.' ) || window.location.href.startsWith( 'http://localhost' ) ) {
			baseURL = 'http://localhost:8080';
		}

		function updateContent( data ) {
			if ( data != props.attributes.content ) {
				props.setAttributes( { content: data } );
			}
		}

		function mrpSCOptimalHeight() {
			let h = 500;
			if ( window.screen.availHeight > 600 ) {
				h = 700;
			}
			if ( window.screen.availHeight > 800 ) {
				h = 800;
			}
			return h;
		}

		function startPing() {
			console.log( 'starting pinger...' );
			pinger = setInterval( function() {
				console.log( 'sending ping' );
				if ( popup.closed ) {
					stopPing();
					return;
				}

				popup.postMessage( '[mwp-ping]', '*' );
			}, 1000 );
		}

		function stopPing() {
			console.log( 'stop pinger.' );
			clearTimeout( pinger );
			pinger = null;
		}

		function storeAuthToken( token ) {
			console.log( 'storing auth token', token );
			Cookies.setItem( 'mwp-auth', token );
		}

		function retrieveAuthToken() {
			console.log( 'retrieving auth token' );
			return Cookies.getItem( 'mwp-auth' );
		}

		function startListingForShortcodes() {
			shortcodeListener = setInterval( () => {
				console.log( 'listing for shortcodes...' );

				if ( incomingShortcode ) {
					updateContent( incomingShortcode );
					incomingShortcode = null;
				} else if ( popup.closed ) {
					stopListingForShortcodes();
				}
			}, 1000 );
		}

		function stopListingForShortcodes() {
			clearInterval( shortcodeListener );
			shortcodeListener = null;
		}

		function mrpOpenSC() {
			let token = retrieveAuthToken();

			let privateOfficeUrl = baseURL;

			if ( token && token.length > 0 ) {
				token = token.split( '|' );
				privateOfficeUrl += '/wps/rest/-' + token[ 0 ] + '-/' + token[ 1 ] + '/admin/l/ext/sc/listings';
			} else {
				privateOfficeUrl += '/wps/rest/auth/sc';
			}

			popup = window.open( privateOfficeUrl, 'mrp_shorcodes_wizard', 'scrollbars=1,width=1024,height=' + mrpSCOptimalHeight() );
			if ( ! popup ) {
				alert( 'It appears, you have blocked popups. Please allow popups for this page in order to open the Shortcode Wizard.' );
			} else {
				popup.focus();
				startPing( popup );
				startListingForShortcodes();
			}

			return false;
		}

		window.addEventListener( 'message', receiveMessage, false );

		function receiveMessage( event ) {
			// any website can post to a window it opened: only the wizard is listened to
			if ( event.origin !== baseURL || ! event.data ) {
				return;
			}

			if ( typeof event.data === 'string' || event.data instanceof String ) {
				if ( event.data && event.data.startsWith( '[mwp-auth' ) ) {
					let token = event.data;
					console.log( 'token', token );
					token = token.substr( token.indexOf( ' ' ) + 1 );
					console.log( 'token', token );
					token = token.substr( 0, token.lastIndexOf( ' ' ) );
					console.log( 'token', token );
					storeAuthToken( token );
				} else if ( event.data && event.data.startsWith( '[mrp ' ) ) {
					incomingShortcode = event.data;
					console.log( 'incomingShortcode', incomingShortcode );
				}
			}
		}

		return (
			<div className={ props.className }>
				<div style={ CARD }>
					<div style={ { display: 'flex', flexWrap: 'wrap', gap: 12 } }>
						<img src={ logo } alt="myRealPage" style={ { display: 'block', width: 146, height: 40, margin: 0 } } />
						<span style={ { padding: '0 0 12px 12px', borderLeft: '1px solid #ddd', fontSize: 16, fontWeight: 600, lineHeight: '28px' } }>
							{ __( 'IDX Listings' ) }
						</span>
					</div>
					<p style={ { margin: '16px 0', fontSize: 13 } }>
						{ __( 'Choose what to show on this page, or paste a shortcode below.' ) }
					</p>
					<Button isPrimary variant="primary" onClick={ mrpOpenSC }>
						{ __( 'Retrieve Shortcode' ) }
					</Button>
					<label style={ { display: 'block', marginTop: 18, fontSize: 13, fontWeight: 600 } }>
						{ __( 'Shortcode' ) }
						<textarea rows="3" style={ FIELD } onChange={ ( event ) => updateContent( event.target.value ) } value={ shortcode } />
					</label>
				</div>
			</div>
		);
	},

	/**
	 * The save function defines the way in which the different attributes should be combined
	 * into the final markup, which is then serialized by Gutenberg into post_content.
	 *
	 * The "save" property must be specified and must be a valid function.
	 *
	 * @link https://wordpress.org/gutenberg/handbook/block-api/block-edit-save/
	 *
	 * @param {Object} props Props.
	 * @returns {Mixed} JSX Frontend HTML.
	 */
	// save: () => {
	// 	return null;
	// },
	save: props => {
		return (
			<RawHTML>{ props.attributes.content }</RawHTML>
		);
	},
	// save: props => {
	// 	return (
	// 		<div><RawHTML>{ props.attributes.content }</RawHTML>123</div>
	// 	);
	// },
} );
