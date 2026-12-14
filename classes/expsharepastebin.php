<?php
/**
 * exp_share: posting a page's public text to an anonymous pastebin.
 *
 * Each service is an INI group [Pastebin_<id>] with a Type this class speaks:
 * - pinnwand:   the pinnwand JSON API (bpa.st and other pinnwand hosts): POST {expiry, files[]} -> {link, removal}
 * - dpaste_com: dpaste.com API v2: POST content, title, syntax, expiry_days -> 201, the address in the body
 * - raw:        the body is the text (paste.rs style) -> the address in the body
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_share
 */
class expSharePastebin
{
    const TYPES = array( 'pinnwand', 'dpaste_com', 'raw' );

    /**
     * Posts $text with $title to the service.
     *
     * @return array ok => bool, url => string, removal => string (when the service gives one), error => string
     */
    public static function post( array $service, $title, $text )
    {
        $type = $service['Type'];
        $url = $service['Url'];
        if ( !preg_match( '#^https://#i', $url ) )
            return array( 'ok' => false, 'error' => 'service-url' );
        $headers = array();
        if ( $type === 'pinnwand' )
        {
            $body = json_encode( array(
                'expiry' => isset( $service['Expiry'] ) ? $service['Expiry'] : '1week',
                'files' => array( array( 'lexer' => isset( $service['Lexer'] ) ? $service['Lexer'] : 'markdown', 'content' => $text ) ),
            ) );
            $headers[] = 'Content-Type: application/json';
        }
        elseif ( $type === 'dpaste_com' )
        {
            $body = http_build_query( array(
                'content' => $text,
                'title' => mb_substr( $title, 0, 100 ),
                'syntax' => isset( $service['Syntax'] ) ? $service['Syntax'] : 'text',
                'expiry_days' => isset( $service['ExpiryDays'] ) ? (int)$service['ExpiryDays'] : 7,
            ) );
            $headers[] = 'Content-Type: application/x-www-form-urlencoded';
        }
        else
        {
            $body = $text;
            $headers[] = 'Content-Type: text/plain; charset=utf-8';
        }
        $ch = curl_init( $url );
        curl_setopt_array( $ch, array(
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => (int)expShare::setting( 'PastebinSettings', 'Timeout', 10 ),
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_USERAGENT => (string)expShare::setting( 'PastebinSettings', 'UserAgent', 'exp_share/' . expShare::VERSION ),
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
        ) );
        $answer = curl_exec( $ch );
        $status = (int)curl_getinfo( $ch, CURLINFO_RESPONSE_CODE );
        if ( !is_string( $answer ) || $status < 200 || $status >= 300 )
            return array( 'ok' => false, 'error' => 'service-status-' . $status );
        $link = '';
        $removal = '';
        if ( $type === 'pinnwand' )
        {
            $j = json_decode( $answer, true );
            $link = is_array( $j ) && isset( $j['link'] ) ? (string)$j['link'] : '';
            $removal = is_array( $j ) && isset( $j['removal'] ) ? (string)$j['removal'] : '';
        }
        else
        {
            $link = trim( trim( $answer ), '"' );
        }
        $serviceHost = parse_url( $url, PHP_URL_HOST );
        foreach ( array( 'link', 'removal' ) as $k )
        {
            // only an https address on the service's own host is passed on to the visitor
            if ( $$k !== '' && ( !preg_match( '#^https://[^\s<>"]+$#', $$k ) || parse_url( $$k, PHP_URL_HOST ) !== $serviceHost ) )
                $$k = '';
        }
        if ( $link === '' )
            return array( 'ok' => false, 'error' => 'service-answer' );
        return array( 'ok' => true, 'url' => $link, 'removal' => $removal );
    }
}
