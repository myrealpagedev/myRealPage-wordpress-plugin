(function() {
        // Load plugin specific language pack
	tinymce.PluginManager.requireLangPack('mrplisting');

	function receiveMessage( event ) {
		// any website can post to a window it opened: only the wizard is listened to
		if ( event.origin !== mrp_sc_wizard() || ! event.data ) {
			return;
		}

		if ( typeof event.data === 'string' || event.data instanceof String ) {
			if ( event.data && event.data.startsWith( '[mrp' ) ) {
				tinymce.activeEditor.execCommand('mceInsertContent', false, event.data);
			}
		}
	}

	window.addEventListener( 'message', receiveMessage, false );

        tinymce.create('tinymce.plugins.MRPListing', {
                /**
                 * Initializes the plugin, this will be executed after the plugin has been created.
                 * This call is done before the editor instance has finished it's initialization so use the onInit event
                 * of the editor instance to intercept that event.
                 *
                 * @param {tinymce.Editor} ed Editor instance that the plugin is initialized in.
                 * @param {string} url Absolute URL to where the plugin is located.
                 */
                init : function(ed, url) {
                        ed.addButton('mrpShortCode', {
                                title : 'myRealPage shortcodes',
                                image : url + '/mrp_icon.png',
                                onclick : function() {
                                        return mrp_openSC(this);
                                }
                        });
                },

                 /**
                 * Creates control instances based in the incomming name. This method is normally not
                 * needed since the addButton method of the tinymce.Editor class is a more easy way of adding buttons
                 * but you sometimes need to create more complex controls like listboxes, split buttons etc then this
                 * method can be used to create those.
                 *
                 * @param {String} n Name of the control to create.
                 * @param {tinymce.ControlManager} cm Control manager to use inorder to create new control.
                 * @return {tinymce.ui.Control} New control instance or null if no control was created.
                 */
                createControl : function(n, cm) {
                        return null;
                },

                /**
                 * Returns information about the plugin as a name/value array.
                 * The current keys are longname, author, authorurl, infourl and version.
                 *
                 * @return {Object} Name/value array containing information about the plugin.
                 */
                getInfo : function() {
                        return {
                                longname : "MRP Listing",
                                author : 'MyRealPage',
                                authorurl : 'http://www.myrealpage.com/',
                                infourl : 'http://www.myrealpage.com/',
                                version : "1.0"
                        };
                }
        });

        // Register plugin
        tinymce.PluginManager.add('mrplisting', tinymce.plugins.MRPListing);
})();
