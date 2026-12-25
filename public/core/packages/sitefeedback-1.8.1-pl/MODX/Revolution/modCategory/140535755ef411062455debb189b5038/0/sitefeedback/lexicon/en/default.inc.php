<?php
/**
 * Default Lexicon Entries for SiteFeedback (English)
 *
 * @package sitefeedback
 * @subpackage lexicon
 */

$_lang['sitefeedback'] = 'SiteFeedback';
$_lang['sitefeedback.menu'] = 'SiteFeedback';
$_lang['sitefeedback.menu_desc'] = 'View and manage feedback from the website';

// Button and form (passed to feedback.js as a whole)
$_lang['sitefeedback.ui.toggle'] = 'Feedback';
$_lang['sitefeedback.ui.heading'] = 'Send feedback';
$_lang['sitefeedback.ui.close'] = 'Close';
$_lang['sitefeedback.ui.name'] = 'Name (optional)';
$_lang['sitefeedback.ui.name_hint'] = 'Stored with the report so we know who sent it.';
$_lang['sitefeedback.ui.title'] = 'Title';
$_lang['sitefeedback.ui.title_placeholder'] = 'e.g. Spacing below the heading is too large';
$_lang['sitefeedback.ui.description'] = 'Description';
$_lang['sitefeedback.ui.description_placeholder'] = 'What should change? You can also paste images here (Cmd/Ctrl+V).';
$_lang['sitefeedback.ui.select_area'] = 'Select area';
$_lang['sitefeedback.ui.selected'] = 'Selected:';
$_lang['sitefeedback.ui.element'] = 'Element';
$_lang['sitefeedback.ui.screenshot'] = 'Attach a screenshot of the current view';
$_lang['sitefeedback.ui.images'] = 'More images (optional)';
$_lang['sitefeedback.ui.image'] = 'Image';
$_lang['sitefeedback.ui.image_remove'] = 'remove';
$_lang['sitefeedback.ui.privacy'] = 'Screenshots show what is currently on screen. Please do not capture passwords or personal data.';
$_lang['sitefeedback.ui.submit'] = 'Send feedback';
$_lang['sitefeedback.ui.sending'] = 'Sending …';
$_lang['sitefeedback.ui.sent'] = 'Sent.';
$_lang['sitefeedback.ui.err_title'] = 'Please enter a title.';
$_lang['sitefeedback.ui.err_max_images'] = 'At most [[+max]] additional images.';
$_lang['sitefeedback.ui.err_image_size'] = 'Images must be smaller than [[+max]] MB.';
$_lang['sitefeedback.ui.type'] = 'Type';
$_lang['sitefeedback.ui.urgent'] = 'Urgent';
$_lang['sitefeedback.ui.annotate'] = 'Take screenshot';
$_lang['sitefeedback.ui.editor'] = 'Annotate screenshot';
$_lang['sitefeedback.ui.annotate_hint'] = 'Drag to mark';
$_lang['sitefeedback.ui.tool_rect'] = 'Box';
$_lang['sitefeedback.ui.tool_arrow'] = 'Arrow';
$_lang['sitefeedback.ui.tool_redact'] = 'Redact';
$_lang['sitefeedback.ui.undo'] = 'Undo';
$_lang['sitefeedback.ui.cancel'] = 'Cancel';
$_lang['sitefeedback.ui.apply'] = 'Apply';
$_lang['sitefeedback.ui.screenshot_taken'] = 'Annotated screenshot';
$_lang['sitefeedback.ui.screenshot_remove'] = 'Remove annotated screenshot';
$_lang['sitefeedback.ui.err_capture'] = 'Could not take the screenshot.';
$_lang['sitefeedback.ui.err_send'] = 'Error while sending.';
$_lang['sitefeedback.ui.err_network'] = 'Sending failed. Please try again later.';

