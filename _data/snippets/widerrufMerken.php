id: 101
name: widerrufMerken
description: 'FormIt-Hook (Widerruf, Schritt 1): prüft Bestellnummer/-datum, legt die Angaben in der Sitzung ab und leitet zur Bestätigung weiter.'
category: Widerruf
properties: 'a:0:{}'

-----

/**
 * widerrufMerken – FormIt-Hook für Schritt 1 der Widerrufsfunktion
 * - Bestellnummer oder ersatzweise Bestelldatum ist Pflicht
 * - Angaben in die Sitzung, dann Weiterleitung auf ?schritt=bestaetigen (Schritt 2)
 */
$key = 'oofWiderruf';
$felder = ['vorname', 'nachname', 'email', 'bestellnummer', 'bestelldatum', 'artikel', 'anmerkung'];

$daten = [];
foreach ($felder as $feld) {
    $daten[$feld] = trim((string)$hook->getValue($feld));
}

if ($daten['bestellnummer'] === '' && $daten['bestelldatum'] === '') {
    $hook->addError('bestellnummer', $modx->lexicon('oo.revoke.err.order'));
    return false;
}

$_SESSION[$key] = ['daten' => $daten];

$url = $modx->makeUrl($modx->resource->get('id'), '', ['schritt' => 'bestaetigen'], 'full');
$modx->sendRedirect($url . '#widerruf');
return true;
