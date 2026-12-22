<?php
/**
*
* Karma System extension for the phpBB Forum Software package.
*
* @copyright (c) _Vinny_ <https://github.com/vinny>
* @license GNU General Public License, version 2 (GPL-2.0)
*
*/

namespace vinny\karma\event;

use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
* phpBB Karma Extension Event Listener
*/
class listener implements EventSubscriberInterface
{
	/** @var \phpbb\auth\auth */
	protected $auth;

	/** @var \phpbb\controller\helper */
	protected $helper;

	/** @var \phpbb\db\driver\driver_interface */
	protected $db;

	/** @var \phpbb\template\template */
	protected $template;

	/** @var \phpbb\user */
	protected $user;

	/** @var \phpbb\language\language */
	protected $language;

	/** @var \phpbb\notification\manager */
	protected $notification_manager;

	/** @var \phpbb\config\config */
	protected $config;

	/** @var string */
	protected $root_path;

	/** @var string */
	protected $php_ext;

	/** @var string */
	protected $table_prefix;

	/** @var array|null */
	protected $user_votes = null;

	/** @var array|null */
	protected $excluded_forums = null;

	/**
	* Constructor
	*
	* @param \phpbb\auth\auth $auth
	* @param \phpbb\controller\helper $helper
	* @param \phpbb\db\driver\driver_interface $db
	* @param \phpbb\template\template $template
	* @param \phpbb\user $user
	* @param \phpbb\language\language $language
	* @param \phpbb\notification\manager $notification_manager
	* @param \phpbb\config\config $config
	* @param string $root_path
	* @param string $php_ext
	* @param string $table_prefix
	*/
	public function __construct(
		\phpbb\auth\auth $auth,
		\phpbb\controller\helper $helper,
		\phpbb\db\driver\driver_interface $db,
		\phpbb\template\template $template,
		\phpbb\user $user,
		\phpbb\language\language $language,
		\phpbb\notification\manager $notification_manager,
		\phpbb\config\config $config,
		$root_path,
		$php_ext,
		$table_prefix
	)
	{
		$this->auth = $auth;
		$this->helper = $helper;
		$this->db = $db;
		$this->template = $template;
		$this->user = $user;
		$this->language = $language;
		$this->notification_manager = $notification_manager;
		$this->config = $config;
		$this->root_path = $root_path;
		$this->php_ext = $php_ext;
		$this->table_prefix = $table_prefix;
	}

	/**
	* Subscribed events
	*
	* @return array
	*/
	public static function getSubscribedEvents()
	{
		return array(
			'core.user_setup'									=> 'user_setup',
			'core.permissions'									=> 'add_permissions',
			'core.viewtopic_post_rowset_data'					=> 'viewtopic_post_rowset_data',
			'core.viewtopic_cache_user_data'					=> 'viewtopic_cache_user_data',
			'core.viewtopic_modify_post_row'					=> 'viewtopic_modify_post_row',
			'core.memberlist_view_profile'						=> 'memberlist_view_profile',
			'core.page_header'									=> 'page_header',
			'core.modify_mcp_modules_display_option'			=> 'modify_mcp_modules_display_option',
			'core.get_logs_modify_type'							=> 'get_logs_modify_type',
			'core.delete_user_before'							=> 'delete_user_before',
			'core.delete_posts_after'							=> 'delete_posts_after',
			'core.mcp_change_poster_after'						=> 'change_poster_after',
			'core.delete_forum_content_before_query'			=> 'delete_forum_content',
			'core.index_modify_page_title'						=> 'index_modify_page_title',
			'core.ucp_pm_view_message'							=> 'ucp_pm_view_message',
		);
	}

	/**
	* Load language files
	*
	* @param \phpbb\event\data $event
	*/
	public function user_setup($event)
	{
		$lang_set_ext = $event['lang_set_ext'];
		$lang_set_ext[] = array(
			'ext_name' => 'vinny/karma',
			'lang_set' => 'karma',
		);
		$event['lang_set_ext'] = $lang_set_ext;
	}

