<?php

/**
 * Tells administrators why listings do not show. Everybody else gets an empty string.
 */

namespace MRPIDX;

class AdminMessages
{
    /**
     * With plain permalinks WordPress does not get the /wps/ requests that listing pages make, and
     * the listings stay hidden.
     *
     * @param string $screenId id of the current admin screen
     * @return string HTML
     */
    public static function permalinks($screenId)
    {
        $screens = array('dashboard', 'plugins', 'edit-page', 'page', 'edit-post', 'post');
        $isSettings = strpos($screenId, 'settings_page_') === 0 && substr($screenId, -9) === '/mrpWPIdx';
        if (!$isSettings && !in_array($screenId, $screens, true)) {
            return '';
        }
        if (get_option('permalink_structure') || !current_user_can('manage_options')) {
            return '';
        }
        return '<div class="notice notice-warning"><p><strong>myRealPage listings may not show on your site.</strong> '
            . 'Your permalinks are set to "Plain", and listings need another setting, such as "Post name". '
            . '<a href="' . esc_url(admin_url('options-permalink.php')) . '">Change permalinks</a></p></div>';
    }

    /**
     * @param int $status HTTP status of the listings server, 0 when there was no answer
     * @param string $answer what the server sent
     * @param string $accountId
     * @return string HTML to show in place of the listings
     */
    public static function refused($status, $answer, $accountId)
    {
        if (in_array((int)$status, array(200, 404, 410), true) || !current_user_can('manage_options')) {
            return '';
        }

        if ($status) {
            $problem = 'The myRealPage server refused the request (error ' . (int)$status . ', account ' . $accountId . ')';
            $reason = self::plainText($answer);
            $problem .= $reason === '' ? '.' : ': "' . $reason . '"';
        } else {
            $problem = 'Your site could not reach the myRealPage server (account ' . $accountId . ').';
        }

        return '<div style="margin:1em 0;padding:12px 16px;border:1px solid #c3c4c7;border-left:4px solid #d63638;background:#fff;color:#1d2327;font-size:15px;line-height:1.5">'
            . '<strong>Your listings could not be loaded.</strong><br>' . esc_html($problem)
            . '<br>If you need help, send this message to support@myrealpage.com.'
            . '<br><small>Only administrators see this message.</small></div>';
    }

    /**
     * The text of an HTML page, on one line and cut to a readable length. Keeps ASCII only: the server
     * does not always answer in UTF-8, and esc_html() returns nothing for text that is not.
     */
    private static function plainText($html)
    {
        $html = preg_replace('@<(head|script|style)\b.*?</\1>@is', ' ', (string)$html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES, 'ISO-8859-1');
        return trim(substr(trim(preg_replace('/[^\x21-\x7E]+/', ' ', $text)), 0, 200));
    }
}
