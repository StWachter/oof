<?php
/**
 * Design „Pop“, Widerrufsbutton und Gewährleistungs-Mitteilung einrichten – idempotent, MODX 2.8 und 3.
 *
 *   php tools/pop-einrichten.php            Trockenlauf: zeigt, was angelegt oder geändert würde
 *   php tools/pop-einrichten.php --apply    schreibt
 *
 * Quelle der Elemente ist _data/ (Gitify 2.0.0-alpha läuft unter MODX 2.8 nicht zuverlässig).
 * - Templates (alle), Chunks/Snippets/Plugin des Designs, der Widerrufsfunktion und der Auftragsanfrage, Kategorien Widerruf/Anfrage
 *   (die Anfrage braucht das Extra altchaCaptcha)
 * - neue Templates Ueber/Kontakt/Danke/Fehler bekommen die TVs von Standard (2) und werden den Seiten zugewiesen
 * - Kontext-Einstellungen site_* für de/en (Links in Templates und Chunks)
 * - Seiten „Vertrag widerrufen“ und „Gesetzliche Gewährleistung“ (de/en, Babel-Verknüpfung)
 * Vorher DB-Dump nach _backup/ anlegen (gitify backup). Kundentexte bestehender Seiten bleiben unverändert.
 */
if (PHP_SAPI !== 'cli') exit(1);
$apply = in_array('--apply', $argv, true);
$root = dirname(__DIR__);
$data = $root . '/_data';

define('MODX_API_MODE', true);
chdir($root . '/public');
require $root . '/public/index.php';
$modx->initialize('mgr');
$modx->setLogTarget('ECHO');
$modx->setLogLevel(modX::LOG_LEVEL_ERROR);

$log = function ($text) use ($apply) { echo ($apply ? '' : '[Trockenlauf] ') . $text . "\n"; };
$fail = function ($text) { echo "Abbruch: $text\n"; exit(1); };

/** Gitify-Datei lesen: einfacher YAML-Kopf (key: value, Werte ggf. in '…'), Inhalt nach „-----“ */
$lese = function ($datei) use ($fail) {
    if (!is_file($datei)) $fail("Datei fehlt: $datei");
    $roh = file_get_contents($datei);
    $teile = preg_split('/^-----\s*$/m', $roh, 2);
    $kopf = [];
    foreach (preg_split('/\R/', $teile[0]) as $zeile) {
        if (!preg_match('/^([a-z_]+):\s?(.*)$/i', $zeile, $m)) continue;
        $v = trim($m[2]);
        if (strlen($v) >= 2 && $v[0] === "'" && substr($v, -1) === "'") $v = str_replace("''", "'", substr($v, 1, -1));
        $kopf[$m[1]] = $v;
    }
    $kopf['_inhalt'] = isset($teile[1]) ? ltrim($teile[1], "\n") : '';
    return $kopf;
};

/** Objekt mit fester ID anlegen oder aktualisieren; bricht ab, wenn die ID von etwas anderem belegt ist */
$setze = function ($klasse, array $werte, $nameFeld) use ($modx, $apply, $log, $fail) {
    $id = (int)$werte['id'];
    $obj = $modx->getObject($klasse, $id);
    if ($obj && $obj->get($nameFeld) !== $werte[$nameFeld]) {
        $fail("$klasse $id ist schon „" . $obj->get($nameFeld) . "“ (erwartet „{$werte[$nameFeld]}“)");
    }
    if (!$obj && $modx->getCount($klasse, [$nameFeld => $werte[$nameFeld]])) {
        $fail("$klasse „{$werte[$nameFeld]}“ gibt es schon mit anderer ID");
    }
    $neu = !$obj;
    if ($neu) { $obj = $modx->newObject($klasse); $obj->set('id', $id); }
    $geaendert = [];
    foreach ($werte as $k => $v) {
        if ($k === 'id') continue;
        $alt = $obj->get($k);
        $gleich = is_bool($alt) ? (int)$alt === (int)$v : rtrim((string)$alt) === rtrim((string)$v);
        if ($neu || !$gleich) { $geaendert[] = $k; $obj->set($k, $v); }
    }
    if (!$geaendert) { $log("$klasse $id {$werte[$nameFeld]}: unverändert"); return $obj; }
    $log("$klasse $id {$werte[$nameFeld]}: " . ($neu ? 'neu' : 'geändert (' . implode(', ', $geaendert) . ')'));
    if ($apply && !$obj->save()) $fail("$klasse $id konnte nicht gespeichert werden");
    return $obj;
};

