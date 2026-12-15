<?php
if (!defined('ABSPATH')) {
    exit;
}

/**
 * Manuelle Cookie-Verwaltung (Frontend).
 *
 * Gibt die Cookie-Listen aus den Optionen cookies_statistics und cookies_marketing
 * als JSON an die Seite weiter. Liegt für die Kategorie keine Einwilligung vor,
 * werden die Cookies per JavaScript im Browser des Besuchers gelöscht.
 * Essentielle Cookies (cookies_essential) werden nie gelöscht.
 *
 * Einschränkung: HttpOnly-Cookies sind per JavaScript nicht lesbar und nicht löschbar.
 * Sie können nur serverseitig (Set-Cookie-Header) oder im Browser entfernt werden.
 * Cookies von Drittanbietern, die nach einer Zustimmung auf derselben Seite gesetzt
 * werden, erfasst dieser Lauf nicht; sie werden erst beim nächsten Seitenaufruf ohne
 * Einwilligung bereinigt.
 */
trait KC_Cookies_Trait
{
    public function print_cookie_cleanup()
    {
        if (is_admin()) {
            return;
        }

        $settings = $this->settings();
        $lists = array(
            'statistics' => array_values((array) $settings['cookies_statistics']),
            'marketing'  => array_values((array) $settings['cookies_marketing']),
        );

        if (empty($lists['statistics']) && empty($lists['marketing'])) {
            return;
        }
        ?>
        <script id="rkcb-cookie-cleanup">
        (function () {
            "use strict";
            var cookieName = <?php echo wp_json_encode(self::COOKIE_NAME); ?>;
            var lists = <?php echo wp_json_encode($lists); ?>;

            function readConsent() {
                var prefix = cookieName + "=";
                var parts = document.cookie.split(";");
                for (var i = 0; i < parts.length; i++) {
                    var item = parts[i].trim();
                    if (item.indexOf(prefix) === 0) {
                        try { return JSON.parse(decodeURIComponent(item.substring(prefix.length))); }
                        catch (error) { return null; }
                    }
                }
                return null;
            }

            function cookieNames() {
                var names = [];
                document.cookie.split(";").forEach(function (part) {
                    var idx = part.indexOf("=");
                    var name = (idx === -1 ? part : part.substring(0, idx)).trim();
                    if (name !== "") names.push(name);
                });
                return names;
            }

            // Löscht einen Cookie für Host-only, .Host und Pfad / mit Max-Age=0.
            // HttpOnly-Cookies lassen sich hiermit nicht entfernen.
            function expireCookie(name, secure) {
                var host = location.hostname;
                var domainAttrs = ["", "; Domain=" + host, "; Domain=." + host];
                domainAttrs.forEach(function (domainAttr) {
                    document.cookie = name + "=" + domainAttr + "; Path=/; Max-Age=0; SameSite=Lax" + secure;
                });
            }

            var consent = readConsent();
            var secure = location.protocol === "https:" ? "; Secure" : "";
            var names = cookieNames();

            ["statistics", "marketing"].forEach(function (category) {
                if (consent && consent[category] === true) return;
                (lists[category] || []).forEach(function (entry) {
                    if (entry === cookieName) return; // Einwilligungs-Cookie nie löschen
                    if (entry.charAt(entry.length - 1) === "*") {
                        var prefix = entry.slice(0, -1);
                        names.forEach(function (name) {
                            if (name !== cookieName && name.indexOf(prefix) === 0) expireCookie(name, secure);
                        });
                    } else if (names.indexOf(entry) !== -1) {
                        expireCookie(entry, secure);
                    }
                });
            });
        }());
        </script>
        <?php
    }
}
