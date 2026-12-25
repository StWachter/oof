<?php
/**
 * Setting Lexicon Entries for SiteFeedback (Deutsch)
 *
 * @package sitefeedback
 * @subpackage lexicon
 */
$_lang['area_sitefeedback_1_visibility'] = '1 · Sichtbarkeit';
$_lang['area_sitefeedback_2_form'] = '2 · Formular';
$_lang['area_sitefeedback_3_button'] = '3 · Button';
$_lang['area_sitefeedback_4_notify'] = '4 · Benachrichtigung';
$_lang['area_sitefeedback_5_advanced'] = '5 · Erweitert';
$_lang['setting_sitefeedback.visibility'] = 'Sichtbarkeit';
$_lang['setting_sitefeedback.visibility_desc'] = 'Wer sieht den Button auf der Website: all = alle Besucher (nur auf den Hosts darunter, sonst wie manager), manager = nur im Manager Angemeldete, off = niemand. Im Manager sehen ihn alle Manager-Benutzer, außer bei off.';
$_lang['setting_sitefeedback.visibility_hosts'] = 'Öffentliche Hosts';
$_lang['setting_sitefeedback.visibility_hosts_desc'] = 'Hosts (kommagetrennt, * als Platzhalter), auf denen die Sichtbarkeit all gilt, z. B. *.local, dev.example.de. Auf allen anderen Hosts (z. B. Live) sehen nur Angemeldete den Button.';
$_lang['setting_sitefeedback.off_hosts'] = 'Hosts ohne Button';
$_lang['setting_sitefeedback.off_hosts_desc'] = 'Hosts (kommagetrennt, * als Platzhalter), auf denen der Button ganz aus ist, auch im Manager, z. B. *.local, wenn Meldungen nur auf dem Entwicklungsserver gesammelt werden. Die Kommandozeile funktioniert weiter. Leer = auf keinem Host.';
$_lang['setting_sitefeedback.types'] = 'Arten';
$_lang['setting_sitefeedback.types_desc'] = 'Auswahl „Art“ im Formular, kommagetrennt. Leer = keine Auswahl. Bestehende Meldungen behalten ihre Art.';
$_lang['setting_sitefeedback.button_color'] = 'Farbe des Buttons';
$_lang['setting_sitefeedback.button_color_desc'] = 'Hintergrundfarbe des Feedback-Buttons als Hex-Wert, z. B. #e30613.';
$_lang['setting_sitefeedback.button_text_color'] = 'Textfarbe des Buttons';
$_lang['setting_sitefeedback.button_text_color_desc'] = 'Schriftfarbe des Feedback-Buttons als Hex-Wert, z. B. #ffffff. Leer = automatisch hell oder dunkel passend zur Farbe des Buttons.';
$_lang['setting_sitefeedback.notify_emails'] = 'Mail an';
$_lang['setting_sitefeedback.notify_emails_desc'] = 'Adressen (kommagetrennt), die bei neuem Feedback eine Mail bekommen. Leer = keine Mail.';
$_lang['setting_sitefeedback.files_path'] = 'Ablage für Bilder';
$_lang['setting_sitefeedback.files_path_desc'] = 'Ordner für Screenshots und Bilder, nicht öffentlich erreichbar. Platzhalter: {base_path}, {core_path}, {assets_path}.';
$_lang['setting_sitefeedback.ignore_classes'] = 'Klassen ignorieren';
$_lang['setting_sitefeedback.ignore_classes_desc'] = 'Regulärer Ausdruck (JavaScript) für CSS-Klassen, die bei „Bereich auswählen“ nicht als Modulname gelten, z. B. Hilfsklassen wie ^(mt|mb)\\d. Leer = keine.';
$_lang['setting_sitefeedback.breakpoints'] = 'Breakpoints';
$_lang['setting_sitefeedback.breakpoints_desc'] = 'Namen und Mindestbreiten in px, kommagetrennt, z. B. „mobil 0, tablet 768, desktop 1200“. Die Meldung nennt dann den aktiven Breakpoint. Leer = nur die Fensterbreite.';
