id: 102
name: widerrufLaden
description: 'FormIt-Hook (Widerruf, Schritt 2): holt die Angaben aus der Sitzung und setzt den Zeitstempel für Mails und Speicherung.'
category: Widerruf
properties: 'a:0:{}'

-----

/**
 * widerrufLaden – erster FormIt-Hook für Schritt 2 der Widerrufsfunktion
 * Das Bestätigungsformular sendet nur den Button. Die Angaben kommen aus der Sitzung, der Zeitstempel vom Server
 * (Europe/Berlin). Danach folgen die Hooks email, FormItAutoResponder, FormItSaveForm, widerrufAbschluss, redirect.
 */
$key = 'oofWiderruf';
if (empty($_SESSION[$key]['daten'])) {
    $hook->addError('widerruf', $modx->lexicon('oo.revoke.err.session'));
    return false;
}

$jetzt = new DateTime('now', new DateTimeZone('Europe/Berlin'));
$en = $modx->getOption('cultureKey') === 'en';
$werte = $_SESSION[$key]['daten'];
$werte['datum'] = $jetzt->format('d.m.Y');
$werte['uhrzeit'] = $jetzt->format('H:i:s');
$werte['zeitstempel'] = $en
    ? $jetzt->format('d.m.Y, H:i:s') . ' (' . $jetzt->format('T') . ')'
    : $jetzt->format('d.m.Y, H:i:s') . ' Uhr (' . $jetzt->format('T') . ')';
$werte['sprache'] = $en ? 'Englisch (en)' : 'Deutsch (de)';
$werte['bestellnummer_anzeige'] = $werte['bestellnummer'] !== '' ? $werte['bestellnummer'] : '–';
$werte['bestelldatum_anzeige'] = $werte['bestelldatum'] !== '' ? $werte['bestelldatum'] : '–';

$hook->setValues($werte);
return true;
