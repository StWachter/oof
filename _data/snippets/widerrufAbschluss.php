id: 103
name: widerrufAbschluss
description: 'FormIt-Hook (Widerruf, Schritt 2): merkt sich nach Versand und Speicherung den Eingang für Schritt 3 und leert die Angaben.'
category: Widerruf
properties: 'a:0:{}'

-----

/**
 * widerrufAbschluss – vorletzter FormIt-Hook für Schritt 2 (vor redirect)
 * Läuft nur, wenn email, FormItAutoResponder und FormItSaveForm erfolgreich waren.
 */
$key = 'oofWiderruf';
$_SESSION[$key] = ['eingang' => [
    'vorname' => $hook->getValue('vorname'),
    'nachname' => $hook->getValue('nachname'),
    'email' => $hook->getValue('email'),
    'zeitstempel' => $hook->getValue('zeitstempel'),
]];
return true;