// Kategorien nach Namen
$katId = function ($name) use ($modx, $fail) {
    if ($name === '' || $name === null) return 0;
    $k = $modx->getObject('modCategory', ['category' => $name]);
    if (!$k) $fail("Kategorie „{$name}“ fehlt");
    return (int)$k->get('id');
};

// 1. Kategorien Widerruf und Anfrage
foreach (['Widerruf', 'Anfrage'] as $katName) {
    $k = $lese("$data/categories/$katName.yaml");
    $setze('modCategory', ['id' => $k['id'], 'category' => $k['category'], 'parent' => 0], 'category');
    if (!$apply && !$modx->getObject('modCategory', ['category' => $katName])) {
        // im Trockenlauf gibt es die Kategorie noch nicht
        $katIdAlt = $katId;
        $katId = function ($name) use ($katIdAlt, $k, $katName) { return $name === $katName ? (int)$k['id'] : $katIdAlt($name); };
    }
}

// 2. Chunks, Snippets, Plugin
$chunks = ['htmlHeader', 'htmlHeaderLanding', 'header', 'navigation', 'footer', 'htmlFooter', 'languageTpl', 'langMenuTpl',
    'popStar', 'galleryTpl', 'portfolioTpl', 'collageTpl', 'productImageTpl', 'downloadsTpl', 'infoStrip', 'guaranteeNotice',
    'ringNewTpl', 'popLightbox', 'popFaceTpl', 'popBandImgTpl', 'popHeroTpl',
    'widerrufForm', 'widerrufFormular', 'widerrufBestaetigen', 'widerrufEingang', 'widerrufMailShop', 'widerrufMailKunde',
    'anfrageForm', 'anfrageFormular', 'anfrageDanke', 'anfrageMailShop', 'anfrageMailKunde', 'popSitemapAlternate',
    'popIntroStars', 'popSnow'];
foreach ($chunks as $name) {
    $c = $lese("$data/chunks/$name.html");
    $setze('modChunk', ['id' => $c['id'], 'name' => $c['name'], 'description' => $c['description'],
        'category' => $katId($c['category']), 'snippet' => $c['_inhalt'], 'static' => 0], 'name');
}
$snippets = ['popIcon', 'popRing', 'popBand', 'popBadge', 'popClean', 'popHreflang',
    'widerruf', 'widerrufVorbelegen', 'widerrufMerken', 'widerrufLaden', 'widerrufAbschluss',
    'anfrage', 'anfrageVorbelegen', 'anfrageWeiter', 'popMeta', 'popImageAlt'];
foreach ($snippets as $name) {
    $s = $lese("$data/snippets/$name.php");
    $setze('modSnippet', ['id' => $s['id'], 'name' => $s['name'], 'description' => $s['description'],
        'category' => $katId($s['category']), 'snippet' => $s['_inhalt'], 'static' => 0], 'name');
}
// Plugins mit Event und Priorität
foreach (['popLexicon' => ['OnLoadWebDocument', 0], 'popHead' => ['OnWebPagePrerender', 10], 'popWarmup' => ['OnCacheUpdate', 0]] as $plugName => $plugEv) {
    $p = $lese("$data/plugins/$plugName.php");
    $setze('modPlugin', ['id' => $p['id'], 'name' => $p['name'], 'description' => $p['description'],
        'category' => $katId($p['category']), 'plugincode' => $p['_inhalt'], 'static' => 0, 'disabled' => 0], 'name');
    $ev = $modx->getObject('modPluginEvent', ['pluginid' => (int)$p['id'], 'event' => $plugEv[0]]);
    if ($ev && (int)$ev->get('priority') === $plugEv[1]) {
        $log("Plugin $plugName: Event {$plugEv[0]} vorhanden");
    } else {
        $log("Plugin $plugName: Event {$plugEv[0]} (Priorität {$plugEv[1]}) verknüpfen");
        if ($apply) {
            if (!$ev) {
                $ev = $modx->newObject('modPluginEvent');
                $ev->fromArray(['pluginid' => (int)$p['id'], 'event' => $plugEv[0], 'propertyset' => 0], '', true, true);
            }
            $ev->set('priority', $plugEv[1]);
            $ev->save() or $fail('Plugin-Event konnte nicht gespeichert werden');
        }
    }
}

