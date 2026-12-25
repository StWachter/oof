id: 38
name: popLexicon
description: 'Design Pop: lädt die Texte (Namespace site) in der Sprache des Kontexts, damit [[%oo.…]] ohne Parameter funktioniert.'
category: Template
properties: 'a:0:{}'
disabled: 0

-----

/**
 * popLexicon – Event OnLoadWebDocument (vor dem Parsen der Seite, auch bei Seiten aus dem Cache)
 * Lädt site:default für die cultureKey des Kontexts (de/en). Einträge aus dem Lexikon-Editor überschreiben die Dateien.
 */
if ($modx->event->name === 'OnLoadWebDocument') {
    $modx->lexicon->load('site:default');
}
