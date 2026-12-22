<?php
// views/settings.php: whatever is stored or downloaded comes out as text, and every form has a nonce. Run: make test
if( PHP_SAPI !== "cli" ) {
    exit;
}
define( 'ABSPATH', '/' );
define( 'MRPIDX_PLUGIN_VERSION', '1.2.3' );

function esc_html( $text ) {
    return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}
function esc_attr( $text ) {
    return esc_html( $text );
}
function esc_url( $url ) {
    return esc_html( $url );
}
function add_query_arg( $name, $value, $url ) {
    return "$url&$name=$value";
}
function wp_nonce_url( $url, $action ) {
    return "$url&_wpnonce=for_$action";
}
function wp_nonce_field( $action ) {
    echo "<input type=\"hidden\" name=\"_wpnonce\" value=\"for_$action\">";
}

class SettingsPage {
    public function getOption( $name ) {
        return '"><script>key</script>';
    }
    public function render( $notice, $config, $cache, $debug ) {
        $settingsUrl = 'http://site.example/wp-admin/options-general.php?page=x';
        ob_start();
        include __DIR__ . '/../views/settings.php';
        return ob_get_clean();
    }
}

$failed = 0;
function check( $name, $passed ) {
    global $failed;
    echo ( $passed ? "ok   " : "FAIL " ) . "$name\n";
    $failed += $passed ? 0 : 1;
}

$page = new SettingsPage();
$bad = '<script>bad</script>';
$html = $page->render( array( 'error', $bad ),
    array( 'version' => $bad, 'managed_urls' => array( "/a$bad" => true, '/b' => false ), 'replaceable_titles' => $bad, "new$bad" => array( $bad ) ),
    array( 'created' => 'Yes', 'object_count' => $bad, 'last_updated' => $bad ), '1' );
check( 'no stored markup gets through', strpos( $html, '<script' ) === false );
check( 'the key is in the field', strpos( $html, 'value="&quot;&gt;&lt;script&gt;key&lt;/script&gt;"' ) !== false );
check( 'an unknown configuration entry is shown', strpos( $html, 'new&lt;script&gt;' ) !== false );
check( 'a cached address is marked', substr_count( $html, '</code> cached' ) === 1 );

preg_match_all( '~<form.*?</form>~s', $html, $forms );
$withOwnNonce = 0;
foreach( $forms[0] as $form ) {
    $withOwnNonce += preg_match( '~value="for_mrp_(\w+)">.*name="mrp_action" value="\1"~s', $form );
}
check( 'five forms, each with the nonce of its action', count( $forms[0] ) === 5 && $withOwnNonce === 5 );
check( 'the download link has a nonce', strpos( $html, 'mrp_action=download_logs&amp;_wpnonce=for_mrp_download_logs' ) !== false );

$html = $page->render( null, array(), array( 'created' => 'No', 'object_count' => 0, 'last_updated' => '-' ), false );
check( 'no notice without an action', strpos( $html, 'class="notice' ) === false );
check( 'nothing downloaded yet', strpos( $html, 'Built-in, not updated yet' ) !== false && strpos( $html, 'Never' ) !== false );
check( 'missing cache table', strpos( $html, 'the database table is missing' ) !== false );
check( 'debug button only while debug is on', strpos( $html, 'debug_off' ) === false );

echo $failed === 0 ? "all passed\n" : "$failed failed\n";
exit( $failed === 0 ? 0 : 1 );
