<?php
/**
*
* Karma System extension for the phpBB Forum Software package.
*
* @copyright (c) _Vinny_ <https://github.com/vinny>
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vinny\karma\mcp;

/**
* phpBB Karma Extension MCP Module class
*/
class main_module
{
	/** @var \phpbb\module\module */
	public $p_master;

	/** @var string */
	public $u_action;

	/** @var string */
	public $tpl_name;

	/** @var string */
	public $page_title;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/**
	* Constructor
	*
	* @param \phpbb\module\module $p_master
	*/
	public function __construct($p_master)
	{
		$this->p_master = $p_master;
	}

	/**
	* Execute MCP Module
	*
	* @param int $id
	* @param string $mode
	*/
	public function main($id, $mode)
	{
		global $phpbb_container;

		/** @var \phpbb\db\driver\driver_interface $db */
		$db = $phpbb_container->get('dbal.conn');
		/** @var \phpbb\request\request $request */
		$request = $phpbb_container->get('request');
		/** @var \phpbb\template\template $template */
		$template = $phpbb_container->get('template');
		/** @var \phpbb\user $user */
		$user = $phpbb_container->get('user');
		/** @var \phpbb\language\language $language */
		$language = $phpbb_container->get('language');
		/** @var \phpbb\auth\auth $auth */
		$auth = $phpbb_container->get('auth');
		/** @var \phpbb\cache\driver\driver_interface $cache */
		$cache = $phpbb_container->get('cache.driver');

		$this->root_path = $phpbb_container->getParameter('core.root_path');
		$this->php_ext = $phpbb_container->getParameter('core.php_ext');
		$table_prefix = $phpbb_container->getParameter('core.table_prefix');

		// Check moderator permission
		if (!$auth->acl_get('m_karma_manage'))
		{
			trigger_error('NOT_AUTHORISED', E_USER_WARNING);
		}

		$language->add_lang(array('karma', 'info_mcp_karma'), 'vinny/karma');

		$this->page_title = $language->lang('MCP_KARMA');

		$action = $request->variable('action', array('' => ''));

		if (is_array($action))
		{
			$action = key($action);
		}

		if ($request->is_set_post('cancel'))
		{
			$action = '';
		}

		switch ($mode)
		{
			case 'karma_user':
				$template->assign_vars(array(
					'U_FIND_USERNAME'	=> append_sid("{$this->root_path}memberlist.{$this->php_ext}", 'mode=searchuser&amp;form=mcp&amp;field=username&amp;select_single=true'),
					'U_POST_ACTION'		=> str_replace('mode=karma_user', 'mode=karma_user_details', $this->u_action),

					'L_TITLE'			=> $language->lang('MCP_KARMA'),
				));

				$this->tpl_name = 'mcp_karma_front';
			break;

			case 'karma_user_details':
				$user_id = $request->variable('u', 0);
				$username = $request->variable('username', '', true);

				$sql_where = ($user_id) ? 'user_id = ' . (int) $user_id : "username_clean = '" . $db->sql_escape(utf8_clean_string($username)) . "'";

				$sql = 'SELECT *
					FROM ' . USERS_TABLE . "
					WHERE $sql_where";
				$result = $db->sql_query($sql);
				$userrow = $db->sql_fetchrow($result);
				$db->sql_freeresult($result);

				if (!$userrow || (int) $userrow['user_id'] === ANONYMOUS)
				{
					trigger_error('NO_USER');
				}

				$user_id = (int) $userrow['user_id'];

				// Populate user id to the currently active module (this module)
				if (strpos($this->u_action, "&amp;u=$user_id") === false)
				{
					$this->p_master->adjust_url('&amp;u=' . $user_id);
					$this->u_action .= "&amp;u=$user_id";
				}

				add_form_key('mcp_karma');

				// Handle actions
				if ($action)
				{
					if (!confirm_box(true))
					{
						if (!check_form_key('mcp_karma'))
						{
							trigger_error('FORM_INVALID', E_USER_WARNING);
						}
					}

					if ($action === 'reset_received')
					{
						if (confirm_box(true))
						{
							$db->sql_transaction('begin');

							// Collect vote_ids to delete their notifications
							$sql = 'SELECT v.vote_id
								FROM ' . $table_prefix . 'vinny_karma_votes v
								INNER JOIN ' . POSTS_TABLE . ' p ON v.post_id = p.post_id
								WHERE p.poster_id = ' . (int) $user_id;
							$result = $db->sql_query($sql);
							$vote_ids = array();
							while ($v_row = $db->sql_fetchrow($result))
							{
								$vote_ids[] = (int) $v_row['vote_id'];
							}
							$db->sql_freeresult($result);

							if (!empty($vote_ids))
							{
								$notification_manager = $phpbb_container->get('notification_manager');
								$notification_manager->delete_notifications('vinny.karma.notification.type.karma_vote', $vote_ids);
							}

							// Delete votes received on posts authored by this user
							$sql = 'DELETE FROM ' . $table_prefix . 'vinny_karma_votes
								WHERE post_id IN (
									SELECT post_id
									FROM ' . POSTS_TABLE . '
									WHERE poster_id = ' . (int) $user_id . '
								)';
							$db->sql_query($sql);

							// Reset post karma score on their posts
							$sql = 'UPDATE ' . POSTS_TABLE . '
								SET post_karma = 0
								WHERE poster_id = ' . (int) $user_id;
							$db->sql_query($sql);

							// Recalculate user's total karma score (preserving manual adjustment)
							$sql = 'UPDATE ' . USERS_TABLE . '
								SET user_karma = user_karma_adjustment
								WHERE user_id = ' . (int) $user_id;
							$db->sql_query($sql);

							$db->sql_transaction('commit');

							$cache->destroy('sql', USERS_TABLE);

							// Log moderation action to Mod Log
							$phpbb_log = $phpbb_container->get('log');
							$phpbb_log->add('mod', $user->data['user_id'], $user->ip, 'LOG_MCP_KARMA_RESET_RECEIVED', time(), array(
								'forum_id' => 0,
								'topic_id' => 0,
								$userrow['username']
							));

							meta_refresh(3, $this->u_action);
							trigger_error(sprintf($language->lang('VINNY_KARMA_MCP_RESET_RECEIVED_SUCCESS'), $userrow['username']) . '<br /><br />' . sprintf($language->lang('RETURN_PAGE'), '<a href="' . $this->u_action . '">', '</a>'));
						}
						else
						{
							confirm_box(false, sprintf($language->lang('VINNY_KARMA_MCP_CONFIRM_RESET_RECEIVED'), $userrow['username']), build_hidden_fields(array(
								'action[reset_received]'	=> 1,
								'u'							=> $user_id,
							)));
						}
					}
					else if ($action === 'reset_cast')
					{
						if (confirm_box(true))
						{
							$db->sql_transaction('begin');

							// Get affected vote_ids and post_ids voted by this user
								$sql = 'SELECT vote_id, post_id
									FROM ' . $table_prefix . 'vinny_karma_votes
									WHERE user_id = ' . (int) $user_id;
								$result = $db->sql_query($sql);
								$vote_ids = array();
								$affected_post_ids = array();
								while ($v_row = $db->sql_fetchrow($result))
								{
									$vote_ids[] = (int) $v_row['vote_id'];
									$affected_post_ids[] = (int) $v_row['post_id'];
								}
								$db->sql_freeresult($result);
								$affected_post_ids = array_values(array_unique($affected_post_ids));

								// Get affected author_ids
								$affected_author_ids = array();
								if (!empty($affected_post_ids))
								{
									$sql = 'SELECT DISTINCT poster_id
										FROM ' . POSTS_TABLE . '
										WHERE ' . $db->sql_in_set('post_id', $affected_post_ids);
									$result = $db->sql_query($sql);
									while ($a_row = $db->sql_fetchrow($result))
									{
										$affected_author_ids[] = (int) $a_row['poster_id'];
									}
									$db->sql_freeresult($result);
								}

								if (!empty($vote_ids))
								{
									$notification_manager = $phpbb_container->get('notification_manager');
									$notification_manager->delete_notifications('vinny.karma.notification.type.karma_vote', $vote_ids);
								}

								// Delete votes cast by this user
								$sql = 'DELETE FROM ' . $table_prefix . 'vinny_karma_votes
									WHERE user_id = ' . (int) $user_id;
								$db->sql_query($sql);

								// Update post karma of the affected posts
								if (!empty($affected_post_ids))
								{
									$sql = 'UPDATE ' . POSTS_TABLE . '
										SET post_karma = (
											SELECT COALESCE(SUM(vote_direction), 0)
											FROM ' . $table_prefix . 'vinny_karma_votes
											WHERE post_id = ' . POSTS_TABLE . '.post_id
										)
										WHERE ' . $db->sql_in_set('post_id', $affected_post_ids);
									$db->sql_query($sql);
								}

								// Update user karma of the affected authors
								if (!empty($affected_author_ids))
								{
									$affected_author_ids = array_filter($affected_author_ids, function($id) use ($user_id) {
										return $id && $id != ANONYMOUS && $id != $user_id;
									});

									if (!empty($affected_author_ids))
									{
										$sql = 'UPDATE ' . USERS_TABLE . '
											SET user_karma = user_karma_adjustment + (
												SELECT COALESCE(SUM(post_karma), 0)
												FROM ' . POSTS_TABLE . '
												WHERE poster_id = ' . USERS_TABLE . '.user_id
											)
											WHERE ' . $db->sql_in_set('user_id', $affected_author_ids);
										$db->sql_query($sql);
									}
								}

								$db->sql_transaction('commit');

								$cache->destroy('sql', USERS_TABLE);

								// Log moderation action to Mod Log
								$phpbb_log = $phpbb_container->get('log');
								$phpbb_log->add('mod', $user->data['user_id'], $user->ip, 'LOG_MCP_KARMA_RESET_CAST', time(), array(
									'forum_id' => 0,
									'topic_id' => 0,
									$userrow['username']
								));

							meta_refresh(3, $this->u_action);
							trigger_error(sprintf($language->lang('VINNY_KARMA_MCP_RESET_CAST_SUCCESS'), $userrow['username']) . '<br /><br />' . sprintf($language->lang('RETURN_PAGE'), '<a href="' . $this->u_action . '">', '</a>'));
						}
						else
						{
							confirm_box(false, sprintf($language->lang('VINNY_KARMA_MCP_CONFIRM_RESET_CAST'), $userrow['username']), build_hidden_fields(array(
								'action[reset_cast]'	=> 1,
								'u'						=> $user_id,
							)));
						}
					}
					else if ($action === 'adjust_balance')
					{
						$adjustment = $request->variable('adjust_amount', 0);
						$reason = trim($request->variable('adjust_reason', '', true));

						if ($adjustment === 0 || $reason === '')
						{
							trigger_error($language->lang('VINNY_KARMA_MCP_ADJUST_REQUIRED'), E_USER_WARNING);
						}

						if (confirm_box(true))
						{
							$sql = 'UPDATE ' . USERS_TABLE . '
								SET user_karma = user_karma + ' . (int) $adjustment . ',
									user_karma_adjustment = user_karma_adjustment + ' . (int) $adjustment . '
								WHERE user_id = ' . (int) $user_id;
							$db->sql_query($sql);

							$cache->destroy('sql', USERS_TABLE);

							// Log moderation action to Mod Log
							$phpbb_log = $phpbb_container->get('log');
							$phpbb_log->add('mod', $user->data['user_id'], $user->ip, 'LOG_MCP_KARMA_ADJUST', time(), array(
								'forum_id' => 0,
								'topic_id' => 0,
								$userrow['username'],
								(int) $adjustment,
								utf8_encode_ucr($reason),
							));

							meta_refresh(3, $this->u_action);
							trigger_error(sprintf($language->lang('VINNY_KARMA_MCP_ADJUST_SUCCESS'), $userrow['username'], $adjustment) . '<br /><br />' . sprintf($language->lang('RETURN_PAGE'), '<a href="' . $this->u_action . '">', '</a>'));
						}
						else
						{
							confirm_box(false, sprintf($language->lang('VINNY_KARMA_MCP_CONFIRM_ADJUST'), $userrow['username'], $adjustment), build_hidden_fields(array(
								'action[adjust_balance]'	=> 1,
								'adjust_amount'				=> $adjustment,
								'adjust_reason'				=> $reason,
								'u'							=> $user_id,
							)));
						}
					}
				}

				if (!function_exists('phpbb_get_user_avatar'))
				{
					include($this->root_path . 'includes/functions_display.' . $this->php_ext);
				}
				$avatar_img = phpbb_get_user_avatar($userrow);

				// Build query filter
				$where_sql = ' WHERE (v.user_id = ' . (int) $user_id . ' OR p.poster_id = ' . (int) $user_id . ')';

				// Count total votes matching the criteria
				$sql = 'SELECT COUNT(v.vote_id) as total_votes
					FROM ' . $table_prefix . 'vinny_karma_votes v
					LEFT JOIN ' . POSTS_TABLE . ' p ON v.post_id = p.post_id' . $where_sql;
				$result = $db->sql_query($sql);
				$total_votes = (int) $db->sql_fetchfield('total_votes');
				$db->sql_freeresult($result);

				// Handle pagination
				$start = $request->variable('start', 0);
				$limit = 20;

				// Fetch votes
				$sql = 'SELECT v.vote_id, v.vote_direction, v.vote_time, v.post_id,
						u1.user_id as voter_id, u1.username as voter_username, u1.user_colour as voter_colour,
						u2.user_id as author_id, u2.username as author_username, u2.user_colour as author_colour,
						p.topic_id
					FROM ' . $table_prefix . 'vinny_karma_votes v
					LEFT JOIN ' . POSTS_TABLE . ' p ON v.post_id = p.post_id
					LEFT JOIN ' . USERS_TABLE . ' u1 ON v.user_id = u1.user_id
					LEFT JOIN ' . USERS_TABLE . ' u2 ON p.poster_id = u2.user_id' . $where_sql . '
					ORDER BY v.vote_time DESC';
				$result = $db->sql_query_limit($sql, $limit, $start);

				while ($row = $db->sql_fetchrow($result))
				{
					$voter_link = $row['voter_id'] ? get_username_string('full', $row['voter_id'], $row['voter_username'], $row['voter_colour']) : $language->lang('GUEST');
					$author_link = $row['author_id'] ? get_username_string('full', $row['author_id'], $row['author_username'], $row['author_colour']) : $language->lang('GUEST');

					$post_url = '';
					if ($row['post_id'] && $row['topic_id'])
					{
						$post_url = append_sid($this->root_path . 'viewtopic.' . $this->php_ext, 'p=' . (int) $row['post_id']) . '#p' . (int) $row['post_id'];
					}

					$template->assign_block_vars('votes', array(
						'VOTER'			=> $voter_link,
						'AUTHOR'		=> $author_link,
						'POST_URL'		=> $post_url,
						'POST_ID'		=> $row['post_id'],
						'DIRECTION'		=> $row['vote_direction'],
						'DATE'			=> $user->format_date($row['vote_time']),
					));
				}
				$db->sql_freeresult($result);

				// Generate Pagination
				$base_url = $this->u_action;
				$pagination = $phpbb_container->get('pagination');
				$pagination->generate_template_pagination($base_url, 'pagination', 'start', $total_votes, $limit, $start);

				$template->assign_vars(array(
					'U_POST_ACTION'		=> $this->u_action,

					'L_TITLE'			=> $language->lang('MCP_KARMA_USER_DETAILS'),

					'TOTAL_REPORTS'		=> $language->lang('VINNY_KARMA_MCP_TOTAL_VOTES', $total_votes),

					'USER_KARMA'		=> (int) $userrow['user_karma'],

					'USERNAME_FULL'		=> get_username_string('full', $userrow['user_id'], $userrow['username'], $userrow['user_colour']),

					'AVATAR_IMG'		=> $avatar_img,
				));

				$this->tpl_name = 'mcp_karma_user';
			break;
		}
	}
}
