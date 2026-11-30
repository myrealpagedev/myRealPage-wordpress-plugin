<?php

namespace MRPIDX;

/**
 * Class ClientIp - the visitor's address sent to MRP as X-Real-IP. A site behind Cloudflare sees
 * Cloudflare's edge in REMOTE_ADDR and the visitor in the CF-Connecting-IP header; the header is
 * trusted only when REMOTE_ADDR is one of Cloudflare's own ranges, since anyone reaching the site
 * directly could send it.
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
     * Returns REMOTE_ADDR, or the visitor's address from CF-Connecting-IP when the request came
     * through Cloudflare's edge; "-" when there is none.
     */
    public static function get() {
        $remoteAddr = isset( $_SERVER["REMOTE_ADDR"] ) ? trim( $_SERVER["REMOTE_ADDR"] ) : "";
        if( $remoteAddr === "" ) {
            return "-";
        }
        if( isset( $_SERVER["HTTP_CF_CONNECTING_IP"] ) && self::isCloudflareEdge( $remoteAddr ) ) {
            $connectingIp = trim( $_SERVER["HTTP_CF_CONNECTING_IP"] );
            if( filter_var( $connectingIp, FILTER_VALIDATE_IP ) !== false ) {
                return $connectingIp;
            }
        }
        return $remoteAddr;
    }

    /**
     * True when $ip is in one of Cloudflare's edge ranges.
     */
    public static function isCloudflareEdge( $ip ) {
        $address = @inet_pton( $ip );
        if( $address === false ) {
            return false;
        }
        foreach( self::$cloudflareRanges as $range ) {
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
        if( $rest === 0 ) {
            return true;
        }
        $mask = ( 0xff << ( 8 - $rest ) ) & 0xff;
        return ( ord( $address[$bytes] ) & $mask ) === ( ord( $network[$bytes] ) & $mask );
    }
}
