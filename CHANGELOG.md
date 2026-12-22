# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.0] - 2026-12-22

### Added

- "Last reply" links to the last post.
- Large numbers are abbreviated, such as `1.2K`.

### Changed

- **Breaking:** Translation keys moved to `datlechin-discussion-overview.forum.overview`. Custom translations need to be updated.
- The overview is shown after the first post instead of inside it.
- Up to 20 participants are loaded with the discussion.
- The participant count reads "3 users" instead of "Users · 3".
- "Last reply" is not shown when there are no replies.

### Fixed

- The participant avatars changed while scrolling and could include a user who only renamed the discussion.
- The participant count included authors of hidden replies, so it did not match the avatars.
- A count of one read "1 Replies".
- The overview was shown on blog articles ([#15](https://github.com/datlechin/flarum-discussion-overview/issues/15)).
- The overview was shown on first posts in a user's profile.
- Views were shown as 0 to users not allowed to see them.
- Likes were shown as 0 when Likes was not enabled.

[2.0.0]: https://github.com/datlechin/flarum-discussion-overview/compare/v2.0.0-beta.1...v2.0.0
