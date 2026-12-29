# Security

## Report a suspected vulnerability

Do not publish Telegram launch data, task contents, signing material, or a working exploit in a public issue.

Use GitHub's private vulnerability reporting if the repository offers a "Report a vulnerability" option on its Security page. This document does not claim that private reporting is enabled. If it is unavailable, open a public issue that asks for a private reporting channel without including sensitive details. Wait for that channel before sending details.

Provide a minimal synthetic reproduction and state the affected commit and your PHP version.

## Boundaries

The API verifies Telegram's third-party signature and checks the bot, the owner, and the launch time on each request. Anyone with valid launch data can replay it during the ten-minute window. The page shell is public; task data is private. SQLite stores task data unencrypted on disk. The CLI has the same access as the local operating-system account and must not be exposed as an unauthenticated service.

See the "Security and limits" section of [README.md](README.md) for deployment guidance. No security certification, support lifetime, or response-time guarantee is claimed.
