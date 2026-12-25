Changelog for SiteFeedback

SiteFeedback 1.8.1
---------------------------------
+ Install and upgrade refresh the lexicon cache, so new texts show right away instead of their keys (e.g. "access_team" in the "Access" dialog)

SiteFeedback 1.8.0
---------------------------------
+ New access level "All except admin" (permission sitefeedback_team, policy "SiteFeedback Redaktion"): like "Own reports", plus all reports except those sent by users with "Manage all" (admin reports), i.e. reports of the other editors and without login. Manager page, dashboard widget ("All reports") and the "Access" dialog
+ Report numbers are shown: own column in the list, before the title in the detail view and in the dashboard widget, so reports can be referred to by number (e.g. in commits)

SiteFeedback 1.7.1
---------------------------------
+ Comments from the command line (origin cli, e.g. Claude Code) are internal: only users who manage all reports see them; users with "own reports" see only comments written in MODX, and the comment counts leave the internal ones out

SiteFeedback 1.7.0
---------------------------------
+ New setting sitefeedback.off_hosts: hosts where the button is off completely, also in the manager (e.g. *.local), so reports are collected on one instance only; default empty, the command line keeps working
+ Screenshots: on pages with scroll-behavior: smooth the screenshot shows the scrolled position instead of the top of the page; SVG sprite icons (<use>) and gradient text (background-clip: text) are drawn

SiteFeedback 1.6.1
---------------------------------
+ German texts use the formal address (Sie) throughout: own reports page and dashboard widget

SiteFeedback 1.6.0
---------------------------------
+ Dashboard widget redesigned: key figures as tiles (open, urgent, done in the last 7 days; for own reports: open and done), the five most important open reports with labels, date and comment count, a primary button and an empty state
+ A click on a report in the widget opens it directly on the manager page (parameter item)
+ Name in the manager written as one word: "SiteFeedback" (menu, page title, dashboard widget), like other MODX extras

SiteFeedback 1.5.0
---------------------------------
+ Access levels per user group in the "Access" dialog: no access, own reports, manage all
+ Own reports (new permission sitefeedback_view, policy "SiteFeedback Melder"): manager page, widget and menu entry with the user's own reports; read status, images and comments and reply, nothing else. The dashboard widget shows "My reports"
+ Menu entry and widget now require sitefeedback_view, which the policy SiteFeedback contains as well

SiteFeedback 1.4.0
---------------------------------
+ Manager page: "Access" dialog to choose which user groups may manage reports (adds or removes the policy SiteFeedback for mgr and flushes permissions); Administrator always keeps access; only for users with access_permissions

SiteFeedback 1.3.0
---------------------------------
+ Simpler: visibility is all, manager or off; the guest link and the visibility "link" are removed (an upgrade turns "link" into "manager" and deletes guest.json). For client acceptance use "all" on the development host
+ Every manager user sees the button in the manager (unless visibility is off); the permission sitefeedback_report and the policy "SiteFeedback Reporter" are removed. Only sitefeedback_manage remains, granted to Administrator on install

SiteFeedback 1.2.1
---------------------------------
+ The outline of a selected area disappears when the form is closed and comes back when it is opened again
+ Manager page: labels in their own line under the title, "urgent" before the type, comment counter behind them; the description in a highlighted box; only page, area, text in the area and reporter stay visible, everything else is under "Technical details"

SiteFeedback 1.2.0
---------------------------------
+ Technical details per report, collapsed on the manager page and as an own table in Markdown: matching ContentBlocks field or layout, chunk or template for the selected module, active breakpoint (new setting sitefeedback.breakpoints), scroll position, pixel ratio, orientation, page language and up to 20 console errors (JavaScript errors, failed resources, console.error)
+ Removed the migration from the predecessor quadrofeedback

SiteFeedback 1.1.0
---------------------------------
+ Access policy "SiteFeedback" with the permissions sitefeedback_manage (manager page, dashboard widget, menu) and sitefeedback_report (button in the manager); replaces the settings admin_groups and manager_editors. The Administrator group gets the policy on first install
+ Visibility: sitefeedback.visibility (all, link, manager, off) and sitefeedback.visibility_hosts (all/link only on these hosts, elsewhere like manager); replaces sitefeedback.enabled
+ Optional name field and a hidden honeypot field for reports without login
+ Guest link only shown when it can be used (visibility "link" on a public host), can be regenerated; stored as guest.json in sitefeedback.files_path
+ Settings in numbered areas: Visibility, Form, Button, Notification, Advanced
+ Types configurable via sitefeedback.types (preset: Fehler, Text oder Inhalt, Wunsch, Frage; empty = no type), filter by type
+ Button text colour configurable; colours are sitefeedback.button_color and sitefeedback.button_text_color
+ Form closes after sending, a short notice confirms it
+ An annotated screenshot replaces the automatic one; the checkbox is hidden while it is attached
+ Manager page: all entries by default; open ones sorted by urgency, then newest first; done ones at the bottom and greyed out, most recently done first (new column doneon, filled from the last change on upgrade); the same order in the export and the dashboard widget; status column; comment counter; multiple selection (done, reopen, copy as Markdown, delete); images in a lightbox with two previews and a "+n" tile; link to the system settings
+ Asset URLs carry the file modification time, so browsers load new versions after an update
+ Removed: GitHub connection, "hide button" and the shortcut
+ Package metadata in _build/config.json, docs as Markdown, controller "home", lexicon split into default, setting and permissions
+ License changed to GPL v2
+ Security: button only in HTML pages (no longer appended to sitemaps or robots.txt), own CSRF token instead of the manager token, guest link bound to its key and removed from the address after opening, only http(s) page URLs, protected storage folder, limits per IP and per day for reports without login, generic error messages, reports without login marked as unverified in Markdown
+ Upgrade: files of 1.0.0 that no longer exist (old controller, .txt docs) are removed
+ Upgrade: former admin_groups and manager_editors become access policies (new policy "SiteFeedback Reporter"); type labels are only rewritten when coming from 1.0.0
+ Manager page in the style of the MODX 3 manager (13 px, green primary button, navy links, white panels); title with actions, multiple selection keeps the keyboard focus, late responses are ignored, copying works without the clipboard API, focus stays in the lightbox
+ Form: button colours apply to the tab only, buttons in the form keep a fixed colour; bottom sheet on phones; no keyboard pop-up when opening on touch devices; larger close and remove targets; editor with icon toolbar, focus trap and fixed actions on phones; focus and announcement after sending; html2canvas is loaded on the first screenshot
+ Form: "Take screenshot" and "Select area" as two equal, tinted buttons with icons side by side; select fields with their own arrow and spacing to the edge (also on the manager page)

SiteFeedback 1.0.0
---------------------------------
+ First release as a transport package, carved out of the kickstart extra quadrofeedback 1.0.1
+ Feedback stored in MODX (tables sitefeedback_items and sitefeedback_comments, images in sitefeedback.files_path)
+ Manager page Extras → Site Feedback: filter, details, images, comments, done/reopen, delete, copy and export as Markdown
+ Optional mail for new feedback (sitefeedback.notify_emails)
+ Optional GitHub issues with sync
+ Command line tool core/components/sitefeedback/cli.php (list, show, export, comment, done, reopen)
+ Button as a vertical tab on the right edge, slides away while scrolling
+ Annotate screenshots before sending (box, arrow, redact)
+ Type and urgency, guest link, dashboard widget
+ Texts in lexicons (de, en)
+ Migration from quadrofeedback
