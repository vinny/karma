<?php
/**
*
* Karma System extension for the phpBB Forum Software package.
*
* @copyright (c) Vinny <https://github.com/vinny>
* @license GNU General Public License, version 2 (GPL-2.0)
* @Spanish translation by andares (https://www.phpbb-es.com) (1.0.0) (12.2026)
*
*/

if (!defined('IN_PHPBB'))
{
	exit;
}

if (empty($lang) || !is_array($lang))
{
	$lang = array();
}

$lang = array_merge($lang, array(
	'ACL_CAT_KARMA_SYSTEM'		=> 'Karma',
	'ACL_U_KARMA_VIEW'			=> 'Puede ver las puntuaciones de Karma',
	'ACL_U_KARMA_VOTE'			=> 'Puede votar en mensajes',
	'ACL_U_KARMA_RANKING'		=> 'Puede ver la página de clasificación de Karma',
	'ACL_M_KARMA_MANAGE'		=> 'Puede moderar el Karma de los usuarios',
));
