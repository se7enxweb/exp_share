<?php
/**
 * exp_share/paste: publishes the public text of one page of this site on an anonymous pastebin.
 *
 * POST only, from a page of this site (Origin / Sec-Fetch-Site and the X-Exp-Share header), with the form token
 * of exp_share/token, under a budget per visitor and per site. The visitor names a path and a service; the text is
 * the page as an anonymous visitor gets it, fetched by the server without cookies (expSharePage), so nothing private
 * can be sent. Answer: JSON {ok, url, removal, service} or {ok: false, error}.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_share
 */
if ( !expShare::isEnabled() || !expShare::pastebinEnabled() )
    expShare::sendJSON( array( 'ok' => false, 'error' => 'disabled' ), 403 );
if ( !isset( $_SERVER['REQUEST_METHOD'] ) || $_SERVER['REQUEST_METHOD'] !== 'POST' )
{
    header( 'Allow: POST' );
    expShare::sendJSON( array( 'ok' => false, 'error' => 'method' ), 405 );
}
if ( !expShare::isSameOrigin() )
    expShare::sendJSON( array( 'ok' => false, 'error' => 'origin' ), 403 );

$http = eZHTTPTool::instance();
$token = $http->hasPostVariable( 'token' ) ? $http->postVariable( 'token' ) : '';
$path = $http->hasPostVariable( 'path' ) ? (string)$http->postVariable( 'path' ) : '';
$serviceID = $http->hasPostVariable( 'service' ) ? (string)$http->postVariable( 'service' ) : '';
$confirmed = $http->hasPostVariable( 'confirm' ) && $http->postVariable( 'confirm' ) === '1';

if ( !expShare::checkToken( $token ) )
    expShare::sendJSON( array( 'ok' => false, 'error' => 'token' ), 403 );
if ( !$confirmed )
    expShare::sendJSON( array( 'ok' => false, 'error' => 'confirm' ), 400 );
$services = expShare::pastebinServices();
if ( !isset( $services[$serviceID] ) )
    expShare::sendJSON( array( 'ok' => false, 'error' => 'service' ), 400 );
if ( !expSharePage::isSafePath( $path ) )
    expShare::sendJSON( array( 'ok' => false, 'error' => 'path' ), 400 );
if ( !expShare::allowPaste() )
    expShare::sendJSON( array( 'ok' => false, 'error' => 'rate' ), 429 );

$page = expSharePage::fetch( $path );
if ( !$page || $page->title === '' )
    expShare::sendJSON( array( 'ok' => false, 'error' => 'page' ), 400 );

$text = $page->markdown( (int)expShare::setting( 'PastebinSettings', 'MaxBytes', 65536 ) );
$result = expSharePastebin::post( $services[$serviceID], $page->title, $text );
if ( !$result['ok'] )
{
    eZDebug::writeWarning( 'Pastebin ' . $serviceID . ' failed: ' . $result['error'], 'exp_share' );
    expShare::sendJSON( array( 'ok' => false, 'error' => 'service' ), 502 );
}
eZLog::write( 'paste ' . $serviceID . ' ' . $path . ' -> ' . $result['url'], 'exp_share.log' );
expShare::sendJSON( array( 'ok' => true, 'url' => $result['url'], 'removal' => $result['removal'], 'service' => $services[$serviceID]['Name'] ) );
