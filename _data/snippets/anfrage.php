id: 165
name: anfrage
description: 'Auftragsanfrage (Kontaktseite): zeigt das Formular oder nach dem Absenden (?anfrage=danke) die Bestätigung. Unkached im Chunk anfrageForm.'
category: Anfrage
properties: 'a:0:{}'

-----

/**
 * anfrage – Auftragsanfrage auf der Kontaktseite
 *
 * Standard:          Chunk anfrageFormular (FormIt mit ALTCHA, Mail an den Shop, Eingangsbestätigung, Speicherung)
 * ?anfrage=danke:    Chunk anfrageDanke (nach dem Absenden, Hook anfrageWeiter leitet hierher)
 */
if (isset($_GET['anfrage']) && $_GET['anfrage'] === 'danke') {
    return $modx->getChunk('anfrageDanke');
}
return $modx->getChunk('anfrageFormular');