	/**
	* Register permissions
	*
	* @param \phpbb\event\data $event
	*/
	public function add_permissions($event)
	{
		$this->language->add_lang('permissions_karma', 'vinny/karma');

		$categories = $event['categories'];
		$categories['karma_system'] = 'ACL_CAT_KARMA_SYSTEM';
		$event['categories'] = $categories;

		$permissions = $event['permissions'];

		$permissions['u_karma_view'] = array('lang' => 'ACL_U_KARMA_VIEW', 'cat' => 'karma_system');
		$permissions['u_karma_vote'] = array('lang' => 'ACL_U_KARMA_VOTE', 'cat' => 'karma_system');
		$permissions['u_karma_ranking'] = array('lang' => 'ACL_U_KARMA_RANKING', 'cat' => 'karma_system');
		$permissions['m_karma_manage'] = array('lang' => 'ACL_M_KARMA_MANAGE', 'cat' => 'karma_system');

		$event['permissions'] = $permissions;
	}

	/**
	* Inject Karma URLs and data into viewtopic post rows
	*
	* @param \phpbb\event\data $event
	*/
	public function viewtopic_modify_post_row($event)
	{
		$row = $event['row'];
		$post_row = $event['post_row'];
		$topic_id = (int) $row['topic_id'];
		$post_id = (int) $row['post_id'];

		$poster_id = isset($row['poster_id']) ? (int) $row['poster_id'] : (isset($row['user_id']) ? (int) $row['user_id'] : (isset($event['user_poster_data']['user_id']) ? (int) $event['user_poster_data']['user_id'] : ANONYMOUS));

		$forum_id = isset($row['forum_id']) ? (int) $row['forum_id'] : 0;

		$enabled = isset($this->config['vinny_karma_enabled']) ? (bool) $this->config['vinny_karma_enabled'] : false;

		if ($this->excluded_forums === null)
		{
			$raw_excluded = isset($this->config['vinny_karma_excluded_forums']) ? (string) $this->config['vinny_karma_excluded_forums'] : '';
			$this->excluded_forums = ($raw_excluded !== '') ? array_flip(array_map('intval', explode(',', $raw_excluded))) : array();
		}

		$is_excluded = isset($this->excluded_forums[$forum_id]);

		// Keep track of permissions
		$can_view = $enabled && !$is_excluded && $this->auth->acl_get('u_karma_view');
		$can_vote = $enabled && !$is_excluded && $this->auth->acl_get('u_karma_vote');

		// Assign global template variable for script/stylesheet inclusion checks
		static $global_assigned = false;
		if (!$global_assigned)
		{
			$this->template->assign_vars(array(
				'S_VIEWTOPIC_KARMA' => $can_view,
				'S_KARMA_ENABLE_DOWNVOTE' => isset($this->config['vinny_karma_enable_downvote']) ? (bool) $this->config['vinny_karma_enable_downvote'] : true,
				'L_KARMA_UPVOTE' => $this->language->lang('KARMA_UPVOTE'),
				'L_KARMA_DOWNVOTE' => $this->language->lang('KARMA_DOWNVOTE'),
				'L_KARMA_ALREADY_VOTED_UP' => $this->language->lang('KARMA_ALREADY_VOTED_UP'),
				'L_KARMA_ALREADY_VOTED_DOWN' => $this->language->lang('KARMA_ALREADY_VOTED_DOWN'),
				'L_KARMA_ERROR_VOTE_FAILED' => $this->language->lang('KARMA_ERROR_VOTE_FAILED'),
			));
			$global_assigned = true;
		}

		$post_karma = isset($row['post_karma']) ? (int) $row['post_karma'] : 0;

		$is_registered = ($this->user->data['is_registered'] && $this->user->data['user_id'] != ANONYMOUS);
		$is_own_post = ($poster_id === (int) $this->user->data['user_id']);

		// Initialize and cache topic votes for the current user
		if ($this->user_votes === null)
		{
			$this->user_votes = array();
			if ($is_registered)
			{
				$sql = 'SELECT v.post_id, v.vote_direction
					FROM ' . $this->table_prefix . 'vinny_karma_votes v
					INNER JOIN ' . POSTS_TABLE . ' p ON (v.post_id = p.post_id)
					WHERE v.user_id = ' . (int) $this->user->data['user_id'] . '
						AND p.topic_id = ' . (int) $topic_id;
				$result = $this->db->sql_query($sql);
				while ($vote = $this->db->sql_fetchrow($result))
				{
					$this->user_votes[(int) $vote['post_id']] = (int) $vote['vote_direction'];
				}
				$this->db->sql_freeresult($result);
			}
		}

		$vote_direction = isset($this->user_votes[$post_id]) ? $this->user_votes[$post_id] : 0;

		$user_poster_data = $event['user_poster_data'];
		$user_karma = isset($user_poster_data['user_karma']) ? (int) $user_poster_data['user_karma'] : 0;

		$can_manage_karma = $this->auth->acl_get('m_karma_manage');

		$karma_row_data = array(
			'S_KARMA_VIEW' => $can_view,
			'S_KARMA_VOTE' => $can_vote && $is_registered && !$is_own_post,
			'S_IS_OWN_POST' => $is_own_post,
			'POST_KARMA' => $post_karma,
			'POSTER_KARMA' => $user_karma,
			'S_SHOW_KARMA' => $can_view,
			'S_VOTED_UP' => ($vote_direction === 1),
			'S_VOTED_DOWN' => ($vote_direction === -1),
			'U_UPVOTE_API' => $this->helper->route('vinny_karma_vote_api', array('post_id' => $post_id, 'type' => 'up', 'hash' => generate_link_hash('vinny_karma'))),
			'U_DOWNVOTE_API' => $this->helper->route('vinny_karma_vote_api', array('post_id' => $post_id, 'type' => 'down', 'hash' => generate_link_hash('vinny_karma'))),
			'S_CAN_MANAGE_KARMA' => $can_manage_karma,
			'U_RESET_POST_KARMA' => $can_manage_karma ? $this->helper->route('vinny_karma_reset_post', array('post_id' => $post_id, 'hash' => generate_link_hash('vinny_karma'))) : '',
		);

		$event['post_row'] = array_merge($post_row, $karma_row_data);
	}

