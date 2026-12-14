<?php
/**
 * exp_share: settings, the pop-up's configuration, the form token and the paste budget.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_share
 */
class expShare
{
    const VERSION = '1.0.0';

    /** Every action the extension knows, in its default order. */
    const KNOWN_ACTIONS = array(
        'copy_link', 'copy_title_link', 'copy_markdown', 'copy_citation', 'copy_slack', 'native', 'email',
        'x', 'mastodon', 'bluesky', 'linkedin', 'facebook', 'reddit', 'hackernews', 'telegram', 'whatsapp',
        'qr', 'print', 'book', 'gist', 'pastebin',
    );

    /** @return eZINI */
    public static function ini()
    {
        return eZINI::instance( 'exp_share.ini' );
    }

    /** A setting of exp_share.ini, or $default when it is not set. */
    public static function setting( $group, $name, $default = null )
    {
        $ini = self::ini();
        return $ini->hasVariable( $group, $name ) ? $ini->variable( $group, $name ) : $default;
    }

    public static function isEnabled()
    {
        return self::setting( 'ShareSettings', 'Enabled', 'true' ) === 'true';
    }

    public static function pastebinEnabled()
    {
        return self::setting( 'PastebinSettings', 'Enabled', 'true' ) === 'true' && count( self::pastebinServices() ) > 0;
    }

    /** The configured actions that exist, in the configured order, without duplicates. */
    public static function actions()
    {
        $list = self::setting( 'ShareSettings', 'Actions', array() );
        if ( !is_array( $list ) || !$list )
            $list = self::KNOWN_ACTIONS;
        $out = array();
        foreach ( $list as $id )
        {
            $id = trim( (string)$id );
            if ( !in_array( $id, self::KNOWN_ACTIONS, true ) || in_array( $id, $out, true ) )
                continue;
            if ( $id === 'pastebin' && !self::pastebinEnabled() )
                continue;
            if ( $id === 'gist' && self::setting( 'ShareSettings', 'Gist', 'enabled' ) !== 'enabled' )
                continue;
            if ( $id === 'book' && trim( (string)self::setting( 'ShareSettings', 'BookURL', '' ) ) === '' )
                continue;
            $out[] = $id;
        }
        return $out;
    }

    /** The configured pastebin services: id => settings (Name, Type, Url, ...). Unknown types are left out. */
    public static function pastebinServices()
    {
        $ini = self::ini();
        $out = array();
        foreach ( (array)self::setting( 'PastebinSettings', 'Services', array() ) as $id )
        {
            $id = preg_replace( '/[^a-z0-9_]/', '', strtolower( (string)$id ) );
            $group = 'Pastebin_' . $id;
            if ( $id === '' || !$ini->hasGroup( $group ) )
                continue;
            $s = $ini->group( $group );
            if ( !isset( $s['Type'], $s['Url'] ) || !in_array( $s['Type'], expSharePastebin::TYPES, true ) )
                continue;
            if ( !isset( $s['Name'] ) )
                $s['Name'] = $id;
            $out[$id] = $s;
        }
        return $out;
    }

    /** A translated string of the extension. */
    public static function tr( $source, $arguments = null )
    {
        return ezpI18n::tr( 'extension/exp_share', $source, null, $arguments );
    }

    /** The strings of the pop-up, translated for this siteaccess. */
    public static function strings()
    {
        $s = array(
            'share' => 'Share',
            'title' => 'Share this page',
            'close' => 'Close',
            'search' => 'Search actions',
            'nomatch' => 'No matching action',
            'copy_link' => 'Copy link',
            'copy_title_link' => 'Copy title and link',
            'copy_markdown' => 'Copy as Markdown',
            'copy_citation' => 'Copy citation',
            'copy_slack' => 'Copy for Slack',
            'native' => 'Share with an app',
            'email' => 'Email',
            'qr' => 'QR code',
            'print' => 'Print or PDF',
            'gist' => 'Post to GitHub Gist',
            'pastebin' => 'Post to a pastebin',
            'copied' => 'Copied',
            'copyfail' => 'Copy failed. Select the text and copy it.',
            'mastodon_server' => 'Your Mastodon server',
            'mastodon_go' => 'Share on Mastodon',
            'back' => 'Back',
            'qr_hint' => 'Scan to open this page on another device.',
            'gist_hint' => 'The page text is copied. Paste it into the new gist and create it.',
            'open' => 'Open %service',
            'paste_warn' => 'The title, address and public text of this page will be published on %service, where anyone can read it. Nothing else is sent.',
            'paste_go' => 'Publish publicly',
            'cancel' => 'Cancel',
            'paste_busy' => 'Publishing...',
            'paste_done' => 'Published. The address is copied.',
            'paste_remove' => 'Remove this paste',
            'paste_limit' => 'Too many pastes. Try again later.',
            'paste_fail' => 'The pastebin could not be reached. Try another one.',
            'retrieved' => 'retrieved',
        );
        foreach ( $s as $k => $v )
            $s[$k] = self::tr( $v );
        $s['book'] = self::tr( (string)self::setting( 'ShareSettings', 'BookLabel', 'Book' ) );
        return $s;
    }

