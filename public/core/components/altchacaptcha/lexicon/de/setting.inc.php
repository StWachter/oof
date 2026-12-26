<?php
/**
 * altchaCaptcha – system settings (German)
 *
 * @package altchacaptcha
 */

$_lang['area_altchacaptcha_1_widget'] = '1 · Widget';
$_lang['area_altchacaptcha_2_challenge'] = '2 · Aufgabe und Prüfung';

$_lang['setting_altchacaptcha.display'] = 'Anzeige';
$_lang['setting_altchacaptcha.display_desc'] = 'invisible = nichts sichtbar (Standard), standard = Kästchen „Ich bin kein Roboter“, das sich selbst abhakt, floating = kurz am Absenden-Button, bar oder overlay. Je Formular per &display im Snippet altchaCaptchaWidget änderbar.';
$_lang['setting_altchacaptcha.auto'] = 'Start der Prüfung';
$_lang['setting_altchacaptcha.auto_desc'] = 'onfocus = beim ersten Klick ins Formular (Standard, läuft während des Ausfüllens), onsubmit = erst beim Absenden (Wartezeit), onload = sofort beim Laden der Seite, off = nur beim Absenden.';
$_lang['setting_altchacaptcha.workers'] = 'Worker';
$_lang['setting_altchacaptcha.workers_desc'] = 'Anzahl paralleler Hintergrundprozesse im Browser. 2 war im Test am schnellsten, mehr macht den Start langsamer.';
$_lang['setting_altchacaptcha.widget_config'] = 'Widget-Konfiguration (JSON)';
$_lang['setting_altchacaptcha.widget_config_desc'] = 'Weitere Optionen des ALTCHA-Widgets als JSON, z.B. {"hideLogo":true,"hideFooter":true}. Siehe altcha.org/docs/integration/widget/.';
$_lang['setting_altchacaptcha.load'] = 'Skript laden';
$_lang['setting_altchacaptcha.load_desc'] = 'lazy = ALTCHA erst beim ersten Fokus ins Formular laden (Standard), eager = sofort im Kopf der Seite, none = das Projekt bindet assets/components/altchacaptcha/js/altchacaptcha.js selbst ein (z.B. bei Formularen, die per AJAX kommen).';
$_lang['setting_altchacaptcha.field'] = 'Feldname';
$_lang['setting_altchacaptcha.field_desc'] = 'Name des versteckten Felds mit der Lösung (Standard altcha).';

$_lang['setting_altchacaptcha.hmac_key'] = 'HMAC-Schlüssel';
$_lang['setting_altchacaptcha.hmac_key_desc'] = 'Geheimer Schlüssel zum Signieren der Aufgaben. Legt die Installation zufällig an, nicht weitergeben und nicht ins Git. Leer = Schutz aus (kein Widget, Formulare ohne Prüfung). Ein neuer Schlüssel macht nur die gerade offenen Aufgaben ungültig.';
$_lang['setting_altchacaptcha.expires'] = 'Gültigkeit (Sekunden)';
$_lang['setting_altchacaptcha.expires_desc'] = 'So lange gilt eine Aufgabe ab dem ersten Fokus ins Formular. ALTCHA empfiehlt 20 bis 60 Minuten (Standard 1200).';
$_lang['setting_altchacaptcha.cost'] = 'Kosten je Versuch';
$_lang['setting_altchacaptcha.cost_desc'] = 'Iterationen von PBKDF2 je Versuch (Standard 1000). Beeinflusst die Rechenzeit im Test kaum.';
$_lang['setting_altchacaptcha.counter'] = 'Schwierigkeit';
$_lang['setting_altchacaptcha.counter_desc'] = 'Höchstzahl der Versuche, die der Browser rechnen muss; jede Aufgabe liegt zufällig zwischen der Hälfte und diesem Wert (Standard 1000 = meist unter einer Sekunde am Desktop).';
$_lang['setting_altchacaptcha.min_seconds'] = 'Mindestzeit (Sekunden)';
$_lang['setting_altchacaptcha.min_seconds_desc'] = 'Lehnt Formulare ab, die schneller nach dem ersten Fokus abgeschickt werden. 0 = aus (Standard). Vorsicht: Mit automatisch ausgefüllten Formularen sind auch Menschen schnell.';
$_lang['setting_altchacaptcha.challenge_url'] = 'Adresse für Aufgaben';
$_lang['setting_altchacaptcha.challenge_url_desc'] = 'Leer = assets/components/altchacaptcha/challenge.php. Nur nötig, wenn der assets-Ordner nicht im Webroot liegt.';