	/**
	* Inject user global karma into memberlist user profile page
	*
	* @param \phpbb\event\data $event
	*/
	public function memberlist_view_profile($event)
	{
		$member = $event['member'];
		$user_id = (int) $member['user_id'];
		$user_karma = isset($member['user_karma']) ? (int) $member['user_karma'] : 0;

		$enabled = isset($this->config['vinny_karma_enabled']) ? (bool) $this->config['vinny_karma_enabled'] : false;
		$can_view = $enabled && $this->auth->acl_get('u_karma_view');
		$can_manage = $enabled && $this->auth->acl_get('m_karma_manage');

		$this->template->assign_vars(array(
			'USER_KARMA'			=> $user_karma,
			'S_SHOW_KARMA'			=> $can_view,
			'S_CAN_MANAGE_KARMA'	=> $can_manage,
			'U_MCP_KARMA_MANAGE'	=> $can_manage ? append_sid($this->root_path . 'mcp.' . $this->php_ext, 'i=-vinny-karma-mcp-main_module&amp;mode=karma_user_details&amp;u=' . $user_id) : '',
		));
	}

	/**
	* Inject author karma in PM view message
	*
	* @param \phpbb\event\data $event
	*/
	public function ucp_pm_view_message($event)
	{
		$enabled = isset($this->config['vinny_karma_enabled']) ? (bool) $this->config['vinny_karma_enabled'] : false;
		if ($enabled && $this->auth->acl_get('u_karma_view'))
		{
			$user_info = isset($event['user_info']) ? $event['user_info'] : array();
			$msg_data = isset($event['msg_data']) ? $event['msg_data'] : array();

			$author_id = isset($user_info['user_id']) ? (int) $user_info['user_id'] : (isset($msg_data['author_id']) ? (int) $msg_data['author_id'] : 0);

			if ($author_id && $author_id != ANONYMOUS)
			{
				$author_karma = isset($user_info['user_karma']) ? (int) $user_info['user_karma'] : 0;
				if (!isset($user_info['user_karma']))
				{
					$sql = 'SELECT user_karma
						FROM ' . USERS_TABLE . '
						WHERE user_id = ' . (int) $author_id;
					$result = $this->db->sql_query($sql);
					$author_karma = (int) $this->db->sql_fetchfield('user_karma');
					$this->db->sql_freeresult($result);
				}

				$this->template->assign_vars(array(
					'AUTHOR_KARMA'    => $author_karma,
					'S_SHOW_PM_KARMA' => ($author_karma != 0),
				));
			}
		}
	}

