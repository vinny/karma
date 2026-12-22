# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.1.1] - 2026-12-22

### Changed
- Updated `README.md` installation link to point to the Releases page and updated the support badge.

### Fixed
- Added inline `(int)` casts in `delete_forum_content()` queries to clear EPV warnings.

## [1.1.0] - 2026-12-22

### Added
- Automated GitHub Release workflow that builds a clean phpBB extension package on version bump.
- Spanish (`es`) translation by andares.

### Changed
- Upgraded ESLint and Stylelint devDependencies to latest major versions and migrated to ESLint flat config.
- Removed unused `composer.lock` file.
- Replaced deprecated `user::lang()` and `user::add_lang_ext()` calls with the `\phpbb\language\language` service.

### Fixed
- Prevented duplicate karma lines in post mini-profiles when other extensions (such as Thanks for Posts) add extra `.profile-posts` elements.
- Allowed users to retract their upvote when downvotes are disabled.
- Updated karma scores, votes, and notifications when changing a post's author in MCP or deleting a forum with its posts in ACP.
- Moved the MCP adjust balance form above the reset actions so pressing Enter submits the adjustment instead of triggering a reset.
- Used `KARMA_ERROR_POST_NOT_FOUND` instead of the unloaded `NO_POST` language key when resetting karma on a deleted post.

## [1.0.0] - 2026-11-22

### Added
- Post upvote and downvote system via AJAX with live score updates and vote retraction.
- User total karma displayed in topic profiles, member profiles, and private messages.
- Karma ranking page (`/karma/ranking`) and Top 5 leaders block on the board index.
- Real-time notifications for received votes with automatic cleanup on retraction, reset, or deletion.
- ACP settings (global toggle, downvotes toggle, vote flood interval, excluded forums).
- ACP maintenance tools (resync scores, reset user karma & history, prune old vote logs, paginated vote audit log).
- MCP moderation module (user karma overview, reset received/cast karma, manual karma adjustments with logging, per-post karma reset).
- Permissions (`u_karma_view`, `u_karma_vote`, `u_karma_ranking`, `m_karma_manage`).
- English (`en`), Portuguese (`pt`), and Brazilian Portuguese (`pt_br`) translations.
