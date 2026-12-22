<?php
// views/logs.php shows log messages as text: visitors can put markup in them. Run: make test
if( PHP_SAPI !== "cli" ) {
    exit;
}

function esc_html( $text ) {
    return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

$logs = array( (object)array( 'id' => 1, 'level' => 'DEBUG', 'created' => '2026-12-22 12:00:00', 'message' => "Referer: <script>alert(1)</script>\nsecond line" ) );
ob_start();
include __DIR__ . '/../views/logs.php';
$html = ob_get_clean();

$passed = strpos( $html, '<script' ) === false
    && strpos( $html, "Referer: &lt;script&gt;alert(1)&lt;/script&gt;\nsecond line" ) !== false
    && strpos( $html, 'ENTRY: 1 DEBUG 2026-12-22 12:00:00' ) !== false;
echo $passed ? "all passed\n" : "FAIL markup in a message is not escaped:\n$html\n";
exit( $passed ? 0 : 1 );
