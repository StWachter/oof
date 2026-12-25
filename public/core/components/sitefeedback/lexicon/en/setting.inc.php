<?php
/**
 * Setting Lexicon Entries for SiteFeedback (English)
 *
 * @package sitefeedback
 * @subpackage lexicon
 */
$_lang['area_sitefeedback_1_visibility'] = '1 · Visibility';
$_lang['area_sitefeedback_2_form'] = '2 · Form';
$_lang['area_sitefeedback_3_button'] = '3 · Button';
$_lang['area_sitefeedback_4_notify'] = '4 · Notification';
$_lang['area_sitefeedback_5_advanced'] = '5 · Advanced';
$_lang['setting_sitefeedback.visibility'] = 'Visibility';
$_lang['setting_sitefeedback.visibility_desc'] = 'Who sees the button on the website: all = every visitor (only on the hosts below, otherwise like manager), manager = only users logged in to the manager, off = nobody. In the manager all manager users see it, except with off.';
$_lang['setting_sitefeedback.visibility_hosts'] = 'Public hosts';
$_lang['setting_sitefeedback.visibility_hosts_desc'] = 'Hosts (comma-separated, * as wildcard) where visibility all applies, e.g. *.local, dev.example.com. On all other hosts (e.g. live) only logged-in users see the button.';
$_lang['setting_sitefeedback.off_hosts'] = 'Hosts without button';
$_lang['setting_sitefeedback.off_hosts_desc'] = 'Hosts (comma-separated, * as wildcard) where the button is off completely, also in the manager, e.g. *.local when reports are collected on the development server only. The command line keeps working. Empty = no host.';
$_lang['setting_sitefeedback.types'] = 'Types';
$_lang['setting_sitefeedback.types_desc'] = 'Choices for “Type” in the form, comma-separated. Empty = no choice. Existing reports keep their type.';
$_lang['setting_sitefeedback.button_color'] = 'Button colour';
$_lang['setting_sitefeedback.button_color_desc'] = 'Background colour of the feedback button as a hex value, e.g. #e30613.';
$_lang['setting_sitefeedback.button_text_color'] = 'Button text colour';
$_lang['setting_sitefeedback.button_text_color_desc'] = 'Text colour of the feedback button as a hex value, e.g. #ffffff. Empty = automatically light or dark to match the button colour.';
$_lang['setting_sitefeedback.notify_emails'] = 'Mail to';
$_lang['setting_sitefeedback.notify_emails_desc'] = 'Addresses (comma-separated) that receive a mail for new feedback. Empty = no mail.';
$_lang['setting_sitefeedback.files_path'] = 'Storage folder';
$_lang['setting_sitefeedback.files_path_desc'] = 'Folder for screenshots and images, not publicly accessible. Placeholders: {base_path}, {core_path}, {assets_path}.';
$_lang['setting_sitefeedback.ignore_classes'] = 'Ignore classes';
$_lang['setting_sitefeedback.ignore_classes_desc'] = 'Regular expression (JavaScript) for CSS classes that are not used as the module name when selecting an area, e.g. utility classes like ^(mt|mb)\\d. Empty = none.';
$_lang['setting_sitefeedback.breakpoints'] = 'Breakpoints';
$_lang['setting_sitefeedback.breakpoints_desc'] = 'Names and minimum widths in px, comma-separated, e.g. “mobile 0, tablet 768, desktop 1200”. Reports then name the active breakpoint. Empty = window width only.';
