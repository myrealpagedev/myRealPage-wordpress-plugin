<?php
// AdminMessages: who sees them, and that the server's words come out as text. Run: make test
if( PHP_SAPI !== "cli" ) {
    exit;
}
require __DIR__ . '/../lib/AdminMessages.php';

use MRPIDX\AdminMessages;

function esc_html( $text ) {
    return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}
function esc_url( $url ) {
    return esc_html( $url );
}
function admin_url( $path ) {
    return "http://site.example/wp-admin/$path";
}
function current_user_can( $capability ) {
    return $capability === 'manage_options' && $GLOBALS['isAdmin'];
}
function get_option( $name ) {
    return $name === 'permalink_structure' ? $GLOBALS['permalinks'] : false;
}

$failed = 0;
function check( $name, $passed ) {
    global $failed;
    echo ( $passed ? "ok   " : "FAIL " ) . "$name\n";
    $failed += $passed ? 0 : 1;
}

// permalinks
$isAdmin = true;
$permalinks = '';
$notice = AdminMessages::permalinks( 'plugins' );
check( 'plain permalinks: notice with a link to the setting', strpos( $notice, 'http://site.example/wp-admin/options-permalink.php' ) !== false );
check( 'plain permalinks: on the settings page of the plugin', AdminMessages::permalinks( 'settings_page_any-folder/mrpWPIdx' ) !== '' );
check( 'plain permalinks: not on screens that have nothing to do with listings', AdminMessages::permalinks( 'users' ) === '' );
check( 'plain permalinks: not on another plugin\'s settings page', AdminMessages::permalinks( 'settings_page_other' ) === '' );
$isAdmin = false;
check( 'plain permalinks: not for someone who cannot change them', AdminMessages::permalinks( 'plugins' ) === '' );
$isAdmin = true;
$permalinks = '/%postname%/';
check( 'other permalinks: no notice', AdminMessages::permalinks( 'plugins' ) === '' );

// refused listings; this is what the server sends for an account without the WordPress feature
$refusal = "<html>\n<head><title>myRealPage WordPress feature not enabled</title></head>\n<body>\n<p>myRealPage WordPress integration feature not enabled</p>\n</body>\n</html>";
$message = AdminMessages::refused( 500, $refusal, '10366' );
check( 'refused: the reason, once', substr_count( $message, 'not enabled' ) === 1 && strpos( $message, 'myRealPage WordPress integration feature not enabled' ) !== false );
check( 'refused: account and status, for support', strpos( $message, '10366' ) !== false && strpos( $message, '500' ) !== false );
$isAdmin = false;
check( 'refused: visitors get nothing', AdminMessages::refused( 500, $refusal, '10366' ) === '' );
$isAdmin = true;

foreach( array( 200, 404, 410 ) as $status ) {
    check( "status $status: the server's page is shown, so no message", AdminMessages::refused( $status, '<p>page</p>', '1206' ) === '' );
}

$message = AdminMessages::refused( 500, '<body>&lt;script&gt;alert(1)&lt;/script&gt; "<b onclick=x>a</b>"<script>bad()</script></body>', '1"><script>x</script>' );
check( 'refused: nothing from outside becomes HTML', stripos( $message, '<script' ) === false && strpos( $message, 'onclick' ) === false && strpos( $message, 'bad()' ) === false );
$message = AdminMessages::refused( 500, "<body>caf\xe9 closed</body>", '1206' );
check( 'refused: an ISO-8859-1 answer still gives a reason', strpos( $message, 'closed' ) !== false && preg_match( '//u', $message ) === 1 );
check( 'refused: a long answer is cut', strlen( AdminMessages::refused( 500, str_repeat( 'stack trace ', 5000 ), '1206' ) ) < 1200 );

$message = AdminMessages::refused( 0, '', '1206' );
check( 'no connection: says so, without a status or an empty quote', strpos( $message, 'could not reach' ) !== false && strpos( $message, '""' ) === false && strpos( $message, 'error 0' ) === false );
$message = AdminMessages::refused( 503, '', '1206' );
check( 'an empty answer: status without an empty quote', strpos( $message, '503' ) !== false && strpos( $message, '""' ) === false );

echo $failed ? "$failed failed\n" : "all passed\n";
exit( $failed ? 1 : 0 );