    /** A site-relative address as the current siteaccess writes it (the ezurl operator's work). */
    public static function url( $path )
    {
        $path = (string)$path;
        eZURI::transformURI( $path, false, 'relative', false );
        return $path;
    }

    /** The configuration the pop-up reads from module view exp_share/config (JSON). */
    public static function config()
    {
        $site = trim( (string)self::setting( 'ShareSettings', 'CitationSiteName', '' ) );
        if ( $site === '' )
            $site = (string)eZINI::instance()->variable( 'SiteSettings', 'SiteName' );
        $pastebins = array();
        foreach ( self::pastebinServices() as $id => $s )
            $pastebins[] = array( 'id' => $id, 'name' => $s['Name'], 'info' => isset( $s['Info'] ) ? $s['Info'] : '' );
        $book = trim( (string)self::setting( 'ShareSettings', 'BookURL', '' ) );
        return array(
            'version' => self::VERSION,
            'actions' => self::actions(),
            'strings' => self::strings(),
            'base' => rtrim( self::url( '/' ), '/' ),
            'print' => rtrim( self::url( (string)self::setting( 'ShareSettings', 'PrintPath', '/layout/set/print' ) ), '/' ),
            'book' => $book === '' ? '' : self::url( $book ),
            'site' => $site,
            'mastodon' => (string)self::setting( 'ShareSettings', 'MastodonDefaultInstance', 'mastodon.social' ),
            'content' => (string)self::setting( 'ShareSettings', 'ContentSelector', 'main' ),
            'skip' => (string)self::setting( 'ShareSettings', 'SkipSelector', '' ),
            'searchFrom' => (int)self::setting( 'ShareSettings', 'SearchThreshold', 10 ),
            'recent' => (int)self::setting( 'ShareSettings', 'RecentCount', 4 ),
            'pastebins' => $pastebins,
            'token' => self::url( '/exp_share/token' ),
            'paste' => self::url( '/exp_share/paste' ),
        );
    }

    /** Sends a JSON answer and ends the request. */
    public static function sendJSON( array $data, $status = 200, $cacheSeconds = 0 )
    {
        if ( !headers_sent() )
        {
            if ( $status !== 200 )
                header( 'HTTP/1.1 ' . (int)$status . ' ' . ( $status === 429 ? 'Too Many Requests' : ( $status === 405 ? 'Method Not Allowed' : ( $status === 403 ? 'Forbidden' : ( $status === 502 ? 'Bad Gateway' : 'Bad Request' ) ) ) ) );
            header( 'Content-Type: application/json; charset=utf-8' );
            header( 'X-Content-Type-Options: nosniff' );
            header( $cacheSeconds > 0 ? 'Cache-Control: public, max-age=' . (int)$cacheSeconds : 'Cache-Control: no-store' );
            if ( $status === 429 )
                header( 'Retry-After: 3600' );
        }
        echo json_encode( $data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE );
        eZExecution::cleanExit();
    }

    /** The visitor's address, as the kernel sees it (trusted proxies applied). */
    public static function clientIP()
    {
        $ip = method_exists( 'eZSys', 'clientIP' ) ? eZSys::clientIP() : null;
        if ( !$ip )
            $ip = isset( $_SERVER['REMOTE_ADDR'] ) ? $_SERVER['REMOTE_ADDR'] : '0.0.0.0';
        return (string)$ip;
    }

    /** The extension's private directory below var/, created on demand. */
    public static function varDir( $sub = '' )
    {
        $dir = eZSys::varDirectory() . '/exp_share' . ( $sub !== '' ? '/' . $sub : '' );
        if ( !is_dir( $dir ) )
            eZDir::mkdir( $dir, false, true );
        return $dir;
    }

