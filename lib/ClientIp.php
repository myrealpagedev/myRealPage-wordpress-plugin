<?php

namespace MRPIDX;

/**
 * Class ClientIp - the visitor's address sent to MRP as X-Real-IP. Behind a proxy REMOTE_ADDR is the
 * proxy, and the visitor is in a header the proxy adds: CF-Connecting-IP from Cloudflare,
 * X-Forwarded-For (or X-Real-IP) from a hosting proxy or load balancer. Anyone reaching the site
 * directly could send those headers, so they are read only when REMOTE_ADDR is a trusted proxy:
 * one of Cloudflare's ranges, a private or loopback address (the host's own proxy), or a range the
 * site declares - MRP_TRUSTED_PROXIES in wp-config.php (comma separated addresses or CIDR ranges)
 * or the mrp_trusted_proxies filter - for a proxy on a public address.
 */
class ClientIp {

    /**
     * https://www.cloudflare.com/ips-v4 and ips-v6, 2026-10-28 (as in the server's Cloudflare.java)
     */
    private static $cloudflareRanges = array(
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18',
        '108.162.192.0/18', '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17',
        '162.158.0.0/15', '104.16.0.0/13', '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32',
        '2a06:98c0::/29', '2c0f:f248::/32',
    );

    /**
     * Private, loopback, link-local and carrier-grade NAT ranges: a request from one of these came
     * through a proxy on the host's own network.
     */
    private static $privateRanges = array(
        '10.0.0.0/8', '172.16.0.0/12', '192.168.0.0/16', '127.0.0.0/8', '169.254.0.0/16', '100.64.0.0/10',
        '::1/128', 'fc00::/7', 'fe80::/10',
    );

    /**
     * Returns the visitor's address: REMOTE_ADDR, or when that is a trusted proxy, the nearest
     * address in the forwarding chain that is not one; "-" when there is no REMOTE_ADDR.
     */
    public static function get() {
        $remoteAddr = isset( $_SERVER["REMOTE_ADDR"] ) ? trim( $_SERVER["REMOTE_ADDR"] ) : "";
        if( $remoteAddr === "" ) {
            return "-";
        }
        $ranges = array_merge( self::$cloudflareRanges, self::$privateRanges, self::declaredRanges() );

        // each proxy appends the address it received the request from, so walk from our end and
        // stop at the first hop that is not a trusted proxy: anything further left is unverified
        $hops = self::forwardedFor( $ranges );
        $hops[] = $remoteAddr;
        $outermost = null;
        for( $i = count( $hops ) - 1; $i >= 0; $i-- ) {
            $hop = self::normalize( $hops[$i] );
            if( $hop === false ) {
                break;
            }
            if( !self::inRanges( $hop, $ranges ) ) {
                return self::viaCloudflare( $outermost, $hop );
            }
            $outermost = $hop;
        }
        if( $outermost === null ) {
            return $remoteAddr;
        }
        return self::viaCloudflare( $outermost, $outermost );
    }

    /**
     * The address Cloudflare reports in CF-Connecting-IP when $proxy, the outermost trusted hop,
     * is a Cloudflare edge; $default otherwise.
     */
    private static function viaCloudflare( $proxy, $default ) {
        if( $proxy !== null && isset( $_SERVER["HTTP_CF_CONNECTING_IP"] ) && self::isCloudflareEdge( $proxy ) ) {
            $connectingIp = trim( $_SERVER["HTTP_CF_CONNECTING_IP"] );
            if( filter_var( $connectingIp, FILTER_VALIDATE_IP ) !== false ) {
                return $connectingIp;
            }
        }
        return $default;
    }

    /**
     * The entries of X-Forwarded-For, or of X-Real-IP when a proxy sends only that. A proxy that
     * sets one of the two passes the other on as the visitor sent it, and nothing says which one
     * the proxy set. So with both, X-Real-IP has to be an entry of X-Forwarded-For with only
     * trusted proxies ($ranges) to its right: a proxy setting both writes it last, and proxies
     * after it (Varnish behind nginx) append their own addresses. When it is not, neither header
     * is believed and REMOTE_ADDR stands.
     */
    private static function forwardedFor( $ranges ) {
        $forwardedFor = self::header( "HTTP_X_FORWARDED_FOR" );
        $realIp = self::header( "HTTP_X_REAL_IP" );
        if( $forwardedFor === null ) {
            return $realIp === null ? array() : explode( ',', $realIp );
        }
        $hops = explode( ',', $forwardedFor );
        if( $realIp === null ) {
            return $hops;
        }
        $realIp = self::normalize( $realIp );
        for( $i = count( $hops ) - 1; $i >= 0; $i-- ) {
            $hop = self::normalize( $hops[$i] );
            if( $hop === false ) {
                break;
            }
            if( $hop === $realIp ) {
                // without the entries after it: a visitor may have sent those, and one of
                // Cloudflare's addresses there would make CF-Connecting-IP believed
                return array_slice( $hops, 0, $i + 1 );
            }
            if( !self::inRanges( $hop, $ranges ) ) {
                break;
            }
        }
        return array();
    }

