<?php

namespace MRPIDX;

/**
 * Class Diagnostics - environment headers sent with every request to MRP, so the server can see which
 * PHP, WordPress and plugin versions are in use and has context when debugging customer issues.
 */
class Diagnostics {

    /**
     * Returns the diagnostic headers as "Name: value" lines. Every value is guarded so a missing
     * WordPress function or constant on older installs can never fatal.
     */
    public static function headers() {
        $headers = array(
            "X-MRP-PHP-VERSION: " . PHP_VERSION,
            "X-MRP-WP-VERSION: " . (function_exists('get_bloginfo') ? get_bloginfo('version') : ''),
            "X-MRP-PLUGIN-VERSION: " . (defined('MRPIDX_PLUGIN_VERSION') ? MRPIDX_PLUGIN_VERSION : ''),
            "X-MRP-REQUEST-ID: " . uniqid("mrp", true)
        );

        if (function_exists('get_locale')) {
            $headers[] = "X-MRP-WP-LOCALE: " . get_locale();
        }
        if (function_exists('is_multisite')) {
            $headers[] = "X-MRP-WP-MULTISITE: " . (is_multisite() ? "true" : "false");
        }
        if (function_exists('home_url')) {
            $headers[] = "X-MRP-WP-HOME: " . home_url();
        }
        if (function_exists('get_stylesheet')) {
            $headers[] = "X-MRP-STYLESHEET: " . get_stylesheet();
        }
        if (function_exists('get_option')) {
            $headers[] = "X-MRP-DEBUG: " . (get_option("mrp_debug") ? "true" : "false");
        }

        $hosting = self::detectHosting();
        if ($hosting) {
            $headers[] = "X-MRP-HOSTING: " . $hosting;
        }

        $cachePlugins = self::detectCachePlugins();
        if ($cachePlugins) {
            $headers[] = "X-MRP-CACHE-PLUGIN: " . $cachePlugins;
        }

        if (isset($_SERVER['HTTP_USER_AGENT']) && $_SERVER['HTTP_USER_AGENT']) {
            // strip CR/LF to prevent header injection into the upstream request
            $ua = str_replace(array("\r", "\n"), '', $_SERVER['HTTP_USER_AGENT']);
            $headers[] = "X-MRP-UA: " . substr($ua, 0, 512);
        }

        return $headers;
    }

    /**
     * @return string hosting provider name, or empty string if not detected
     */
    private static function detectHosting() {
        if (defined('WPE_APIKEY') || class_exists('WpeCommon', false)) {
            return "wpengine";
        }
        if (defined('KINSTA_CACHE_ZONE')) {
            return "kinsta";
        }
        if (defined('FLYWHEEL_CONFIG_DIR')) {
            return "flywheel";
        }
        if (defined('PANTHEON_ENVIRONMENT')) {
            return "pantheon";
        }
        if (defined('IS_PRESSABLE') && IS_PRESSABLE) {
            return "pressable";
        }
        if (defined('VIP_GO_ENV') && VIP_GO_ENV) {
            return "wpvip";
        }
        return "";
    }

    /**
     * @return string comma-separated list of detected caching plugins, or empty string
     */
    private static function detectCachePlugins() {
        $detected = array();
        if (defined('W3TC')) {
            $detected[] = "w3tc";
        }
        if (defined('WPCACHEHOME')) {
            $detected[] = "wp-super-cache";
        }
        if (defined('WP_ROCKET_VERSION')) {
            $detected[] = "wp-rocket";
        }
        if (defined('LSCWP_V')) {
            $detected[] = "litespeed-cache";
        }
        if (class_exists('WpFastestCache', false)) {
            $detected[] = "wp-fastest-cache";
        }
        if (class_exists('Cache_Enabler', false)) {
            $detected[] = "cache-enabler";
        }
        if (defined('WPHB_VERSION')) {
            $detected[] = "hummingbird";
        }
        if (!$detected && defined('WP_CACHE') && WP_CACHE) {
            $detected[] = "wp-cache-unknown";
        }
        return implode(",", $detected);
    }
}