    /** The installation's token secret (random, made once, var/<site>/exp_share/secret). */
    public static function secret()
    {
        $file = self::varDir() . '/secret';
        $secret = is_file( $file ) ? trim( (string)file_get_contents( $file ) ) : '';
        if ( strlen( $secret ) < 32 )
        {
            $secret = bin2hex( random_bytes( 32 ) );
            file_put_contents( $file, $secret, LOCK_EX );
            @chmod( $file, 0600 );
        }
        return $secret;
    }

    /** The form token for this visitor: valid for 30 to 60 minutes, bound to the address. */
    public static function token( $offset = 0 )
    {
        $bucket = (int)floor( time() / 1800 ) - $offset;
        return hash_hmac( 'sha256', $bucket . '|' . sha1( self::clientIP() ), self::secret() );
    }

    public static function checkToken( $token )
    {
        $token = (string)$token;
        return $token !== '' && ( hash_equals( self::token( 0 ), $token ) || hash_equals( self::token( 1 ), $token ) );
    }

    /**
     * Whether the request comes from a page of this site: Sec-Fetch-Site (when sent) is same-origin and Origin
     * (when sent) names this host. A cross-site form or script never passes.
     */
    public static function isSameOrigin()
    {
        if ( isset( $_SERVER['HTTP_SEC_FETCH_SITE'] ) && $_SERVER['HTTP_SEC_FETCH_SITE'] !== 'same-origin' )
            return false;
        if ( isset( $_SERVER['HTTP_ORIGIN'] ) && $_SERVER['HTTP_ORIGIN'] !== '' )
        {
            $host = parse_url( $_SERVER['HTTP_ORIGIN'], PHP_URL_HOST );
            $own = isset( $_SERVER['HTTP_HOST'] ) ? preg_replace( '/:\d+$/', '', $_SERVER['HTTP_HOST'] ) : '';
            if ( !$host || strcasecmp( $host, $own ) !== 0 )
                return false;
        }
        return isset( $_SERVER['HTTP_X_EXP_SHARE'] );
    }

    /** Whether the active request-shield rules hold exp_share's own budget (rules/exp-share.rules). */
    public static function shieldBudgetActive()
    {
        $mode = (string)self::setting( 'PastebinSettings', 'UseRequestShieldBudget', 'auto' );
        if ( $mode === 'disabled' || !class_exists( 'expRequestShield' ) || !method_exists( 'expRequestShield', 'ruleFile' ) )
            return false;
        if ( method_exists( 'expRequestShield', 'isPaused' ) && expRequestShield::isPaused() )
            return false;
        $main = expRequestShield::ruleFile();
        if ( !is_file( $main ) )
            return false;
        $text = (string)file_get_contents( $main );
        if ( strpos( $text, 'EXP-SHARE-BUDGET' ) !== false )
            return true;
        return preg_match( '/^\s*include\s+exp-share\.rules\b/m', $text ) === 1 && is_file( dirname( $main ) . '/exp-share.rules' );
    }

    /**
     * Counts one paste against the budgets and tells whether it is allowed: per visitor (unless the request-shield
     * budget is active) and for the whole site, both per hour.
     */
    public static function allowPaste()
    {
        $perIP = (int)self::setting( 'PastebinSettings', 'RateLimitPerHour', 5 );
        $site = (int)self::setting( 'PastebinSettings', 'RateLimitSitePerHour', 60 );
        if ( !self::shieldBudgetActive() && !self::count( 'ip-' . sha1( self::clientIP() ), $perIP ) )
            return false;
        return self::count( 'site', $site );
    }

    /** A sliding one-hour counter in a small file; false (and not counted) when $limit is reached. */
    protected static function count( $key, $limit )
    {
        if ( $limit <= 0 )
            return true;
        $file = self::varDir( 'rate' ) . '/' . $key . '.json';
        $fp = fopen( $file, 'c+' );
        if ( !$fp )
            return true;
        flock( $fp, LOCK_EX );
        $now = time();
        $list = json_decode( (string)stream_get_contents( $fp ), true );
        $list = array_values( array_filter( is_array( $list ) ? $list : array(), function ( $t ) use ( $now ) {
            return is_int( $t ) && $t > $now - 3600;
        } ) );
        $ok = count( $list ) < $limit;
        if ( $ok )
            $list[] = $now;
        ftruncate( $fp, 0 );
        rewind( $fp );
        fwrite( $fp, json_encode( $list ) );
        flock( $fp, LOCK_UN );
        fclose( $fp );
        return $ok;
    }
}