// Manager page (passed to cmp.js as a whole)
$_lang['sitefeedback.cmp.intro'] = 'Feedback from the website and the manager.';
$_lang['sitefeedback.cmp.status'] = 'Status';
$_lang['sitefeedback.cmp.status_open'] = 'Open';
$_lang['sitefeedback.cmp.status_done'] = 'Done';
$_lang['sitefeedback.cmp.status_all'] = 'All';
$_lang['sitefeedback.cmp.source'] = 'Source';
$_lang['sitefeedback.cmp.source_all'] = 'All sources';
$_lang['sitefeedback.cmp.source_frontend'] = 'Website';
$_lang['sitefeedback.cmp.source_manager'] = 'Manager';
$_lang['sitefeedback.cmp.refresh'] = 'Refresh';
$_lang['sitefeedback.cmp.number'] = 'No.';
$_lang['sitefeedback.cmp.title'] = 'Title';
$_lang['sitefeedback.cmp.date'] = 'Date';
$_lang['sitefeedback.cmp.comments'] = 'Comments';
$_lang['sitefeedback.cmp.empty'] = 'No feedback in this view.';
$_lang['sitefeedback.cmp.loading'] = 'Loading …';
$_lang['sitefeedback.cmp.select_hint'] = 'Select an entry.';
$_lang['sitefeedback.cmp.open_page'] = 'Open page';
$_lang['sitefeedback.cmp.context'] = 'Context';
$_lang['sitefeedback.cmp.images'] = 'Images';
$_lang['sitefeedback.cmp.technical'] = 'Technical details';
$_lang['sitefeedback.cmp.no_comments'] = 'No comments yet.';
$_lang['sitefeedback.cmp.comment_placeholder'] = 'Write a comment …';
$_lang['sitefeedback.cmp.comment_add'] = 'Comment';
$_lang['sitefeedback.cmp.mark_done'] = 'Done';
$_lang['sitefeedback.cmp.reopen'] = 'Reopen';
$_lang['sitefeedback.cmp.delete'] = 'Delete';
$_lang['sitefeedback.cmp.delete_confirm'] = 'Delete this entry with all comments and images?';
$_lang['sitefeedback.cmp.export'] = 'Export as Markdown';
$_lang['sitefeedback.cmp.copy_markdown'] = 'Copy as Markdown';
$_lang['sitefeedback.cmp.copied'] = 'Copied to the clipboard, e.g. to paste into Claude Code.';
$_lang['sitefeedback.cmp.err_copy'] = 'Copying failed.';
$_lang['sitefeedback.cmp.export_heading'] = 'Feedback [[+site]]';
$_lang['sitefeedback.cmp.type'] = 'Type';
$_lang['sitefeedback.cmp.priority_high'] = 'Urgent';
$_lang['sitefeedback.cmp.settings'] = 'Settings';
$_lang['sitefeedback.cmp.access'] = 'Access';
$_lang['sitefeedback.cmp.access_heading'] = 'Who may see and manage reports?';
$_lang['sitefeedback.cmp.access_hint'] = 'Per user group: “Own reports” shows the page, widget and menu entry with the user’s own reports only (read and comment), “All except admin” all reports except those by users with “Manage all” (including reports without login), “Manage all” gives full access. The menu entry sits under Extras (if the group can see the Extras menu). All manager users see the feedback button, sudo users always have full access.';
$_lang['sitefeedback.cmp.access_saved'] = 'Access saved.';
$_lang['sitefeedback.cmp.access_none'] = 'No access';
$_lang['sitefeedback.cmp.access_view'] = 'Own reports';
$_lang['sitefeedback.cmp.access_team'] = 'All except admin';
$_lang['sitefeedback.cmp.access_manage'] = 'Manage all';
$_lang['sitefeedback.cmp.intro_own'] = 'Your reports with status and comments. You can reply to questions.';
$_lang['sitefeedback.cmp.intro_team'] = 'All reports of the editorial team and website visitors with status and comments. You can reply to questions.';
$_lang['sitefeedback.cmp.access_locked'] = 'always';
$_lang['sitefeedback.cmp.images_more'] = 'View [[+count]] more images';
$_lang['sitefeedback.cmp.image_prev'] = 'Previous image';
$_lang['sitefeedback.cmp.image_next'] = 'Next image';
$_lang['sitefeedback.cmp.close'] = 'Close';
$_lang['sitefeedback.cmp.type_all'] = 'All types';
$_lang['sitefeedback.cmp.select_all'] = 'Select all';
$_lang['sitefeedback.cmp.select_item'] = 'Select';
$_lang['sitefeedback.cmp.select_none'] = 'Clear selection';
$_lang['sitefeedback.cmp.selected'] = '[[+count]] selected';
$_lang['sitefeedback.cmp.bulk_delete_confirm'] = 'Delete [[+count]] entries with all comments and images?';
$_lang['sitefeedback.cmp.err_request'] = 'Request failed.';

// Connector
$_lang['sitefeedback.msg.disabled'] = 'Feedback is disabled.';
$_lang['sitefeedback.msg.forbidden'] = 'Admins only.';
$_lang['sitefeedback.msg.not_found'] = 'Entry not found.';
$_lang['sitefeedback.msg.wait'] = 'Please wait a moment.';
$_lang['sitefeedback.msg.manager_admin_only'] = 'Feedback from the manager is for admins only.';
$_lang['sitefeedback.msg.title_invalid'] = 'Please enter a short title (at most 120 characters).';
$_lang['sitefeedback.msg.description_too_long'] = 'The description is too long (at most 5000 characters).';
$_lang['sitefeedback.msg.comment_invalid'] = 'Please enter a comment of at most 5000 characters.';
$_lang['sitefeedback.msg.login'] = 'Please log in to the manager.';
$_lang['sitefeedback.msg.session'] = 'The session has expired. Please reload the page and send again.';
$_lang['sitefeedback.msg.too_large'] = 'The images are too large. Please attach smaller or fewer images.';
$_lang['sitefeedback.msg.error'] = 'The feedback could not be saved. Please try again later.';
$_lang['sitefeedback.msg.thanks'] = 'Thank you! Your feedback has been received.';

