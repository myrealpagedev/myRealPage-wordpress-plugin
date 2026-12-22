/**
 * The shortcode buttons open the myRealPage wizard in a popup, and it posts its answer back to the
 * editor. Any website can post to a window it opened, so only the wizard's own address counts.
 *
 * Runs the files that ship: the built block and the classic editor's scripts.
 * Run: node --test tests/ShortcodeMessagesTest.js
 */
const test = require( 'node:test' );
const assert = require( 'node:assert' );
const { execSync } = require( 'node:child_process' );
const fs = require( 'node:fs' );
const os = require( 'node:os' );
const path = require( 'node:path' );
const vm = require( 'node:vm' );

const ROOT = path.join( __dirname, '..' );
const read = file => fs.readFileSync( path.join( ROOT, file ), 'utf8' );

const WIZARD = 'https://private-office.myrealpage.com';
const LOCAL_WIZARD = 'http://localhost:8080';
const SITE = 'https://site.example';
const LOCAL_SITE = 'http://localhost:8006';
const SHORTCODE = '[mrp account_id=1206 context=recip]';
const SIGN_IN = '[mwp-auth abc|1206 ]';

const OTHERS = {
	'another website': 'https://evil.example',
	'the wizard without https': 'http://private-office.myrealpage.com',
	'a name that starts like the wizard': 'https://private-office.myrealpage.com.evil.example',
	'another myRealPage address': 'https://listings.myrealpage.com',
	'a page without an address': 'null',
	'the site itself': SITE,
};

/** A browser window just real enough for the scripts, with timers that run on tick(). */
function browser( site ) {
	const listeners = [], timers = new Map(), cookies = {};
	const win = {
		console: { log() {} },
		location: { href: site + '/wp-admin/post-new.php' },
		screen: { availHeight: 900 },
		addEventListener: ( type, listener ) => type === 'message' && listeners.push( listener ),
		open: url => ( win.opened = { url, closed: false, focus() {}, received: [], postMessage( data ) { this.received.push( data ); } } ),
		setInterval: run => timers.set( timers.size + 1, run ).size,
		clearInterval: id => timers.delete( id ),
		clearTimeout: id => timers.delete( id ),
		alert() {},
		document: {
			get cookie() {
				return Object.entries( cookies ).map( pair => pair.join( '=' ) ).join( '; ' );
			},
			set cookie( line ) {
				const [ , name, value ] = line.match( /^([^=]+)=([^;]*)/ );
				cookies[ name ] = value;
			},
		},
	};
	win.window = win.self = win.top = win;
	vm.createContext( win );
	return {
		win,
		post: ( data, origin ) => listeners.forEach( listener => listener( { data, origin } ) ),
		tick: () => [ ...timers.values() ].forEach( run => run() ),
	};
}

/** The block in an open editor, with its button pressed. */
function block( site ) {
	const page = browser( site );
	const attributes = {};
	page.win.wp = {
		element: { createElement: ( type, props, ...children ) => ( { type, props, children } ), RawHTML: 'RawHTML' },
		i18n: { __: text => text },
		components: { Button: 'Button' },
		blocks: { registerBlockType: ( name, settings ) => ( page.settings = settings ) },
	};
	vm.runInContext( read( 'mrp-blocks/dist/blocks.build.js' ), page.win );
	const drawn = page.settings.edit( { attributes, setAttributes: changed => Object.assign( attributes, changed ) } );
	const parts = part => part && part.children ? [ part, ...part.children.flatMap( parts ) ] : [];
	parts( drawn ).find( part => part.type === 'Button' ).props.onClick();
	return { ...page, content: () => attributes.content };
}

/** The classic editor, with its button pressed. */
function classic( site ) {
	const page = browser( site );
	const inserted = [];
	page.win.tinymce = {
		PluginManager: { requireLangPack() {}, add() {} },
		create: ( name, plugin ) => ( page.plugin = plugin ),
		plugins: {},
		activeEditor: { execCommand: ( command, ui, html ) => inserted.push( html ) },
	};
	vm.runInContext( read( 'mrp_sc_editor.js' ), page.win );
	vm.runInContext( read( 'tinymce/editor.js' ), page.win );
	page.plugin.init( { addButton: ( name, button ) => button.onclick() }, '' );
	return { ...page, content: () => inserted[ 0 ] };
}

for ( const [ editor, open ] of Object.entries( { 'block editor': block, 'classic editor': classic } ) ) {
	test( `${ editor }: the button opens the wizard`, () => {
		assert.ok( open( SITE ).win.opened.url.startsWith( WIZARD + '/' ) );
		assert.ok( open( LOCAL_SITE ).win.opened.url.startsWith( LOCAL_WIZARD + '/' ) );
	} );

	test( `${ editor }: the wizard is told that it can send, in the words it knows`, () => {
		const page = open( SITE );
		page.tick();
		assert.deepStrictEqual( page.win.opened.received, [ '[mwp-ping]' ] );
	} );

	test( `${ editor }: a shortcode from the wizard is used`, () => {
		const page = open( SITE );
		page.post( SHORTCODE, WIZARD );
		page.tick();
		assert.strictEqual( page.content(), SHORTCODE );
	} );

	for ( const [ who, origin ] of Object.entries( OTHERS ) ) {
		test( `${ editor }: a shortcode from ${ who } is ignored`, () => {
			const page = open( SITE );
			page.post( SHORTCODE, origin );
			page.tick();
			assert.strictEqual( page.content(), undefined );
		} );
	}

	test( `${ editor }: a site on localhost listens to the local wizard only`, () => {
		const page = open( LOCAL_SITE );
		page.post( '[mrp from=live]', WIZARD );
		page.tick();
		assert.strictEqual( page.content(), undefined );
		page.post( SHORTCODE, LOCAL_WIZARD );
		page.tick();
		assert.strictEqual( page.content(), SHORTCODE );
	} );
}

test( 'block editor: the wizard is remembered, another website is not', () => {
	const page = block( SITE );
	page.post( SIGN_IN, OTHERS[ 'another website' ] );
	assert.strictEqual( page.win.document.cookie, '' );
	page.post( SIGN_IN, WIZARD );
	assert.match( page.win.document.cookie, /^mwp-auth=abc(\||%7C)1206$/ );
} );

test( 'the built block that ships matches its source', t => {
	if ( ! fs.existsSync( path.join( ROOT, 'mrp-blocks/node_modules/esbuild' ) ) ) {
		return t.skip( 'needs "make setup"' );
	}
	const folder = fs.mkdtempSync( path.join( os.tmpdir(), 'mrp-block-' ) );
	try {
		const file = path.join( folder, 'built.js' );
		execSync( `npm run -s build -- --log-level=error --outfile="${ file }"`, { cwd: path.join( ROOT, 'mrp-blocks' ) } );
		assert.ok( fs.readFileSync( file, 'utf8' ) === read( 'mrp-blocks/dist/blocks.build.js' ), 'run "make build" and commit the result' );
	} finally {
		fs.rmSync( folder, { recursive: true } );
	}
} );