// 3. Templates
$templates = ['Startseite', 'Standard', 'Shop', 'Produkt', 'Downloads', 'Portfolio', 'Portfolio-Detailseite',
    'Ueber', 'Kontakt', 'Danke', 'Fehler'];
foreach ($templates as $name) {
    $t = $lese("$data/templates/$name.html");
    $werte = ['id' => $t['id'], 'templatename' => $t['templatename'], 'description' => $t['description'],
        'category' => $katId(isset($t['category']) ? $t['category'] : ''), 'content' => $t['_inhalt'], 'static' => 0];
    if (!empty($t['icon'])) $werte['icon'] = $t['icon'];
    $setze('modTemplate', $werte, 'templatename');
}

// 4. TVs von Standard (2) auf die neuen Templates
$tvs = $modx->getCollection('modTemplateVarTemplate', ['templateid' => 2]);
foreach ([8, 9, 10, 11] as $tplId) {
    foreach ($tvs as $tvt) {
        if ($modx->getCount('modTemplateVarTemplate', ['templateid' => $tplId, 'tmplvarid' => $tvt->get('tmplvarid')])) continue;
        $log("Template $tplId: TV {$tvt->get('tmplvarid')} zuweisen");
        if ($apply) {
            $n = $modx->newObject('modTemplateVarTemplate');
            $n->fromArray(['templateid' => $tplId, 'tmplvarid' => $tvt->get('tmplvarid'), 'rank' => $tvt->get('rank')], '', true, true);
            $n->save() or $fail('TV-Zuweisung fehlgeschlagen');
        }
    }
}

// 5. Templates den Seiten zuweisen
foreach ([125 => 8, 18 => 8, 127 => 9, 30 => 9, 129 => 10, 31 => 10, 123 => 11, 12 => 11] as $rid => $tplId) {
    $r = $modx->getObject('modResource', $rid);
    if (!$r) $fail("Ressource $rid fehlt");
    if ((int)$r->get('template') === $tplId) { $log("Ressource $rid {$r->get('pagetitle')}: Template $tplId vorhanden"); continue; }
    $log("Ressource $rid {$r->get('pagetitle')}: Template {$r->get('template')} → $tplId");
    if ($apply) { $r->set('template', $tplId); $r->save() or $fail("Ressource $rid nicht gespeichert"); }
}

