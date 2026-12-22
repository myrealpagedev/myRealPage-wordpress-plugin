function mrp_sc_optimalHeight()
{
   var h = 500;
   if( screen.availHeight > 600 ) {
      h = 700;
   }
   if( screen.availHeight > 800 ) {
      h = 800;
   }
   return h;
}

// The wizard offers "Send to WordPress" once it gets this.
function startPing( win ) {
	window.setInterval( function() {
		win.postMessage( '[mwp-ping]', '*' );
	}, 1000 );
}

// Where the shortcode wizard is. tinymce/editor.js takes messages from this address only.
function mrp_sc_wizard()
{
	if ( window.location.href.startsWith( 'http://192.' ) || window.location.href.startsWith( 'http://localhost' ) ) {
		return 'http://localhost:8080';
	}
	return 'https://private-office.myrealpage.com';
}

function mrp_openSC()
{

	var privateOfficeUrl = mrp_sc_wizard() + '/wps/rest/auth/sc';

   var win = window.open( privateOfficeUrl, "mrp_shorcodes_wizard", "scrollbars=1,width=1024,height=" + mrp_sc_optimalHeight() );
   if( !win ) {
      alert( "It appears, you have blocked popups. Please allow popups for this page in order to open the Shortcode Wizard." );
   }
   else {
		win.focus();
		startPing( win );
   }
   return false;
}

