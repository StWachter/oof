id: 99
name: widerruf
description: 'Widerrufsfunktion (§ 356a BGB): wählt Schritt 1 Formular, 2 Bestätigung oder 3 Eingang. Unkached im Chunk widerrufForm.'
category: Widerruf
properties: 'a:0:{}'

-----

/**
 * widerruf – Ablauf der elektronischen Widerrufsfunktion (Vorbild: MIR, mirjammay.com)
 *
 * Schritt 1 (Standard):            Chunk widerrufFormular   – Angaben erfassen (FormIt, Hook widerrufMerken)
 * Schritt 2 (?schritt=bestaetigen): Chunk widerrufBestaetigen – Angaben prüfen, „Widerruf bestätigen“ (Hook widerrufLaden)
 * Schritt 3 (?schritt=eingang):     Chunk widerrufEingang     – Eingang mit Zeitstempel (nach Mails und Speicherung)
 *
 * Die Angaben liegen zwischen den Schritten in der Sitzung ($_SESSION['oofWiderruf']).
 * Ausgegebene Werte werden für HTML und MODX-Tags maskiert, sonst ließen sich über das Formular Tags einschleusen.
 */
$key = 'oofWiderruf';
$schritt = isset($_GET['schritt']) ? (string)$_GET['schritt'] : '';

$maskieren = function ($wert) {
    $wert = htmlspecialchars((string)$wert, ENT_QUOTES, 'UTF-8');
    return str_replace(['[', ']', '{', '}', '`'], ['&#91;', '&#93;', '&#123;', '&#125;', '&#96;'], $wert);
};
$platzhalter = function (array $daten) use ($maskieren) {
    $p = [];
    foreach ($daten as $k => $v) {
        $p[$k] = $maskieren($v);
    }
    foreach (['artikel', 'anmerkung'] as $k) {
        if (isset($p[$k])) $p[$k] = nl2br($p[$k]);
    }
    return $p;
};

if ($schritt === 'eingang' && !empty($_SESSION[$key]['eingang'])) {
    $eingang = $_SESSION[$key]['eingang'];
    unset($_SESSION[$key]);
    return $modx->getChunk('widerrufEingang', $platzhalter($eingang));
}

if ($schritt === 'bestaetigen' && !empty($_SESSION[$key]['daten'])) {
    return $modx->getChunk('widerrufBestaetigen', $platzhalter($_SESSION[$key]['daten']));
}

return $modx->getChunk('widerrufFormular');
