<?php
/**
 * exp_share module: the share pop-up's configuration, its form token and the pastebin endpoint.
 * The three views need no policy (site.ini [RoleSettings] PolicyOmitList[]), so anonymous visitors use them.
 *
 * @copyright Copyright (C) 7x (se7enx.com). All rights reserved.
 * @license GNU General Public License v2.0 (or any later version)
 * @package exp_share
 */
$Module = array( 'name' => 'exp_share', 'variable_params' => false );

$ViewList = array();
$ViewList['config'] = array( 'script' => 'config.php', 'params' => array() );
$ViewList['token'] = array( 'script' => 'token.php', 'params' => array() );
$ViewList['paste'] = array( 'script' => 'paste.php', 'params' => array() );

$FunctionList = array();