	/**
	* Cache post karma in viewtopic rowset
	*
	* @param \phpbb\event\data $event
	*/
	public function viewtopic_post_rowset_data($event)
	{
		$row = $event['row'];
		$rowset_data = $event['rowset_data'];

		$rowset_data['post_karma'] = isset($row['post_karma']) ? (int) $row['post_karma'] : 0;

		$event['rowset_data'] = $rowset_data;
	}

	/**
	* Cache user karma in viewtopic user cache
	*
	* @param \phpbb\event\data $event
	*/
	public function viewtopic_cache_user_data($event)
	{
		$row = $event['row'];
		$user_cache_data = $event['user_cache_data'];

		$user_cache_data['user_karma'] = isset($row['user_karma']) ? (int) $row['user_karma'] : 0;

		$event['user_cache_data'] = $user_cache_data;
	}

	/**
	* Hook to add navbar variables
	*
	* @param \phpbb\event\data $event
	*/
	public function page_header($event)
	{
		$enabled = isset($this->config['vinny_karma_enabled']) ? (bool) $this->config['vinny_karma_enabled'] : false;
		if ($enabled)
		{
			$this->template->assign_vars(array(
				'S_ALLOW_KARMA_RANKING'	=> $this->auth->acl_get('u_karma_ranking'),
				'U_KARMA_RANKING'		=> $this->helper->route('vinny_karma_ranking'),
			));
		}
	}

	/**
	* Toggle display of the karma_user_details tab based on user selection
	*
	* @param \phpbb\event\data $event
	*/
	public function modify_mcp_modules_display_option($event)
	{
		$user_id = (int) $event['user_id'];
		$username = $event['username'];
		$module = $event['module'];

		if (!$user_id && $username === '')
		{
			$module->set_display('\vinny\karma\mcp\main_module', 'karma_user_details', false);
		}
	}

	/**
	* Include global moderator actions in MCP front page log listing for karma moderators
	*
	* @param \phpbb\event\data $event
	*/
	public function get_logs_modify_type($event)
	{
		$forum_id = $event['forum_id'];

		if ($event['mode'] === 'mod' && !$event['topic_id'] && is_array($forum_id) && count($forum_id) > 1 && !in_array(0, $forum_id))
		{
			if ($this->auth->acl_get('m_karma_manage') || $this->auth->acl_get('a_'))
			{
				$forum_id[] = 0;
				$event['forum_id'] = $forum_id;
				$event['sql_additional'] = 'AND ' . $this->db->sql_in_set('l.forum_id', array_map('intval', $forum_id));
			}
		}
	}

