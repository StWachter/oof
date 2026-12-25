id: 100
name: widerrufVorbelegen
description: 'FormIt-preHook (Widerruf, Schritt 1): belegt das Formular nach „Angaben ändern“ mit den Werten aus der Sitzung vor.'
category: Widerruf
properties: 'a:0:{}'

-----

/**
 * widerrufVorbelegen – FormIt-preHook für Schritt 1 der Widerrufsfunktion
 * Nur bei ?schritt=bearbeiten: Werte aus der Sitzung zurück ins Formular.
 */
$key = 'oofWiderruf';
if (isset($_GET['schritt']) && $_GET['schritt'] === 'bearbeiten' && !empty($_SESSION[$key]['daten'])) {
    $hook->setValues($_SESSION[$key]['daten']);
}
return true;
