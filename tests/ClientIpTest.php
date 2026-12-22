<?php
// ClientIp::get() for combinations of REMOTE_ADDR and forwarding headers. Run: make test
if( PHP_SAPI !== "cli" ) {
    exit;
}
require __DIR__ . '/../lib/ClientIp.php';

use MRPIDX\ClientIp;

$visitor = '203.0.113.50';
$spoof = '198.51.100.7';

$cases = array(
    // the reported setup: nginx sets both headers, Varnish appends nginx's address
    'nginx then varnish (report)' => array( array( 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => "$visitor, 127.0.0.1", 'HTTP_X_REAL_IP' => $visitor ), $visitor ),
    'three trusted proxies after the match' => array( array( 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => "$visitor, 10.0.0.2, 127.0.0.1", 'HTTP_X_REAL_IP' => $visitor ), $visitor ),
    'match with a port, trusted after' => array( array( 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => "$visitor:5555, 127.0.0.1", 'HTTP_X_REAL_IP' => $visitor ), $visitor ),
    // only-X-Real-IP proxy + Varnish, visitor forged XFF containing its own address: still the visitor, not the spoof
    'forged prefix before own address' => array( array( 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => "$spoof, $visitor, 127.0.0.1", 'HTTP_X_REAL_IP' => $visitor ), $visitor ),

    // must stay rejected
    'forged XFF, proxy sets only X-Real-IP' => array( array( 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => $spoof, 'HTTP_X_REAL_IP' => $visitor ), '127.0.0.1' ),
    'forged XFF with a trusted tail' => array( array( 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => "$spoof, 10.0.0.5", 'HTTP_X_REAL_IP' => $visitor ), '127.0.0.1' ),
    'match left of an untrusted entry' => array( array( 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => "$visitor, $spoof", 'HTTP_X_REAL_IP' => $visitor ), '127.0.0.1' ),
    'match left of a garbage entry' => array( array( 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => "$visitor, junk", 'HTTP_X_REAL_IP' => $visitor ), '127.0.0.1' ),
    'garbage X-Real-IP' => array( array( 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => "$visitor, 127.0.0.1", 'HTTP_X_REAL_IP' => 'junk' ), '127.0.0.1' ),
    'untrusted REMOTE_ADDR' => array( array( 'REMOTE_ADDR' => $spoof, 'HTTP_X_FORWARDED_FOR' => "$visitor, 127.0.0.1", 'HTTP_X_REAL_IP' => $visitor ), $spoof ),

    // entries right of X-Real-IP only have to be trusted proxies; they do not say the visitor came through Cloudflare
    'forged Cloudflare hop after own address' => array( array( 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => "$visitor, 172.64.1.1", 'HTTP_X_REAL_IP' => $visitor, 'HTTP_CF_CONNECTING_IP' => $spoof ), $visitor ),
    'forged Cloudflare hop, then varnish' => array( array( 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => "$visitor, 172.64.1.1, 127.0.0.1", 'HTTP_X_REAL_IP' => $visitor, 'HTTP_CF_CONNECTING_IP' => $spoof ), $visitor ),
    'cloudflare, nginx, varnish' => array( array( 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => "$visitor, 172.64.1.1, 127.0.0.1", 'HTTP_X_REAL_IP' => '172.64.1.1', 'HTTP_CF_CONNECTING_IP' => $visitor ), $visitor ),
    'cloudflare, nginx passing on its visitor' => array( array( 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => "$visitor, 172.64.1.1", 'HTTP_X_REAL_IP' => $visitor, 'HTTP_CF_CONNECTING_IP' => $visitor ), $visitor ),

    // unchanged behaviour
    'one proxy setting both' => array( array( 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => $visitor, 'HTTP_X_REAL_IP' => $visitor ), $visitor ),
    'X-Real-IP only' => array( array( 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_REAL_IP' => $visitor ), $visitor ),
    'X-Forwarded-For only' => array( array( 'REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => "$spoof, $visitor, 10.0.0.2" ), $visitor ),
    'no headers' => array( array( 'REMOTE_ADDR' => '127.0.0.1' ), '127.0.0.1' ),
    'no REMOTE_ADDR' => array( array(), '-' ),
    'cloudflare edge' => array( array( 'REMOTE_ADDR' => '172.64.1.1', 'HTTP_CF_CONNECTING_IP' => $visitor ), $visitor ),
);

$failed = 0;
foreach( $cases as $name => list( $server, $expected ) ) {
    $_SERVER = $server;
    $actual = ClientIp::get();
    if( $actual === $expected ) {
        echo "ok   $name\n";
    }
    else {
        echo "FAIL $name: expected $expected, got $actual\n";
        $failed++;
    }
}
echo $failed === 0 ? "all passed\n" : "$failed failed\n";
exit( $failed === 0 ? 0 : 1 );
