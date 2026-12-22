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
	'MCP_KARMA'							=> 'Karma',
	'MCP_KARMA_USER'					=> 'Resumen',
	'MCP_KARMA_USER_DETAILS'			=> 'Datos del usuario',

	'VINNY_KARMA_MCP_RESET'				=> 'Reiniciar',
	'VINNY_KARMA_MCP_RESET_RECEIVED'	=> 'Reiniciar el karma recibido',
	'VINNY_KARMA_MCP_RESET_CAST'		=> 'Reiniciar el karma otorgado',
	'VINNY_KARMA_MCP_RESET_ACTIONS'			=> 'Reiniciar acciones',
	'VINNY_KARMA_MCP_RESET_ACTIONS_EXPLAIN'	=> 'Puede reiniciar el karma recibido o otorgado por este usuario. Estas acciones son irreversibles y modificarán los registros del historial de votos.',
	'VINNY_KARMA_MCP_RESET_RECEIVED_EXPLAIN' => 'Eliminar todos los votos emitidos por otros usuarios en los mensajes escritos por este usuario, reiniciando así la puntuación en dichos mensajes.',
	'VINNY_KARMA_MCP_RESET_CAST_EXPLAIN'	=> 'Eliminar todos los votos emitidos por este usuario en los mensajes escritos por otros usuarios.',
	'VINNY_KARMA_MCP_ADJUST_BALANCE'	=> 'Ajustar saldo de karma',
	'VINNY_KARMA_MCP_ADJUST_BALANCE_EXPLAIN' => 'Puede sumar o restar puntos manualmente al saldo total de karma del usuario. Esto modificará directamente su puntuación de perfil.',
	'VINNY_KARMA_MCP_ADJUST_AMOUNT'		=> 'Cantidad de ajuste',
	'VINNY_KARMA_MCP_ADJUST_AMOUNT_EXP'	=> 'Utilice números negativos para restar (p. ej., -5) o positivos para sumar (p. ej., 10).',
	'VINNY_KARMA_MCP_REASON'			=> 'Motivo de la moderación',
	'VINNY_KARMA_MCP_REASON_EXP'		=> 'Indique un motivo para la entrada del registro.',
	'VINNY_KARMA_MCP_VOTER'				=> 'Votante',
	'VINNY_KARMA_MCP_POST_AUTHOR'		=> 'Autor',
	'VINNY_KARMA_MCP_POST_ID'			=> 'Mensaje',
	'VINNY_KARMA_MCP_DIRECTION'			=> 'Voto',
	'VINNY_KARMA_MCP_TOTAL_VOTES'		=> 'Total de votos: %d',

	'VINNY_KARMA_MCP_CONFIRM_RESET_RECEIVED'	=> '¿Está seguro de que desea reiniciar todo el karma recibido por %s? Esto eliminará todos los registros de votos de sus mensajes y recalculará su puntuación total de karma.',
	'VINNY_KARMA_MCP_CONFIRM_RESET_CAST'		=> '¿Está seguro de que desea reiniciar todo el karma emitido por %s? Esto eliminará todos los votos que este usuario haya emitido en otros mensajes.',
	'VINNY_KARMA_MCP_CONFIRM_ADJUST'			=> '¿Está seguro de que desea ajustar el saldo de karma de %s en %d puntos?',

	'VINNY_KARMA_MCP_RESET_RECEIVED_SUCCESS'	=> 'Se ha reiniciado correctamente todo el karma recibido de %s.',
	'VINNY_KARMA_MCP_RESET_CAST_SUCCESS'		=> 'Se ha reiniciado correctamente todo el karma otorgado de %s.',
	'VINNY_KARMA_MCP_ADJUST_SUCCESS'			=> 'Se ha ajustado correctamente el saldo de karma de %s en %d puntos.',
	'VINNY_KARMA_MCP_ADJUST_REQUIRED'			=> 'Es necesario indicar tanto la cantidad de ajuste (distinta de cero) como el motivo de la moderación.',
));