// 6. Neue Seiten (Inhalt nur beim Anlegen, danach redaktionell)
$seiten = [
    'site_revocation' => [
        'de' => ['pagetitle' => 'Vertrag widerrufen', 'alias' => 'vertrag-widerrufen', 'menuindex' => 90,
            'description' => 'Kaufvertrag online widerrufen: Angaben eingeben, prüfen und bestätigen, mit Eingangsbestätigung per E-Mail.',
            'content' => "<h1>Vertrag widerrufen</h1>\n<p>Hier kannst du einen online mit mir geschlossenen Kaufvertrag elektronisch widerrufen. Gib dazu deinen Namen, deine E-Mail-Adresse und die Bestellnummer an. Im nächsten Schritt prüfst du deine Angaben und bestätigst den Widerruf. Du erhältst sofort eine Eingangsbestätigung mit Datum und Uhrzeit per E-Mail.</p>\n<p>Informationen zu Fristen und Folgen des Widerrufs findest du unter „Widerrufsrecht“ in meinen <a href=\"[[~[[++site_agb]]]]\">AGB</a>.</p>"],
        'en' => ['pagetitle' => 'Withdraw from contract', 'alias' => 'withdraw-from-contract', 'menuindex' => 90,
            'description' => 'Withdraw from your purchase online: enter your details, check them and confirm, with a confirmation of receipt by email.',
            'content' => "<h1>Withdraw from contract</h1>\n<p>Here you can withdraw from a purchase contract concluded with me online. Enter your name, email address and order number. In the next step, you check your details and confirm the withdrawal. You will immediately receive a confirmation of receipt with date and time by email.</p>\n<p>You can find information on deadlines and the consequences of the withdrawal under “Widerrufsrecht” (right of withdrawal) in my <a href=\"[[~[[++site_agb]]]]\">terms and conditions</a>.</p>"],
    ],
    'site_guarantee' => [
        'de' => ['pagetitle' => 'Gesetzliche Gewährleistung', 'alias' => 'gesetzliche-gewaehrleistung', 'menuindex' => 91,
            'description' => 'Mitteilung der EU zur gesetzlichen Gewährleistung: mindestens zwei Jahre für Waren, die in der EU verkauft werden.',
            'content' => "<h1>Gesetzliche Gewährleistung</h1>\n<p>Für die Waren in meinem Shop gilt die gesetzliche Gewährleistung von mindestens zwei Jahren. Die folgende Mitteilung der Europäischen Union fasst deine Rechte zusammen.</p>"],
        'en' => ['pagetitle' => 'Legal guarantee', 'alias' => 'legal-guarantee', 'menuindex' => 91,
            'description' => 'EU notice on the legal guarantee of conformity: at least two years for goods sold in the EU.',
            'content' => "<h1>Legal guarantee</h1>\n<p>The goods in my shop are covered by the legal guarantee of conformity of at least two years. The following notice from the European Union summarises your rights.</p>"],
    ],
];
$ids = [];
foreach ($seiten as $key => $sprachen) {
    foreach ($sprachen as $ctx => $s) {
        $r = $modx->getObject('modResource', ['context_key' => $ctx, 'alias' => $s['alias'], 'parent' => 0]);
        if ($r) {
            $log("Ressource {$r->get('id')} „{$s['pagetitle']}“ ($ctx): vorhanden, Inhalt bleibt");
            $ids[$key][$ctx] = (int)$r->get('id');
            continue;
        }
        $log("Ressource „{$s['pagetitle']}“ ($ctx, /{$ctx}/{$s['alias']}/): neu");
        $ids[$key][$ctx] = 0;
        if (!$apply) continue;
        $r = $modx->newObject('modDocument');
        $r->fromArray([
            'pagetitle' => $s['pagetitle'], 'longtitle' => '', 'alias' => $s['alias'], 'description' => $s['description'],
            'content' => $s['content'], 'template' => 2, 'parent' => 0, 'context_key' => $ctx,
            'published' => 1, 'publishedon' => time(), 'hidemenu' => 1, 'searchable' => 1, 'cacheable' => 1,
            'richtext' => 1, 'menuindex' => $s['menuindex'], 'class_key' => 'modDocument', 'content_type' => 1,
            'isfolder' => 0, 'createdby' => 1, 'createdon' => time(),
        ]);
        $r->set('uri', $s['alias'] . '/');
        $r->save() or $fail("Ressource {$s['pagetitle']} ($ctx) konnte nicht angelegt werden");
        $ids[$key][$ctx] = (int)$r->get('id');
        $log("  angelegt mit ID {$ids[$key][$ctx]}");
    }
    // Babel-Verknüpfung de/en
    if ($apply && $ids[$key]['de'] && $ids[$key]['en']) {
        $wert = 'de:' . $ids[$key]['de'] . ';en:' . $ids[$key]['en'];
        $tv = $modx->getObject('modTemplateVar', ['name' => 'babelLanguageLinks']);
        if ($tv) {
            foreach ($ids[$key] as $rid) {
                $tvr = $modx->getObject('modTemplateVarResource', ['tmplvarid' => $tv->get('id'), 'contentid' => $rid]);
                if (!$tvr) { $tvr = $modx->newObject('modTemplateVarResource'); $tvr->set('tmplvarid', $tv->get('id')); $tvr->set('contentid', $rid); }
                if ($tvr->get('value') !== $wert) { $tvr->set('value', $wert); $tvr->save(); $log("  Babel $rid: $wert"); }
            }
        }
    }
}

