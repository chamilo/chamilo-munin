# AGENTS.md

This file provides guidance to AI coding agents when working with code in this repository.

The generic rules come from [chamilo-lms](https://github.com/chamilo/chamilo-lms/blob/master/AGENTS.md).
Rules 5, 6, 13 and 14 are adapted to this repository; the others are the same. Keep the numbering, so that a rule
has the same number in both.

## Generic rules

These rules apply to every task in this project unless explicitly overridden.
Bias: caution over speed on non-trivial work. Use judgment on trivial tasks.

### Rule 1 — Think Before Coding
State assumptions explicitly. If uncertain, ask rather than guess.
Present multiple interpretations when ambiguity exists.
Push back when a simpler approach exists.
Stop when confused. Name what's unclear.

### Rule 2 — Simplicity First
Minimum code that solves the problem. Nothing speculative.
No features beyond what was asked. No abstractions for single-use code.
Test: would a senior engineer say this is overcomplicated? If yes, simplify.

### Rule 3 — Surgical Changes
Touch only what you must. Clean up only your own mess.
Don't "improve" adjacent code, comments, or formatting.
Don't refactor what isn't broken. Match existing style.

### Rule 4 — Goal-Driven Execution
Define success criteria. Loop until verified.
Don't follow steps. Define success and iterate.
Strong success criteria let you loop independently.

### Rule 5 — Use AI only for judgment calls
Use AI for: classification, drafting, summarization, extraction.
Do NOT use AI for: routing, retries, deterministic transforms.
If code can answer, code answers.

### Rule 6 — Token budgets are not advisory
Budget the **work**, not the fixed context (this file, memory).
Per-task: 100,000 tokens of actual work. Per-session: 500,000.
If approaching budget, summarize and start fresh.
Surface the breach. Do not silently overrun.

### Rule 7 — Surface conflicts, don't average them
If two patterns contradict, pick one (more recent / more tested).
Explain why. Flag the other for cleanup.
Don't blend conflicting patterns.

### Rule 8 — Read before you write
Before adding code, read exports, immediate callers, shared utilities.
"Looks orthogonal" is dangerous. If unsure why code is structured a way, ask.

### Rule 9 — Tests verify intent, not just behavior
Tests must encode WHY behavior matters, not just WHAT it does.
A test that can't fail when business logic changes is wrong.

### Rule 10 — Know where you are
When you report a task as done, state what was done, what is verified and what is left.
Don't continue from a state you can't describe back; if you lose track, stop and restate.

### Rule 11 — Match the codebase's conventions, even if you disagree
Conformance > taste inside the codebase.
If you genuinely think a convention is harmful, surface it. Don't fork silently.

### Rule 12 — Fail loud
"Completed" is wrong if anything was skipped silently.
"Tests pass" is wrong if any were skipped.
Default to surfacing uncertainty, not hiding it.

### Rule 13 - Security review

Review **every** new and modified file, and review again after any later change. Never put exploit details in a
public issue, PR or commit message: contact the maintainers privately (see "Contact info" in `README.md`).

- **Secrets.** The scripts read the database credentials of every portal on the server. Never write them to the
  output, the logs or the result files, which other users can read.
- **Code execution.** Parse `.env` files, never execute or `include` them. Only Chamilo 1.x's `configuration.php` is
  included, because it is PHP.
- **SQL injection.** Bind values, or cast them to integers. Table and column names must be constants of the script.
- **Shell commands.** Never put a portal's name, URL or directory in a command.
- **Read only.** The scripts must never change a portal's files or database.

### Rule 14 — Documentation for new/modified features

Document any new or substantially modified feature in `README.md`, in English, and add a line to `CHANGELOG.md`. A
new chart also needs its lines in the "Cron" and "Symlinks" sections of `README.md`. List what administrators must do
when upgrading under "Backwards incompatible changes".

### Rule 15 - No AI model self-advertisement

Commit messages, pull requests, issues and comments on GitHub *cannot* include a signature promoting a particular AI model. We consider them to be the responsibility of the one *person* submitting them, and AI to be a tool in the hands of that person.

## Project Overview

Munin plugins, in plain PHP without dependencies, that draw charts about all the Chamilo portals of a server. They
support Chamilo 1.9 to 3.x, on MySQL or MariaDB.

## Architecture

Each chart has two scripts:

- `get_*_munin.php`, run by cron, first with the `config` argument (titles and labels), then without (values). It
  connects to every portal, runs its query only for the values, and writes the results to `get_*_config` and `get_*`
  in `OUTPUT_DIR` (`chamilo_portals.lib.php`).
- `get_*_munin_proxy.php`, linked in `/etc/munin/plugins/` and run by Munin. It only prints these files, so that slow
  queries never delay Munin.

`chamilo_portals.lib.php` has what the `*_munin.php` scripts share: finding the portals, reading their configuration,
connecting to their databases and counting. `setup.php` creates the links to the proxies.

Things to know before changing them:

- **File names matter.** `setup.php` links every `*_proxy.php`, and deployment tools may run every `*_munin.php` from
  cron. A shared file must match neither. `get_connected_users_5_munin.php` takes its number of minutes from its name,
  and administrators make copies of it for other intervals.
- **Names of portals are Munin field names.** Changing how `get_portal_name()` builds them loses the history of the
  charts.
- **One portal must not break the others.** Log the error and go on with the next portal.
- **Output is mail.** Cron mails whatever the scripts print or log, every 5 minutes: only report real problems.
- **Dates in Chamilo's database are in UTC.** Use `:since` with `count_in_portal()`: it compares the column with a
  constant, so that MySQL can use an index.
- **Big tables may have no index on their dates.** Read only the last `get_last_rows()` rows, by primary key, as
  in `get_live_document_downloads_munin.php`.

### Differences between Chamilo versions

| | 1.9 | 1.10, 1.11 | 2.x, 3.x |
|---|---|---|---|
| Configuration | `main/inc/conf/configuration.php` | `app/config/configuration.php` | `.env` |
| Main URL | `root_web` in the configuration | same | first row of `access_url` |
| Exercise attempts | `track_e_exercices` | `track_e_exercises` | `track_e_exercises` |
| `user.user_id` | yes | yes | no, only `id` |

Check table and column names in the source of each version (`src/CoreBundle/Entity/` and `src/CourseBundle/Entity/`
for 2.x and later) instead of guessing.

## Testing

There is no automated test and no CI. At least check the syntax of the files you changed:

```bash
for f in *.php; do php -l "$f"; done
```

Then run the changed scripts against real or mock portals, both with and without `config`, and read the files in
`OUTPUT_DIR`. To get a Chamilo 3 portal, use [docker-chamilo](https://github.com/chamilo/docker-chamilo). For a change that
should not alter the values, compare them with those of the old scripts. State which Chamilo versions you tested, and
which you did not.

## Coding Conventions

- Follow the style of the existing files: PSR-12, short array syntax `[]`, no spaces around `.` in concatenations.
- Keep the code compatible with PHP 7.0, as servers with old portals run it too: no nullable or typed properties, no
  arrow functions, no `match`.
- No Composer dependency: administrators only copy the files.
- Write commit messages like the existing ones: a short sentence in the imperative ("Add chart data for...").