	/**
	* Clean up karma data when a user is deleted
	*
	* @param \phpbb\event\data $event
	*/
	public function delete_user_before($event)
	{
		$user_ids = $event['user_ids'];
		if (!empty($user_ids))
		{
			$user_ids = array_map('intval', $user_ids);

			$this->db->sql_transaction('begin');

			// Collect vote_ids and affected post_ids for votes cast by these users
			$vote_ids = array();
			$affected_post_ids = array();

			$sql = 'SELECT vote_id, post_id
				FROM ' . $this->table_prefix . 'vinny_karma_votes
				WHERE ' . $this->db->sql_in_set('user_id', $user_ids);
			$result = $this->db->sql_query($sql);
			while ($v_row = $this->db->sql_fetchrow($result))
			{
				$vote_ids[] = (int) $v_row['vote_id'];
				$affected_post_ids[] = (int) $v_row['post_id'];
			}
			$this->db->sql_freeresult($result);
			$affected_post_ids = array_values(array_unique($affected_post_ids));

			// Collect vote_ids received on posts authored by these users
			$sql = 'SELECT v.vote_id
				FROM ' . $this->table_prefix . 'vinny_karma_votes v
				INNER JOIN ' . POSTS_TABLE . ' p ON v.post_id = p.post_id
				WHERE ' . $this->db->sql_in_set('p.poster_id', $user_ids);
			$result = $this->db->sql_query($sql);
			while ($v_row = $this->db->sql_fetchrow($result))
			{
				$vote_ids[] = (int) $v_row['vote_id'];
			}
			$this->db->sql_freeresult($result);

			// Collect affected author_ids before deleting votes
			$affected_author_ids = array();
			if (!empty($affected_post_ids))
			{
				$sql = 'SELECT DISTINCT poster_id
					FROM ' . POSTS_TABLE . '
					WHERE ' . $this->db->sql_in_set('post_id', $affected_post_ids);
				$result = $this->db->sql_query($sql);
				while ($a_row = $this->db->sql_fetchrow($result))
				{
					$affected_author_ids[] = (int) $a_row['poster_id'];
				}
				$this->db->sql_freeresult($result);
			}

			$vote_ids = array_values(array_unique($vote_ids));
			if (!empty($vote_ids))
			{
				$this->notification_manager->delete_notifications('vinny.karma.notification.type.karma_vote', $vote_ids);
			}

			// Delete all votes cast by these users
			$sql = 'DELETE FROM ' . $this->table_prefix . 'vinny_karma_votes
				WHERE ' . $this->db->sql_in_set('user_id', $user_ids);
			$this->db->sql_query($sql);

			// Delete all votes received on posts authored by these users
			$sql = 'DELETE FROM ' . $this->table_prefix . 'vinny_karma_votes
				WHERE post_id IN (
					SELECT post_id
					FROM ' . POSTS_TABLE . '
					WHERE ' . $this->db->sql_in_set('poster_id', $user_ids) . '
				)';
			$this->db->sql_query($sql);

			// Reset post_karma to 0 on posts authored by these users
			$sql = 'UPDATE ' . POSTS_TABLE . '
				SET post_karma = 0
				WHERE ' . $this->db->sql_in_set('poster_id', $user_ids);
			$this->db->sql_query($sql);

			// Recalculate post_karma only for affected posts
			if (!empty($affected_post_ids))
			{
				$sql = 'UPDATE ' . POSTS_TABLE . '
					SET post_karma = (
						SELECT COALESCE(SUM(vote_direction), 0)
						FROM ' . $this->table_prefix . 'vinny_karma_votes
						WHERE post_id = ' . POSTS_TABLE . '.post_id
					)
					WHERE ' . $this->db->sql_in_set('post_id', $affected_post_ids);
				$this->db->sql_query($sql);
			}

			// Recalculate user_karma only for affected authors
			if (!empty($affected_author_ids))
			{
				$affected_author_ids = array_filter($affected_author_ids, function($id) use ($user_ids) {
					return $id && $id != ANONYMOUS && !in_array($id, $user_ids);
				});

				if (!empty($affected_author_ids))
				{
					$sql = 'UPDATE ' . USERS_TABLE . '
						SET user_karma = user_karma_adjustment + (
							SELECT COALESCE(SUM(post_karma), 0)
							FROM ' . POSTS_TABLE . '
							WHERE poster_id = ' . USERS_TABLE . '.user_id
						)
						WHERE ' . $this->db->sql_in_set('user_id', $affected_author_ids);
					$this->db->sql_query($sql);
				}
			}

			$this->db->sql_transaction('commit');
		}
	}

	/**
	* Clean up karma votes and update user scores when posts are deleted
	*
	* @param \phpbb\event\data $event
	*/
	public function delete_posts_after($event)
	{
		$post_ids = $event['post_ids'];
		$poster_ids = $event['poster_ids'];

		if (!empty($post_ids))
		{
			$post_ids = array_map('intval', $post_ids);

			// Find and delete notifications for all votes of these posts
			$sql = 'SELECT vote_id
				FROM ' . $this->table_prefix . 'vinny_karma_votes
				WHERE ' . $this->db->sql_in_set('post_id', $post_ids);
			$result = $this->db->sql_query($sql);
			$vote_ids = array();
			while ($v_row = $this->db->sql_fetchrow($result))
			{
				$vote_ids[] = (int) $v_row['vote_id'];
			}
			$this->db->sql_freeresult($result);

			if (!empty($vote_ids))
			{
				$this->notification_manager->delete_notifications('vinny.karma.notification.type.karma_vote', $vote_ids);
			}

			// Delete all votes for these posts
			$sql = 'DELETE FROM ' . $this->table_prefix . 'vinny_karma_votes
				WHERE ' . $this->db->sql_in_set('post_id', $post_ids);
			$this->db->sql_query($sql);
		}

		if (!empty($poster_ids))
		{
			$this->resync_users($poster_ids);
		}
	}

