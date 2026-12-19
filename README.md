# Cadence

Keep a weekly practice private in Kanboard. A check-in records one local day and creates no board tasks.

## Install

Place the plugin in `plugins/Cadence` on Kanboard 1.2.47 or newer with PHP 8.4 or newer. Open Kanboard to create the tables. SQLite, MariaDB and PostgreSQL are supported.

Open **Cadence** in the account menu on stock Kanboard. With Harbor 2.8, open the app launcher and select **Cadence**. With Switchboard 1.4 and Harbor, type **Cadence** in the command palette. Both plugins are optional.

## Today

1. Enter a routine such as *Morning walk*. Pick 1–7 days per week, or keep the default of 3.
2. Tap **Check in** beside a routine. **Undo** removes today's entry. Repeated submissions for the same date count once.
3. Expand **History** for this week and the previous three weeks. Each row totals checked days. A tick marks a check-in, a dot marks a day without one and blank cells are future days or days before creation.
4. Use **Edit** to rename a routine, change its target or archive it. **Restore** returns it to its original position with its history intact.

Weeks run Monday through Sunday in your Kanboard profile time zone, falling back to the instance time zone. A page left open across midnight refreshes on your next check-in and asks you to try again. Changing zones preserves recorded calendar dates. Dates ahead of the new local day reappear when that day arrives. Target changes take effect immediately and leave recorded dates unchanged.

## Data for agents

| JSON-RPC method | Parameters | Returns | Excludes |
| --- | --- | --- | --- |
| `getMyRoutines` | None | Active routines in creation order. Each has integer `id`, `name`, weekly `target`, distinct day `count` this week, boolean `done` for today and ISO local date `today` | Archived routines, historical dates, other accounts, credentials and tokens |

Use a personal API token. The application-wide token is denied. An agent account sees its own routines. JSON-RPC has no writes. Use the MCP tools for those.

## MCP tools

With the [McpServer](https://github.com/carmelosantana/kanboard-mcp-server) plugin 0.7.0 or later, agents can use your routines. Without it nothing changes.

| Tool | Actions | Who |
| --- | --- | --- |
| `cadence_read` | `list` | The signed-in account, for its own routines. Read-only tokens may call it. |
| `cadence_write` | `create`, `update`, `check_in`, `undo_check_in`, `archive`, `restore` | The signed-in account, for its own routines |

An agent account has its own routines and never sees yours. To use your routines with an agent, create a token on your own account. Check-ins count for today in your Kanboard time zone. Routines are never deleted.

## Storage and privacy

The plugin reads and edits routines only for the signed-in account. An administrator with database access can read the tables. Archiving keeps the full record in `cadence_routines` and `cadence_days`. Removing a user cascades to both tables. Removing plugin files leaves the tables in place.
