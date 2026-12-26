# Changelog

All notable changes to `betteruptime-laravel` will be documented in this file.

# 1.2.0 - unreleased

- Security: a failed ping no longer puts the heartbeat URL, which is a secret, in the console output or the log. Only the status code or exception class is recorded; the response body is no longer shown.
- Bugfix: connection errors and timeouts are caught, so the command fails cleanly instead of throwing.
- Feature: each try times out after 10 seconds (`BETTER_UPTIME_HEARTBEAT_TIMEOUT`), instead of the 30 second default.

# 1.1.3 - 2026-09-05

- Bugfix: skip registering the heartbeat schedule when `heartbeat.url` is blank, instead of scheduling a ping that fails every run with "No uptime URL specified."

# 1.1.2 - 2024-07-15

- Feature: add Laravel 11 compatibility

# 1.1.1 - 2023-04-10

- Feature: add Laravel 10 compatibility

# 1.1.0 - 2022-04-15

- Feature: add retry handling for heartbeat monitors

# 1.0.5 - 2022-02-10

- Feature: add Laravel 9 compatibility

# 1.0.4 - 2021-10-20

- Bugfix: fix facade accessor

# 1.0.3 - 2021-02-05

- Tweak: improve CLI command error message

# 1.0.2 - 2021-02-03

- Bugfix: register scheduled command only if enabled

## 1.0.1 - 2021-02-03

- Bugfix: fix broken facade

## 1.0.0 - 2021-02-02

- Initial release
