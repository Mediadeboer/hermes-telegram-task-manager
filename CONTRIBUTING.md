# Contributing

Thanks for improving this independent companion for Hermes Agent.

## Report a problem

Search existing issues first. Include the expected result, the actual result, your PHP version, and reproducible steps. State whether the problem happens in the Telegram Mini App or in the CLI.

Use only synthetic examples. Remove Telegram launch data, task contents, personal paths, and private logs.

Use [SECURITY.md](SECURITY.md) for possible vulnerabilities.

## Propose a change

Keep a change focused. Preserve the Telegram signature, bot, owner, and launch-time checks, the version check on save, and the rule that only the public directory is served.

Run the tests before opening a pull request:

    php tests/check.php

The tests use a temporary directory and a temporary signing key. They do not authenticate with Telegram.

Update the README when behavior changes. There is no promised response time or release schedule.
