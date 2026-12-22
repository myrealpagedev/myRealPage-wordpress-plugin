<?php
// RequestSource::headers() for combinations of what the browser sent, and that both routes to MRP
// send its lines. Run: make test
if( PHP_SAPI !== "cli" ) {
    exit;
}
error_reporting( E_ALL & ~E_DEPRECATED ); // Context.php's get_class() on PHP 8.3+
foreach( array( 'ClientIp', 'Context', 'CookieFilter', 'DBCache', 'Diagnostics', 'HttpClient', 'InlineClient', 'Logger', 'Proxy', 'RequestSource', 'Response' ) as $file ) {
    require __DIR__ . "/../lib/$file.php";
}

use MRPIDX\RequestSource;

function get_template() {
    return 'theme';
}

class SilentLogger extends MRPIDX\Logger {
    public function __construct() {}
    public function debug( $message ) {}
    public function error( $message ) {}
}

// site, mode, dest, origin: what the browser sent; host: HTTP_HOST, site.example unless given
$own = 'https://site.example';
$evil = 'https://evil.example';
$cases = array(
    // Sec-Fetch-Site present: as sent
    'own page' => array( array( 'site' => 'same-origin', 'origin' => $own ), array( 'Sec-Fetch-Site: same-origin', "Origin: $own" ) ),
    'another site' => array( array( 'site' => 'cross-site', 'origin' => $evil ), array( 'Sec-Fetch-Site: cross-site', "Origin: $evil" ) ),
    'Sec-Fetch-Site is not second-guessed' => array( array( 'site' => 'cross-site', 'origin' => $own ), array( 'Sec-Fetch-Site: cross-site', "Origin: $own" ) ),
    'typed address' => array( array( 'site' => 'none', 'mode' => 'navigate', 'dest' => 'document' ), array( 'Sec-Fetch-Site: none', 'Sec-Fetch-Mode: navigate', 'Sec-Fetch-Dest: document' ) ),
    'all four, trimmed' => array( array( 'site' => ' same-site ', 'mode' => ' navigate ', 'dest' => ' iframe ', 'origin' => " $evil " ), array( 'Sec-Fetch-Site: same-site', 'Sec-Fetch-Mode: navigate', 'Sec-Fetch-Dest: iframe', "Origin: $evil" ) ),
    'blank Origin' => array( array( 'site' => 'same-origin', 'origin' => ' ' ), array( 'Sec-Fetch-Site: same-origin' ) ),

    // no Sec-Fetch-Site: Origin against the host the visitor asked for
    'judged: same host' => array( array( 'origin' => $own ), array( 'Sec-Fetch-Site: same-origin', "Origin: $own" ) ),
    'judged: same host, http' => array( array( 'origin' => 'http://site.example' ), array( 'Sec-Fetch-Site: same-origin', 'Origin: http://site.example' ) ),
    'judged: case of Origin' => array( array( 'origin' => 'https://Site.Example' ), array( 'Sec-Fetch-Site: same-origin', 'Origin: https://Site.Example' ) ),
    'judged: case of the host' => array( array( 'origin' => $own, 'host' => 'SITE.example' ), array( 'Sec-Fetch-Site: same-origin', "Origin: $own" ) ),
    'judged: default port in Origin' => array( array( 'origin' => "$own:443" ), array( 'Sec-Fetch-Site: same-origin', "Origin: $own:443" ) ),
    'judged: default port in the host' => array( array( 'origin' => 'http://site.example', 'host' => 'site.example:80' ), array( 'Sec-Fetch-Site: same-origin', 'Origin: http://site.example' ) ),
    'judged: the other scheme\'s port' => array( array( 'origin' => 'http://site.example:443' ), array( 'Sec-Fetch-Site: cross-site', 'Origin: http://site.example:443' ) ),
    'judged: same port' => array( array( 'origin' => 'http://site.example:8080', 'host' => 'site.example:8080' ), array( 'Sec-Fetch-Site: same-origin', 'Origin: http://site.example:8080' ) ),
    'judged: another port' => array( array( 'origin' => 'http://site.example:8080' ), array( 'Sec-Fetch-Site: cross-site', 'Origin: http://site.example:8080' ) ),
    'judged: IPv6 host' => array( array( 'origin' => 'http://[::1]:8080', 'host' => '[::1]:8080' ), array( 'Sec-Fetch-Site: same-origin', 'Origin: http://[::1]:8080' ) ),
    'judged: www' => array( array( 'origin' => 'https://www.site.example' ), array( 'Sec-Fetch-Site: cross-site', 'Origin: https://www.site.example' ) ),
    'judged: another site' => array( array( 'origin' => $evil ), array( 'Sec-Fetch-Site: cross-site', "Origin: $evil" ) ),
    'judged: our name in front' => array( array( 'origin' => "$own.evil.example" ), array( 'Sec-Fetch-Site: cross-site', "Origin: $own.evil.example" ) ),
    'judged: our name as user' => array( array( 'origin' => "$own@evil.example" ), array( 'Sec-Fetch-Site: cross-site', "Origin: $own@evil.example" ) ),
    'judged: null' => array( array( 'origin' => 'null' ), array( 'Sec-Fetch-Site: cross-site', 'Origin: null' ) ),
    'judged: garbage' => array( array( 'origin' => 'garbage' ), array( 'Sec-Fetch-Site: cross-site', 'Origin: garbage' ) ),
    'judged: ftp' => array( array( 'origin' => 'ftp://site.example' ), array( 'Sec-Fetch-Site: cross-site', 'Origin: ftp://site.example' ) ),
    'judged: no host on either side' => array( array( 'origin' => 'https://', 'host' => null ), array( 'Sec-Fetch-Site: cross-site', 'Origin: https://' ) ),
    'judged: only a port, no HTTP_HOST' => array( array( 'origin' => 'https://:443', 'host' => null ), array( 'Sec-Fetch-Site: cross-site', 'Origin: https://:443' ) ),
    'judged: no HTTP_HOST' => array( array( 'origin' => $own, 'host' => null ), array( 'Sec-Fetch-Site: cross-site', "Origin: $own" ) ),
    'judged: blank Sec-Fetch-Site' => array( array( 'site' => ' ', 'origin' => $own ), array( 'Sec-Fetch-Site: same-origin', "Origin: $own" ) ),

    // nothing is made up
    'neither header' => array( array(), array() ),
    'only mode and dest' => array( array( 'mode' => 'navigate', 'dest' => 'document' ), array( 'Sec-Fetch-Mode: navigate', 'Sec-Fetch-Dest: document' ) ),
);