// 7. Kontext-Einstellungen
$settings = [
    'site_shop' => ['de' => 72, 'en' => 13],
    'site_work' => ['de' => 294, 'en' => 284],
    'site_about' => ['de' => 125, 'en' => 18],
    'site_contact' => ['de' => 127, 'en' => 30],
    'site_freebies' => ['de' => 200, 'en' => 198],
    'site_agb' => ['de' => 130, 'en' => 38],
    'site_revocation' => isset($ids['site_revocation']) ? $ids['site_revocation'] : [],
    'site_guarantee' => isset($ids['site_guarantee']) ? $ids['site_guarantee'] : [],
    // Cookie-Banner: Link zur Datenschutzerklärung (ohne Wert zeigte er auf die Startseite)
    'consentfriend.privacy_policy_id' => ['de' => 126, 'en' => 17],
    // Titel-Zusatz (SeoSuite [[++site_name]]) im englischen Kontext auf Englisch
    'site_name' => ['en' => 'Oh Ofi | Illustrations & Shop'],
];
// Kontext web leitet auf /de/ um, zeigt aber die 404-Seite für Adressen ohne Sprachpfad: Links wie in de
foreach ($settings as $key => $werte) {
    if (!empty($werte['de'])) $settings[$key]['web'] = $werte['de'];
}
foreach ($settings as $key => $werte) {
    foreach ($werte as $ctx => $wert) {
        if (!$wert) { $log("Kontext $ctx: $key folgt nach dem Anlegen der Seite"); continue; }
        $s = $modx->getObject('modContextSetting', ['context_key' => $ctx, 'key' => $key]);
        if ($s && (string)$s->get('value') === (string)$wert) { $log("Kontext $ctx: $key = $wert vorhanden"); continue; }
        $log("Kontext $ctx: $key = $wert" . ($s ? ' (war ' . $s->get('value') . ')' : ' (neu)'));
        if (!$apply) continue;
        if (!$s) {
            $s = $modx->newObject('modContextSetting');
            $s->fromArray(['context_key' => $ctx, 'key' => $key, 'xtype' => 'textfield', 'namespace' => 'core', 'area' => 'site'], '', true, true);
        }
        $s->set('value', (string)$wert);
        $s->save() or $fail("Kontext-Einstellung $ctx.$key nicht gespeichert");
    }
}

// 8. Sitemap (SeoSuite): Startseiten hinein, Bestellbestätigungen (auch noindex) und Katalog-Weblink hinaus,
//    Sprachverweise mit x-default über den Chunk popSitemapAlternate
$ssKlasse = 'Sterc\\SeoSuite\\Model\\SeoSuiteResource';
if (class_exists($ssKlasse)) {
    foreach ([132 => ['sitemap' => 1], 71 => ['sitemap' => 1], 129 => ['sitemap' => 0, 'index_type' => 0], 31 => ['sitemap' => 0, 'index_type' => 0], 383 => ['sitemap' => 0]] as $rid => $werte) {
        if (!$modx->getObject('modResource', $rid)) { $log("SeoSuite: Ressource $rid fehlt, übersprungen"); continue; }
        $ss = $modx->getObject($ssKlasse, ['resource_id' => $rid]);
        $neu = !$ss;
        if ($neu) { $ss = $modx->newObject($ssKlasse); $ss->set('resource_id', $rid); }
        $diff = [];
        foreach ($werte as $k => $v) { if ($neu || (int)$ss->get($k) !== $v) { $diff[] = "$k=$v"; $ss->set($k, $v); } }
        if (!$diff) { $log("SeoSuite $rid: vorhanden"); continue; }
        $log("SeoSuite $rid: " . implode(', ', $diff));
        if ($apply) $ss->save() or $fail("SeoSuite $rid nicht gespeichert");
    }
} else {
    $log('SeoSuite nicht installiert, Sitemap-Einstellungen übersprungen');
}
$sm = $modx->getObject('modResource', 6);
$smInhalt = '[[!SeoSuiteSitemap? &contexts=`de,en` &alternateTpl=`popSitemapAlternate`]]';
if ($sm && trim($sm->get('content')) !== $smInhalt) {
    $log('Sitemap-Ressource 6: Aufruf mit alternateTpl');
    if ($apply) { $sm->set('content', $smInhalt); $sm->save() or $fail('Sitemap-Ressource nicht gespeichert'); }
} elseif ($sm) {
    $log('Sitemap-Ressource 6: vorhanden');
}

