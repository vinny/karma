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
	'ACP_VINNY_KARMA'						=> 'Karma',
	'ACP_VINNY_KARMA_SETTINGS'				=> 'Configuración',
	'ACP_VINNY_KARMA_MAINTENANCE'			=> 'Mantenimiento',

	'VINNY_KARMA_SETTINGS_TITLE'			=> 'Configuración Karma',
	'VINNY_KARMA_SETTINGS_EXPLAIN'			=> 'Configure aquí los ajustes generales de la extensión Karma.',
	'VINNY_KARMA_MAINTENANCE_TITLE'			=> 'Mantenimiento Karma',
	'VINNY_KARMA_MAINTENANCE_EXPLAIN'		=> 'Realice tareas de mantenimiento de la base de datos, como resincronizar las puntuaciones de karma de usuarios y mensajes, restablecer las puntuaciones de los usuarios, depurar los registros y consultar el historial de auditoría de votos.',

	'KARMA_SUPPORT_STAR'					=> 'Si esta extensión le resulta útil, considere la posibilidad de marcarla como favorita en <a href="https://github.com/vinny/karma" target="_blank" rel="noopener"><i class="icon fa fa-github fa-fw" aria-hidden="true"></i>GitHub</a>.',
	'KARMA_SUPPORT_DONATE'					=> 'También puede apoyar su desarrollo con una <a href="https://ko-fi.com/vinny1" target="_blank" rel="noopener"><i class="icon fa fa-heart fa-fw" aria-hidden="true"></i>donación</a> opcional.',

	'VINNY_KARMA_ENABLED'					=> 'Habilitar Karma',
	'VINNY_KARMA_ENABLED_EXPLAIN'			=> 'Habilitar o deshabilitar de forma global la visualización de Karma, los botones de votación y los cálculos.',
	'VINNY_KARMA_ENABLE_DOWNVOTE'			=> 'Habilitar votos negativos',
	'VINNY_KARMA_ENABLE_DOWNVOTE_EXPLAIN'	=> 'Permite a los usuarios emitir votos negativos. Si se deshabilita, solo será posible votar positivamente (votos a favor), lo que fomenta la positividad de la comunidad.',
	'VINNY_KARMA_FLOOD_INTERVAL'			=> 'Intervalo de votación masiva',
	'VINNY_KARMA_FLOOD_INTERVAL_EXPLAIN'	=> 'Número de segundos que un usuario debe esperar antes de poder emitir otro voto. Establezca este valor en 0 para desactivar este límite.',
	'VINNY_KARMA_EXCLUDED_FORUMS'			=> 'Foros excluidos',
	'VINNY_KARMA_EXCLUDED_FORUMS_EXPLAIN'	=> 'Seleccione los foros en los que Karma (paneles de votación, contadores de puntuación) debe ocultarse y desactivarse por completo. Seleccione varios foros manteniendo pulsadas las teclas <samp>CTRL</samp> (o <samp>Cmd</samp> en macOS) y haciendo clic.',

	'VINNY_KARMA_SAVED'						=> 'La configuración de Karma se ha actualizado correctamente.',

	// Maintenance Actions
	'VINNY_KARMA_RESYNC'					=> 'Resincronizar puntuaciones de karma',
	'VINNY_KARMA_RESYNC_EXPLAIN'			=> 'Recalcula desde cero todas las puntuaciones de karma de mensajes y usuarios utilizando la tabla de registro de votos sin procesar (contando únicamente los votos presentes actualmente en el registro). Utilice esta opción si los contadores se desincronizan.',
	'VINNY_KARMA_RESYNC_SUCCESS'			=> 'Las puntuaciones de Karma se han resincronizado correctamente.',

	'VINNY_KARMA_RESET_USER'				=> 'Restablecer el karma y el historial del usuario',
	'VINNY_KARMA_RESET_USER_EXPLAIN'		=> 'Introduzca un nombre de usuario para restablecer su puntuación total de karma a 0 y eliminar por completo del registro todos los votos emitidos por él y recibidos en sus mensajes.',
	'VINNY_KARMA_RESET_USER_NOT_FOUND'		=> 'No se ha encontrado el nombre de usuario solicitado.',
	'VINNY_KARMA_RESET_USER_SUCCESS'		=> 'La puntuación de Karma y los registros de votos del usuario “%s” se han restablecido correctamente.',
	'VINNY_KARMA_CONFIRM_RESET'				=> '¿Desea restablecer el Karma del usuario %s?',

	'VINNY_KARMA_PRUNE'						=> 'Purgar registros de votos antiguos',
	'VINNY_KARMA_PRUNE_EXPLAIN'				=> 'Elimina los registros históricos de seguimiento de votos más antiguos que el número de días especificado (por ejemplo, si introduce 30, se eliminarán los registros de más de 30 días). Tenga en cuenta que la eliminación permite a los miembros volver a votar en mensajes cuyos registros de voto se hayan eliminado, y que, al ejecutar “Resincronizar puntuaciones de karma” posteriormente, las puntuaciones se volverán a calcular basándose únicamente en los votos restantes en el registro.',
	'VINNY_KARMA_PRUNE_SUCCESS'				=> 'Se han eliminado correctamente %d entradas de voto con más de %d días de antigüedad.',

	// Log
	'VINNY_KARMA_AUDIT_LOG'					=> 'Registro de votos',
	'VINNY_KARMA_AUDIT_VOTER'				=> 'Votante',
	'VINNY_KARMA_AUDIT_AUTHOR'				=> 'Autor',
	'VINNY_KARMA_AUDIT_POST'				=> 'ID del mensaje',
	'VINNY_KARMA_AUDIT_DIRECTION'			=> 'Voto',
	'VINNY_KARMA_AUDIT_TIME'				=> 'Fecha / hora',
	'VINNY_KARMA_AUDIT_UP'					=> 'Voto a favor',
	'VINNY_KARMA_AUDIT_DOWN'				=> 'Voto en contra',
	'VINNY_KARMA_AUDIT_POST_DELETED'		=> 'Eliminado',
	'VINNY_KARMA_AUDIT_EMPTY'				=> 'Aún no se ha registrado ningún voto en la base de datos.',

	'VINNY_KARMA_PRUNE_INVALID_DAYS'		=> 'Por favor, introduzca un número válido de días (superior a 0).',
	'VINNY_KARMA_CONFIRM_PRUNE'				=> '¿Está seguro de que desea purgar todos los registros de votos con más de %d días de antigüedad? La purga permite a los miembros afectados volver a votar en esos mensajes, y una resincronización posterior solo recontará los votos restantes. Esta acción no se puede deshacer.',

	// Admin logs
	'LOG_ACP_KARMA_RESYNC'					=> '<strong>Karma: Se han resincronizado todas las puntuaciones de karma</strong>',
	'LOG_ACP_KARMA_RESET_USER'				=> '<strong>Karma: Se han restablecido la puntuación y el historial de karma del usuario</strong><br />» %s',
	'LOG_ACP_KARMA_PRUNE'					=> '<strong>Karma: Se han purgado los registros de votos antiguos</strong><br />» Se han eliminado los registros con más de %d días de antigüedad (%d entradas eliminadas)',
));
