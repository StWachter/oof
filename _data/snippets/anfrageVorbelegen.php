id: 166
name: anfrageVorbelegen
description: 'FormIt-preHook der Auftragsanfrage: übernimmt den Projektnamen aus ?projekt= (Link von den Portfolio-Seiten) als Bezug.'
category: Anfrage
properties: 'a:0:{}'

-----

/**
 * anfrageVorbelegen – preHook
 * Der Projektname kommt aus der URL und wird deshalb gekürzt und für HTML und MODX-Tags maskiert.
 */
if (!empty($_POST) || empty($_GET['projekt']) || !is_string($_GET['projekt'])) {
    return true;
}
$bezug = trim(strip_tags($_GET['projekt']));
$bezug = function_exists('mb_substr') ? mb_substr($bezug, 0, 120) : substr($bezug, 0, 120);
$bezug = htmlspecialchars($bezug, ENT_QUOTES, 'UTF-8');
$bezug = str_replace(['[', ']', '{', '}', '`'], ['&#91;', '&#93;', '&#123;', '&#125;', '&#96;'], $bezug);
if ($bezug !== '') {
    $hook->setValue('bezug', $bezug);
}
return true;
