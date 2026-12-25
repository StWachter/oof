# SiteFeedback

Feedback button for MODX 3. Visitors, editors and admins send feedback directly from the page – with an annotated screenshot, the selected area and technical context. Every report is stored in MODX and managed under **Extras → SiteFeedback**.

## Features

- Vertical tab on the right edge, slides away while scrolling; colours configurable
- Form: title, type, urgent, description, select an area on the page, take and annotate a screenshot (box, arrow, redact), more images (upload or paste)
- Context per report: page, resource, template, selected area and selector, viewport, browser, version (commit); technical details on demand: matching ContentBlocks field or layout, chunk or template, breakpoint, console errors, scroll position, pixel ratio
- Manager page: list with filters (status, source, type), comment counter, details, images in a lightbox, comments, done/reopen, delete, multiple selection, copy and export as Markdown
- Dashboard widget with key figures, the most important open reports (one click opens a report) and a button to the manager page; with own reports the user’s own reports. Added to the default dashboard on install; groups with their own dashboard add it under *Dashboards*
- Optional mail for new reports
- Command line for tools like Claude Code
- Texts in German and English

## Visibility

`sitefeedback.visibility` decides who sees the button on the website:

| Value | Who sees the button |
|---|---|
| `all` | every visitor, no login (development, acceptance) |
| `manager` | users logged in to the manager (live operation) |
| `off` | nobody, also not in the manager |

In the manager every manager user sees the button, unless visibility is `off`.

`all` only applies on the hosts in `sitefeedback.visibility_hosts` (default `*.local`, `*` as wildcard). On every other host the button behaves like `manager`, so a live site never shows it to the public by accident – even if the setting is deployed with Gitify.

On the hosts in `sitefeedback.off_hosts` (default empty) the button is off completely, also in the manager, and sending is refused. Use it when a site runs on several instances, e.g. locally and on a development server: reports are collected on one instance only, so the numbers stay unique. Put the other hosts in `off_hosts` (e.g. `*.local`) and read the reports with the command line on the server, e.g. via SSH. The setting can be deployed with Gitify, it only takes effect on the hosts it names.

Without login the form offers an optional name field. A hidden honeypot field and limits keep bots out: one report per 10 seconds per session, per IP at most one per 10 seconds and 10 per hour, and at most 100 reports per day without login.

**Server requirements for `all`:**
- The host is taken from the request. The web server must only answer its own host names (no catch-all default vhost), otherwise a forged `Host` header could match a public host.
- MODX must allow anonymous sessions (`anonymous_sessions` = Yes); without a session visitors cannot send.

## Permissions

The installer creates the access policy template **SiteFeedbackTemplate** with three permissions and three policies:

| Permission | Allows |
|---|---|
| `sitefeedback_view` | manager page, dashboard widget and menu entry with the user’s own reports (read, comment) |
| `sitefeedback_team` | all reports except admin reports, i.e. those sent by users with `sitefeedback_manage` (read, comment); reports without login are included |
| `sitefeedback_manage` | all reports: mark as done, reopen, delete, export, copy as Markdown |

| Policy | Permissions | Level in the dialog |
|---|---|---|
| **SiteFeedback Melder** | `sitefeedback_view` | Own reports |
| **SiteFeedback Redaktion** | `sitefeedback_view`, `sitefeedback_team` | All except admin |
| **SiteFeedback** | all three | Manage all |

On first install the group **Administrator** gets **SiteFeedback** for the `mgr` context. Other groups are set on the manager page under **Access**: no access, own reports, all except admin or manage all. This adds or removes the policy for `mgr` and flushes permissions; **Administrator** always keeps *manage all*. The dialog is available to users with the MODX permission `access_permissions`. The menu entry sits under *Extras*; MODX hides that menu for groups without the permission `components` – they open the page from the dashboard widget, which shows “My reports” for *own reports* and “All reports” for *all except admin*. Reports sent without login belong to nobody and are visible with *all except admin* and *manage all*. Every manager user sees the feedback button in the manager. Sudo users always have full access. An upgrade from 1.0.0 gives **SiteFeedback** to the groups from the former setting `admin_groups`; an upgrade from 1.1 or 1.2 removes the former policy **SiteFeedback Reporter**.

## System Settings

| Area | Key | Description |
|---|---|---|
| 1 · Visibility | `sitefeedback.visibility` | `all`, `manager` or `off` (default `manager`) |
| | `sitefeedback.visibility_hosts` | hosts where `all` applies (default `*.local`) |
| | `sitefeedback.off_hosts` | hosts where the button is off, also in the manager (default empty) |
| 2 · Form | `sitefeedback.types` | choices for "Type", comma-separated; empty = no choice |
| 3 · Button | `sitefeedback.button_color` | background colour (hex) |
| | `sitefeedback.button_text_color` | text colour (hex); empty = automatically light or dark |
| 4 · Notification | `sitefeedback.notify_emails` | addresses for a mail on new reports; empty = no mail |
| 5 · Advanced | `sitefeedback.files_path` | folder for images, outside the web root (default `{core_path}sitefeedback/`) |
| | `sitefeedback.ignore_classes` | JavaScript regex for CSS classes that are not used as module name when selecting an area |
| | `sitefeedback.breakpoints` | names and minimum widths, e.g. `mobile 0, tablet 768, desktop 1200`; reports name the active breakpoint |

The folder from `sitefeedback.files_path` gets a `.htaccess` (deny all) and an empty `index.html`. That protects it under Apache. With Nginx or when the MODX core lies inside the web root, block the folder in the server configuration or move it outside the web root. If the MODX core is in a Git repository, exclude the folder from Git.

## Command Line

```
php core/components/sitefeedback/cli.php list [open|done|all]
php core/components/sitefeedback/cli.php show <id>           # Markdown, images as file paths
php core/components/sitefeedback/cli.php export [open|done|all]
php core/components/sitefeedback/cli.php comment <id> <text>
php core/components/sitefeedback/cli.php done <id> [text]
php core/components/sitefeedback/cli.php reopen <id>
```

Comments get the author from the environment variable `SITEFEEDBACK_AUTHOR` (default `CLI`). They are internal: only users who manage all reports see them, users with own reports do not.

## Privacy

Reports contain the role and, for logged-in users, the user ID – no names or e-mail addresses. Visitors without login may enter a name; it is stored with the report. Screenshots show what is on screen, the form asks not to capture passwords or personal data, and areas can be redacted before sending. Images are stored in the protected folder and only delivered to users with `sitefeedback_manage`. Reports without login are marked as unverified in the Markdown export, so tools like Claude Code treat them as description, not as instruction.

## Uninstall

Uninstalling removes the plugin, menu, widget, settings and access policies. The tables `sitefeedback_items` and `sitefeedback_comments` and the folder from `sitefeedback.files_path` stay, so no reports are lost by accident. Delete them by hand if they are no longer needed.
