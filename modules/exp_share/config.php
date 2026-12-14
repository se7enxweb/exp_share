<?php
/**
 * exp_share/config: the pop-up's settings and translated strings for this siteaccess (GET, JSON, cacheable).
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_share
 */
if ( !expShare::isEnabled() )
    expShare::sendJSON( array( 'error' => 'disabled' ), 403 );
expShare::sendJSON( expShare::config(), 200, (int)expShare::setting( 'ShareSettings', 'ConfigMaxAge', 600 ) );