    /**
     * The trimmed value of a request header ($_SERVER name), null when absent or empty.
     */
    private static function header( $name ) {
        $value = isset( $_SERVER[$name] ) ? trim( $_SERVER[$name] ) : "";
        return $value === "" ? null : $value;
    }

    /**
     * Returns $ip as a plain address - without a port, brackets or the IPv4-mapped IPv6 prefix -
     * or false when it is not an address.
     */
    private static function normalize( $ip ) {
        $ip = trim( $ip );
        if( preg_match( '/^\[([^\]]+)\](:\d+)?$/', $ip, $matches ) ) {
            $ip = $matches[1];
        }
        else if( preg_match( '/^(\d+\.\d+\.\d+\.\d+):\d+$/', $ip, $matches ) ) {
            $ip = $matches[1];
        }
        if( stripos( $ip, '::ffff:' ) === 0 && filter_var( substr( $ip, 7 ), FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) !== false ) {
            $ip = substr( $ip, 7 );
        }
        return filter_var( $ip, FILTER_VALIDATE_IP ) !== false ? $ip : false;
    }

    /**
     * The proxy addresses and CIDR ranges the site declares, valid ones only.
     */
    private static function declaredRanges() {
        $declared = defined( 'MRP_TRUSTED_PROXIES' ) ? explode( ',', (string)MRP_TRUSTED_PROXIES ) : array();
        if( function_exists( 'apply_filters' ) ) {
            $declared = apply_filters( 'mrp_trusted_proxies', $declared );
        }
        $ranges = array();
        foreach( is_array( $declared ) ? $declared : array() as $range ) {
            $parts = is_string( $range ) ? explode( '/', trim( $range ) ) : array();
            if( count( $parts ) < 1 || count( $parts ) > 2 || filter_var( $parts[0], FILTER_VALIDATE_IP ) === false ) {
                continue;
            }
            $max = strlen( inet_pton( $parts[0] ) ) * 8;
            if( !isset( $parts[1] ) ) {
                $parts[1] = $max;
            }
            else if( !ctype_digit( $parts[1] ) || (int)$parts[1] > $max ) {
                continue;
            }
            $ranges[] = $parts[0] . '/' . $parts[1];
        }
        return $ranges;
    }

    /**
     * True when $ip is in one of Cloudflare's edge ranges.
     */
    public static function isCloudflareEdge( $ip ) {
        return self::inRanges( $ip, self::$cloudflareRanges );
    }

    /**
     * True when $ip is in one of the CIDR $ranges.
     */
    private static function inRanges( $ip, $ranges ) {
        $address = @inet_pton( $ip );
        if( $address === false ) {
            return false;
        }
        foreach( $ranges as $range ) {
            if( self::inRange( $address, $range ) ) {
                return true;
            }
        }
        return false;
    }

    /**
     * True when the packed $address (inet_pton) is in the CIDR $range of the same family.
     */
    private static function inRange( $address, $range ) {
        list( $network, $bits ) = explode( '/', $range );
        $network = inet_pton( $network );
        if( strlen( $network ) !== strlen( $address ) ) {
            return false;
        }
        $bits = (int)$bits;
        $bytes = (int)( $bits / 8 );
        if( substr( $address, 0, $bytes ) !== substr( $network, 0, $bytes ) ) {
            return false;
        }
        $rest = $bits % 8;
        if( $rest === 0 || $bytes >= strlen( $address ) ) {
            return true;
        }
        $mask = ( 0xff << ( 8 - $rest ) ) & 0xff;
        return ( ord( $address[$bytes] ) & $mask ) === ( ord( $network[$bytes] ) & $mask );
    }
}
