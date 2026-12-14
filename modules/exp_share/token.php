<?php
/**
 * exp_share/token: the form token the pastebin endpoint asks for (GET, JSON, never cached). A page of another
 * site cannot read it (same-origin policy), so it cannot post in a visitor's name.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_share
 */
if ( !expShare::isEnabled() || !expShare::pastebinEnabled() )
    expShare::sendJSON( array( 'error' => 'disabled' ), 403 );
if ( !expShare::isSameOrigin() )
    expShare::sendJSON( array( 'error' => 'origin' ), 403 );
expShare::sendJSON( array( 'token' => expShare::token() ) );