	/**
	* Recalculate karma scores for both old and new authors when a post's poster is changed
	*
	* @param \phpbb\event\data $event
	*/
	public function change_poster_after($event)
	{
		$this->resync_users(array(
			(int) $event['post_info']['poster_id'],
			(int) $event['userdata']['user_id'],
		));
	}

	/**
	* Clean up karma votes, notifications, and scores before forum content is deleted
	*
	* @param \phpbb\event\data $event
	*/
	public function delete_forum_content($event)
	{
		$forum_id = (int) $event['forum_id'];

		$vote_ids = $poster_ids = array();
		$sql = 'SELECT v.vote_id, p.poster_id
			FROM ' . $this->table_prefix . 'vinny_karma_votes v
			INNER JOIN ' . POSTS_TABLE . ' p ON (v.post_id = p.post_id)
			WHERE p.forum_id = ' . (int) $forum_id;
		$result = $this->db->sql_query($sql);
		while ($row = $this->db->sql_fetchrow($result))
		{
			$vote_ids[] = (int) $row['vote_id'];
			$poster_ids[] = (int) $row['poster_id'];
		}
		$this->db->sql_freeresult($result);

		if (empty($vote_ids))
		{
			return;
		}

		$this->notification_manager->delete_notifications('vinny.karma.notification.type.karma_vote', $vote_ids);

		$sql = 'DELETE FROM ' . $this->table_prefix . 'vinny_karma_votes
			WHERE ' . $this->db->sql_in_set('vote_id', $vote_ids);
		$this->db->sql_query($sql);

		$sql = 'UPDATE ' . POSTS_TABLE . '
			SET post_karma = 0
			WHERE forum_id = ' . (int) $forum_id;
		$this->db->sql_query($sql);

		$this->resync_users($poster_ids);
	}

	/**
	* Recalculate user_karma for the given user IDs
	*
	* @param array $user_ids
	*/
	protected function resync_users(array $user_ids)
	{
		$user_ids = array_diff(array_unique(array_map('intval', $user_ids)), array(0, ANONYMOUS));

		if (empty($user_ids))
		{
			return;
		}

		$sql = 'UPDATE ' . USERS_TABLE . '
			SET user_karma = user_karma_adjustment + (
				SELECT COALESCE(SUM(post_karma), 0)
				FROM ' . POSTS_TABLE . '
				WHERE poster_id = ' . USERS_TABLE . '.user_id
			)
			WHERE ' . $this->db->sql_in_set('user_id', $user_ids);
		$this->db->sql_query($sql);
	}

	/**
	* Load top 5 karma leaders on the index page
	*
	* @param \phpbb\event\data $event
	*/
	public function index_modify_page_title($event)
	{
		$enabled = isset($this->config['vinny_karma_enabled']) ? (bool) $this->config['vinny_karma_enabled'] : false;
		if ($enabled && $this->auth->acl_get('u_karma_view'))
		{
			$sql = 'SELECT user_id, username, user_colour, user_karma
				FROM ' . USERS_TABLE . '
				WHERE user_type IN (' . USER_NORMAL . ', ' . USER_FOUNDER . ')
					AND user_id <> ' . ANONYMOUS . '
					AND user_karma <> 0
				ORDER BY user_karma DESC, username_clean ASC';
			$result = $this->db->sql_query_limit($sql, 5, 0, 300);

			while ($row = $this->db->sql_fetchrow($result))
			{
				$this->template->assign_block_vars('karma_leaders', array(
					'USER_FULL'		=> get_username_string('full', $row['user_id'], $row['username'], $row['user_colour']),
					'TOTAL_KARMA'	=> (int) $row['user_karma'],
				));
			}
			$this->db->sql_freeresult($result);
		}
	}
}
