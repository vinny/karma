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
	'KARMA'							=> 'Karma',
	'KARMA_UPVOTE'					=> 'Voto positivo',
	'KARMA_DOWNVOTE'				=> 'Voto negativo',

	'KARMA_ERROR_VOTE_FAILED'		=> 'No se ha podido procesar su voto. Por favor, inténtelo de nuevo.',
	'KARMA_ERROR_MUST_LOG_IN'		=> 'Debe haber iniciado sesión para votar.',
	'KARMA_ERROR_POST_NOT_FOUND'	=> 'No se ha encontrado la publicación solicitada.',
	'KARMA_ERROR_NO_PERMISSION'		=> 'No tiene permiso para votar.',
	'KARMA_ERROR_SELF_VOTE'			=> 'No puede votar sus propios mensajes.',
	'KARMA_ERROR_VOTE_DISABLED'		=> 'La votación está desactivada para este mensaje.',
	'KARMA_ALREADY_VOTED_UP'		=> 'Ya ha votado a favor de este mensaje.',
	'KARMA_ALREADY_VOTED_DOWN'		=> 'Ya ha votado en contra de este mensaje.',
	'KARMA_ERROR_ALREADY_VOTED'		=> 'Ya ha votado en este mensaje.',
	'KARMA_ERROR_FLOOD'				=> 'Debe esperar %d segundos antes de emitir otro voto.',

	// Notifications
	'NOTIFICATION_TYPE_KARMA_VOTE'	=> 'Alguien ha votado su mensaje',
	'NOTIFICATION_KARMA_UPVOTE'		=> '<strong>%1$s</strong> ha votado a favor de su mensaje.',
	'NOTIFICATION_KARMA_DOWNVOTE'	=> '<strong>%1$s</strong> ha votado en contra de su mensaje.',

	// Ranking
	'KARMA_RANKING'					=> 'Top Karma',
	'KARMA_POSITION'				=> '#',
	'KARMA_USER'					=> 'Nombre de usuario',
	'KARMA_TOTAL'					=> 'Karma total',
	'KARMA_RANK_GOLD'				=> '1.º puesto',
	'KARMA_RANK_SILVER'				=> '2.º puesto',
	'KARMA_RANK_BRONZE'				=> '3.º puesto',
	'KARMA_RANK_EMPTY'				=> 'No se han encontrado usuarios',

	// Mod actions
	'KARMA_SCORE_RESET'						=> 'Reiniciar puntuación de karma',
	'VINNY_KARMA_MCP_RESET_POST_CONFIRM'	=> '¿Está seguro de que desea reiniciar la puntuación de karma de este mensaje a 0?',
	'VINNY_KARMA_MCP_RESET_POST_SUCCESS'	=> 'Se ha reiniciado correctamente la puntuación de karma del mensaje #%d.',
	'VINNY_KARMA_MCP_MANAGE'				=> 'Gestionar',

	// Moderator logs
	'LOG_MCP_KARMA_RESET_RECEIVED'		=> '<strong>Se ha reiniciado el karma recibido por el usuario</strong><br />» Usuario: %s',
	'LOG_MCP_KARMA_RESET_CAST'			=> '<strong>Se han reiniciado los votos emitidos por el usuario</strong><br />» Usuario: %s',
	'LOG_MCP_KARMA_ADJUST'				=> '<strong>Se ha ajustado la puntuación de karma del usuario</strong><br />» Usuario: %1$s (Ajuste: %2$d, Motivo: %3$s)',
	'LOG_MCP_KARMA_RESET_POST'			=> '<strong>Se ha reiniciado la puntuación de karma del mensaje</strong><br />» Autor: %s',
));
