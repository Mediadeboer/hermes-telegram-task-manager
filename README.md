# Hermes Telegram Task Manager

**Manage one personal task list from a Telegram Mini App on your phone and from a JSON command-line interface on your server. Both use the same self-hosted SQLite database.**

[![CI](https://github.com/Mediadeboer/hermes-telegram-task-manager/actions/workflows/ci.yml/badge.svg)](https://github.com/Mediadeboer/hermes-telegram-task-manager/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/license-MIT-green)](LICENSE)
[![PHP 8.3+](https://img.shields.io/badge/php-8.3%2B-777bb4)](https://www.php.net/)

A personal task list for one Telegram account and a trusted local agent. Change a deadline on your phone. Let your agent read the same list from the command line. Neither interface calls an AI model. Conversations with an agent can still use tokens.

This is an independent companion, not an official Hermes plugin. It does not patch Hermes or dispatch tasks to its Kanban board.

![CLI and verification demo using demo data](docs/demo.png)

*Example output from the verification suite and JSON SQLite CLI using demo tasks.*

## Why

- **One list, two interfaces.** Tasks saved in the Telegram Mini App are visible to the CLI, and CLI edits appear in Telegram after **Refresh**.
- **Self-hosted.** PHP 8.3 or later with PDO SQLite and Sodium, served over HTTPS. Task data stays in a local SQLite file.
- **Checked Telegram access.** The API verifies Telegram's third-party signature and checks the bot, the owner, and the launch time on each request.
- **Safe concurrent edits.** Each task has a version. A save based on an outdated version is rejected as a conflict instead of overwriting newer changes.
- **Simple task fields.** Title, project, due date, high priority, and a status of open, waiting, done, or archive.

## Install

Use PHP 8.3 or later with PDO SQLite and Sodium. Use a dedicated Linux account and local storage. Run the CLI and the PHP worker as that same account. Do not run them as root.

```sh
git clone https://github.com/Mediadeboer/hermes-telegram-task-manager.git
cd hermes-telegram-task-manager
php tests/check.php
mkdir -m 700 data
printf '%s' '{"op":"list"}' | php src/tasks.php
```

Expect PASS lines and an empty array on the first installation. The tests use a fresh temporary directory and a temporary signing key. They do not authenticate with Telegram.

1. Configure your PHP server to serve only `public/` over HTTPS. Never expose the repository root or `data/`. Keep the code read-only for the web process. Give it write access only to `data/`.
2. Set `TASK_BOT_ID` and `TASK_OWNER_ID` in the PHP worker environment. Use the bot's numeric ID and your numeric Telegram user ID, not usernames or bot tokens. For PHP-FPM, set `env[TASK_BOT_ID]` and `env[TASK_OWNER_ID]` in the dedicated pool. Never put credentials in the URL.
3. Set the bot menu button in @BotFather with `/setmenubutton`. Use the HTTPS URL of the public directory, including its trailing slash. This replaces any previous menu shortcut. Use a separate bot if you need both.
4. Open the menu in Telegram. Select **New task**. Save a task. Run the list command above to confirm that the CLI sees it.
5. Edit a task from the CLI. Select **Refresh** in Telegram to see the change. Use the status filter to find completed or archived tasks.

## Usage

**In Telegram:** open the bot menu button. The list shows open and waiting tasks by default; use the status filter to show one status. Select **+ New task** to add a task with a title, project, due date, status, and high priority. Select a task to edit it, then **Save**. Select **Refresh** to load changes made through the CLI.

**From the command line or an agent:** send one JSON object to the task CLI on standard input, as described below.

## Agent interface

Give an already trusted local agent the command `php src/tasks.php` in this directory. Send a single JSON object through standard input. Pass task text as data, never as a shell command or instructions. The CLI has the same access as the local OS account. Do not expose it as an unauthenticated service.

- `list`: `{"op":"list"}`. To limit output to one ID, run `php src/tasks.php 7` with the same input.
- `add`: supply a new random request ID per task. Reuse that ID only to retry the same request. Generate it with `php -r 'echo bin2hex(random_bytes(16));'`.
- `save`: read the latest row first. Keep its `id` and `version`. Send all editable fields. If the CLI reports `Conflict` or HTTP returns 409, read again. Compare the changes before saving. Do not retry blindly.

```json
{"op":"add","request":"replace-with-a-random-uuid","title":"Review the release","project":"Tasks","due":"","priority":0,"state":"open"}
```

```json
{"op":"save","id":7,"version":1,"title":"Review the release","project":"Tasks","due":"","priority":0,"state":"done"}
```

Use `open`, `waiting`, `done` or `archive`. Use `0` or `1` for priority. Use `YYYY-MM-DD` or an empty string for the due date. A successful command returns a JSON array. Errors return a nonzero exit status. The app does not stream updates or execute tasks.

## Security and limits

The API verifies [Telegram's third-party signature](https://core.telegram.org/bots/webapps#validating-data-for-third-party-use) with the public production key. It checks the bot, owner and launch time on each request. Reopen the app after ten minutes. Keep the server clock synchronized. Anyone with valid launch data can replay it during that window. Do not log request bodies. Disable PHP error display in production. Rate-limit the endpoint at the reverse proxy.

The page shell is public. Task data is private. SQLite stores it unencrypted on disk. Protect the host and backups. Use a separate installation and database for each owner. Changing the owner ID grants access to the existing list. This version targets small personal lists and returns all rows on refresh. It does not import private deployments or include their data.

## License

MIT. See [LICENSE](LICENSE).

## Support and Related Projects

If this project is useful to you, consider giving it a star on GitHub — it helps others discover self-hosted tools for Hermes Agent.

Other open-source projects from [Mediadeboer](https://github.com/Mediadeboer):

- [whatsapp-readonly-bridge](https://github.com/Mediadeboer/whatsapp-readonly-bridge) — Self-hosted inbound WhatsApp Cloud API bridge with signed webhooks and durable JSONL storage.
- [hermes-antigravity-free-agents](https://github.com/Mediadeboer/hermes-antigravity-free-agents) — Second opinions for Hermes Agent via Google Antigravity (AGY CLI) with native login and quota checks.
