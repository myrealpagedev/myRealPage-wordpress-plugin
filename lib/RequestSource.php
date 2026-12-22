<?php

namespace MRPIDX;

/**
 * Class RequestSource - the browser's own account of the request, sent on to MRP for its cross-site
 * request checks: Sec-Fetch-Site, Sec-Fetch-Mode, Sec-Fetch-Dest and Origin.
 *
 * Browsers send Sec-Fetch-* only to https sites, and Safari only since 16.4. Without Sec-Fetch-Site
 * the server compares Origin with its own host, which the WordPress site's origin never matches. So
 * Origin is judged here, against the host the visitor asked for, and the answer sent as Sec-Fetch-Site.
 */
class RequestSource {

    /**
     * Returns the headers as "Name: value" lines. A header the browser did not send, or sent blank,
     * is left out; without Sec-Fetch-Site and Origin nothing says where the request was made.
     */
    public static function headers() {
        $site = self::header( "HTTP_SEC_FETCH_SITE" );
        $origin = self::header( "HTTP_ORIGIN" );
        if( $site === null && $origin !== null ) {
            $site = self::isOwnOrigin( $origin ) ? "same-origin" : "cross-site";
        }

        $values = array(
            "Sec-Fetch-Site" => $site,
            "Sec-Fetch-Mode" => self::header( "HTTP_SEC_FETCH_MODE" ),
            "Sec-Fetch-Dest" => self::header( "HTTP_SEC_FETCH_DEST" ),
            "Origin" => $origin
        );
        $headers = array();
        foreach( $values as $name => $value ) {
            if( $value !== null ) {
                $headers[] = "$name: $value";
            }
        }
        return $headers;
    }

    /**
     * True when $origin is http or https on the host and port the visitor asked for. The scheme is
     * taken from $origin: TLS may end at a proxy in front of PHP, so PHP cannot know the browser's.
     */
    private static function isOwnOrigin( $origin ) {
        if( !preg_match( '~^(https?)://((?:\[[0-9a-f:.]+\]|[^\s/?#@:\[\]]+)(?::\d+)?)$~iD', $origin, $matches ) ) {
            return false;
        }
        $defaultPort = strtolower( $matches[1] ) === "https" ? ":443" : ":80";
        return self::hostAndPort( $matches[2], $defaultPort )
            === self::hostAndPort( (string)self::header( "HTTP_HOST" ), $defaultPort );
    }

    /**
     * host[:port] in lower case, without $defaultPort (":80" or ":443").
     */
    private static function hostAndPort( $host, $defaultPort ) {
        $host = strtolower( $host );
        $length = strlen( $defaultPort );
        return substr( $host, -$length ) === $defaultPort ? substr( $host, 0, -$length ) : $host;
    }

    /**
     * The trimmed value of a request header ($_SERVER name), null when absent or blank.
     */
    private static function header( $name ) {
        $value = isset( $_SERVER[$name] ) ? trim( $_SERVER[$name] ) : "";
        return $value === "" ? null : $value;
    }
}