// 9. Babel-Verknüpfungen korrigieren (TV babelLanguageLinks): DE-Portfolio-Seiten waren Kopien der EN-Seiten
//    und zeigten auf sich selbst; Blueberries EN zeigte auf die Dublette 343
$babelTv = $modx->getObject('modTemplateVar', ['name' => 'babelLanguageLinks']);
if ($babelTv) {
    $babel = [295 => 'de:295;en:285', 285 => 'de:295;en:285', 297 => 'de:297;en:287', 287 => 'de:297;en:287',
        298 => 'de:298;en:291', 291 => 'de:298;en:291', 299 => 'de:299;en:289', 289 => 'de:299;en:289',
        300 => 'de:300;en:290', 290 => 'de:300;en:290', 301 => 'de:301;en:292', 292 => 'de:301;en:292',
        302 => 'de:302;en:288', 288 => 'de:302;en:288', 78 => 'de:78;en:21', 21 => 'de:78;en:21', 343 => 'de:343'];
    foreach ($babel as $rid => $wert) {
        if (!$modx->getObject('modResource', $rid)) { $log("Babel $rid: Ressource fehlt, übersprungen"); continue; }
        $alt = (string)$babelTv->getValue($rid);
        if ($alt === $wert) { $log("Babel $rid: vorhanden"); continue; }
        $log("Babel $rid: $wert (war $alt)");
        if ($apply) { $babelTv->setValue($rid, $wert); $babelTv->save() or $fail("Babel $rid nicht gespeichert"); }
    }
}

// 10. Startbild je Jahreszeit: Auswahl „Deko beim Startbild“ (Sterne/Schneeflocken) an der Startseite (Template 1),
//     Alt-Text direkt am Bild (Image+ altTag, Snippet popImageAlt). Die Werte je Seite setzt tools/startbild.php
//     bzw. die Redaktion im Manager – dieses Skript ändert sie nie.
$bildTv = $modx->getObject('modTemplateVar', ['name' => 'backgroundImage']);
if (!$bildTv) $fail('TV backgroundImage fehlt');
$setze('modTemplateVar', ['id' => 32, 'name' => 'introDeko', 'caption' => 'Deko beim Startbild',
    'description' => 'Sterne oder fallende Schneeflocken um das Bild oben rechts (z. B. Schneeflocken zum Wintermotiv)',
    'type' => 'listbox', 'elements' => 'Sterne==sterne||Schneeflocken==schnee', 'default_text' => 'sterne',
    'category' => (int)$bildTv->get('category'), 'rank' => 1], 'name');
if ($modx->getCount('modTemplateVarTemplate', ['templateid' => 1, 'tmplvarid' => 32])) {
    $log('Template 1: TV introDeko vorhanden');
} else {
    $log('Template 1: TV introDeko zuweisen');
    if ($apply) {
        $n = $modx->newObject('modTemplateVarTemplate');
        $n->fromArray(['tmplvarid' => 32, 'templateid' => 1, 'rank' => 1], '', true, true);
        $n->save() or $fail('TV introDeko konnte Template 1 nicht zugewiesen werden');
    }
}
$ip = $bildTv->get('input_properties');
if (!is_array($ip)) $ip = [];
if (($ip['allowAltTag'] ?? '') === 'true') {
    $log('TV backgroundImage: Alt-Text-Feld vorhanden');
} else {
    $log('TV backgroundImage: Alt-Text-Feld einschalten');
    if ($apply) { $ip['allowAltTag'] = 'true'; $bildTv->set('input_properties', $ip); $bildTv->save() or $fail('TV backgroundImage nicht gespeichert'); }
}

if ($apply) {
    $modx->cacheManager->refresh();
    $log('Cache geleert');
}
echo $apply ? "fertig\n" : "Trockenlauf fertig – mit --apply schreiben\n";