function browserLines( $headers ) {
    return array_values( preg_grep( '/^(Sec-Fetch-|Origin:)/i', $headers ) );
}

function property( $object, $name ) {
    $property = new ReflectionProperty( $object, $name );
    if( PHP_VERSION_ID < 80100 ) {
        $property->setAccessible( true );
    }
    return $property->getValue( $object );
}

$names = array( 'site' => 'HTTP_SEC_FETCH_SITE', 'mode' => 'HTTP_SEC_FETCH_MODE', 'dest' => 'HTTP_SEC_FETCH_DEST', 'origin' => 'HTTP_ORIGIN', 'host' => 'HTTP_HOST' );
$logger = new SilentLogger();
$failed = 0;
foreach( $cases as $name => list( $sent, $expected ) ) {
    $_SERVER = array( 'REMOTE_ADDR' => '203.0.113.50', 'SERVER_PORT' => 80, 'REQUEST_URI' => '/', 'QUERY_STRING' => '', 'HTTP_USER_AGENT' => 'test' );
    foreach( $sent + array( 'host' => 'site.example' ) as $key => $value ) {
        if( $value !== null ) {
            $_SERVER[$names[$key]] = $value;
        }
    }
    $routes = array( 'RequestSource' => RequestSource::headers() );
    if( isset( $_SERVER['HTTP_HOST'] ) ) {
        $context = new MRPIDX\Context();
        $proxy = new MRPIDX\Proxy( $context, $logger, new stdClass() );
        $routes['Proxy'] = browserLines( property( $proxy, 'defaultHeaders' ) );
        $inline = new MRPIDX\InlineClient( $logger, $context );
        $routes['InlineClient'] = browserLines( property( $inline, 'client' )->getHeaders() );
    }
    foreach( $routes as $route => $actual ) {
        if( $actual === $expected ) {
            echo "ok   $route: $name\n";
        }
        else {
            echo "FAIL $route: $name: expected " . json_encode( $expected ) . ", got " . json_encode( $actual ) . "\n";
            $failed++;
        }
    }
}
echo $failed === 0 ? "all passed\n" : "$failed failed\n";
exit( $failed === 0 ? 0 : 1 );
