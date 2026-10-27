<?php

namespace MRPIDX;

/**
 * Class CookieFilter - builds the Cookie header forwarded to MRP. WordPress login, session and
 * commenter cookies are never forwarded: MRP does not need them and they must not leave the site.
 */
class CookieFilter {

    /**
     * Name prefixes of WordPress core cookies:
     *   wordpress       - auth (wordpress_<hash>, wordpress_sec_<hash>), wordpress_logged_in_<hash>,
     *                     wordpress_test_cookie, recovery mode and legacy wordpressuser_/wordpresspass_
     *   wp- / wp_       - wp-settings-*, wp-postpass_*, wp_lang, wp_woocommerce_session_*
     *   comment_author_ - commenter name, email and url
     */
    private static $blockedPrefixes = array(
        'wordpress',
        'wp-',
        'wp_',
        'comment_author_',
    );

    /**
     * wp-config.php can rename the core cookies, so the names held by these constants are blocked too.
     */
    private static $blockedNameConstants = array(
        'AUTH_COOKIE',
        'SECURE_AUTH_COOKIE',
        'LOGGED_IN_COOKIE',
        'USER_COOKIE',
        'PASS_COOKIE',
        'TEST_COOKIE',
        'RECOVERY_MODE_COOKIE',
    );

    /**
     * Returns the value for a Cookie: header built from $_COOKIE, without WordPress cookies.
     */
    public static function buildCookieHeader() {
        $cookie = '';
        foreach ($_COOKIE as $name => $value) {
            if (is_array($value) || !self::isForwardable($name)) {
                continue;
            }
            if ($name == "mrptc") {
                $cookie .= "$name=".($value)."; ";
            }
            else {
                $cookie .= "$name=".urlencode($value)."; ";
            }
        }
        return $cookie;
    }

    public static function isForwardable($name) {
        // numeric cookie names arrive as integer keys
        $name = (string) $name;
        foreach (self::$blockedPrefixes as $prefix) {
            if (stripos($name, $prefix) === 0) {
                return false;
            }
        }
        foreach (self::$blockedNameConstants as $constant) {
            // PHP turns '.' and ' ' in cookie names into '_' when filling $_COOKIE
            if (defined($constant) && $name === strtr((string) constant($constant), '. ', '__')) {
                return false;
            }
        }
        return true;
    }
}
