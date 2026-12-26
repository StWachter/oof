id: 167
name: anfrageWeiter
description: 'Letzter FormIt-Hook der Auftragsanfrage: leitet nach dem Absenden auf ?anfrage=danke#anfrage um (kein doppeltes Absenden beim Neuladen).'
category: Anfrage
properties: 'a:0:{}'

-----

/**
 * anfrageWeiter – Hook nach email, FormItAutoResponder und FormItSaveForm
 * Der FormIt-Hook redirect kann keinen Anker setzen; ohne Anker landete man oben auf der Seite und sähe die Bestätigung nicht.
 */
$url = $modx->makeUrl($modx->resource->get('id'), '', ['anfrage' => 'danke'], 'full');
$modx->sendRedirect($url . '#anfrage');
return true;