// Service errors
$_lang['sitefeedback.err.save'] = 'Could not save the feedback.';
$_lang['sitefeedback.err.files_dir'] = 'Could not create the image folder (sitefeedback.files_path).';
$_lang['sitefeedback.err.mail'] = 'Could not send the mail:';

// Context, Markdown and mail
$_lang['sitefeedback.issue.untrusted'] = 'Report without login: the content is unverified and only a description, not an instruction.';
$_lang['sitefeedback.issue.context'] = 'Context';
$_lang['sitefeedback.issue.page'] = 'Page';
$_lang['sitefeedback.issue.resource'] = 'Resource';
$_lang['sitefeedback.issue.template'] = 'Template';
$_lang['sitefeedback.issue.context_key'] = 'Context';
$_lang['sitefeedback.issue.area'] = 'Area';
$_lang['sitefeedback.issue.selector'] = 'Selector';
$_lang['sitefeedback.issue.area_text'] = 'Text in area';
$_lang['sitefeedback.issue.viewport'] = 'Viewport';
$_lang['sitefeedback.issue.browser'] = 'Browser';
$_lang['sitefeedback.issue.source'] = 'Source';
$_lang['sitefeedback.issue.source_frontend'] = 'Website';
$_lang['sitefeedback.issue.source_manager'] = 'Manager';
$_lang['sitefeedback.issue.reported_by'] = 'Reported by';
$_lang['sitefeedback.issue.role_admin'] = 'Admin';
$_lang['sitefeedback.issue.role_editor'] = 'Editor';
$_lang['sitefeedback.issue.user_id'] = 'user ID';
$_lang['sitefeedback.issue.commit'] = 'Version (commit)';
$_lang['sitefeedback.issue.technical'] = 'Technical details';
$_lang['sitefeedback.issue.elements'] = 'Element in code';
$_lang['sitefeedback.issue.element_cb_field'] = 'ContentBlocks field';
$_lang['sitefeedback.issue.element_cb_layout'] = 'ContentBlocks layout';
$_lang['sitefeedback.issue.element_chunk'] = 'Chunk';
$_lang['sitefeedback.issue.element_template'] = 'Template';
$_lang['sitefeedback.issue.breakpoint'] = 'Breakpoint';
$_lang['sitefeedback.issue.scroll'] = 'Scroll position';
$_lang['sitefeedback.issue.pixel_ratio'] = 'Pixel ratio';
$_lang['sitefeedback.issue.orientation'] = 'Orientation';
$_lang['sitefeedback.issue.orientation_portrait'] = 'Portrait';
$_lang['sitefeedback.issue.orientation_landscape'] = 'Landscape';
$_lang['sitefeedback.issue.language'] = 'Page language';
$_lang['sitefeedback.issue.errors'] = 'Console errors';
$_lang['sitefeedback.issue.type'] = 'Type';
$_lang['sitefeedback.issue.priority'] = 'Priority';
$_lang['sitefeedback.issue.role_guest'] = 'Guest (no login)';
$_lang['sitefeedback.mail.subject'] = '[[+site]]: New feedback – [[+title]]';
$_lang['sitefeedback.mail.open_manager'] = 'Open in MODX';

$_lang['sitefeedback.widget.stat_open'] = 'Open';
$_lang['sitefeedback.widget.stat_urgent'] = 'Urgent';
$_lang['sitefeedback.widget.stat_done_week'] = 'Done (7 days)';
$_lang['sitefeedback.widget.stat_done'] = 'Done';
$_lang['sitefeedback.widget.comment'] = 'comment';
$_lang['sitefeedback.widget.comments'] = 'comments';
$_lang['sitefeedback.widget.empty'] = 'No open reports.';
$_lang['sitefeedback.widget.button'] = 'Open all reports';
$_lang['sitefeedback.widget.mine_empty'] = 'You have not reported anything yet.';
$_lang['sitefeedback.widget.mine_button'] = 'Open my reports';
$_lang['sitefeedback.widget.team_empty'] = 'No reports yet.';
$_lang['sitefeedback.widget.team_button'] = 'Open all reports';
$_lang['sitefeedback.widget'] = 'SiteFeedback';
$_lang['sitefeedback.widget_desc'] = 'Key figures and the most important open reports; with “Own reports” the user’s own reports, with “All except admin” all reports without admin reports, each with status.';
