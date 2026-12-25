<?php
/**
 * SiteFeedback – Service
 *
 * Jedes Feedback wird in MODX gespeichert (Tabellen sitefeedback_items und sitefeedback_comments,
 * Bilder unter sitefeedback.files_path) und in der Verwaltungsseite bzw. über cli.php bearbeitet.
 * Optional geht bei neuem Feedback eine Mail an sitefeedback.notify_emails.
 *
 * @package sitefeedback
 */

namespace SiteFeedback;

use MODX\Revolution\Mail\modMail;
use MODX\Revolution\Mail\modPHPMailer;
use MODX\Revolution\modAccessContext;
use MODX\Revolution\modAccessPolicy;
use MODX\Revolution\modUser;
use MODX\Revolution\modUserGroup;
use MODX\Revolution\modUserGroupMember;
use MODX\Revolution\modUserGroupRole;
use MODX\Revolution\modX;
use SiteFeedback\Model\Comment;
use SiteFeedback\Model\Item;
use xPDO\Om\xPDOQuery;

class Service
{
    public const VERSION = '1.8.1';
    public const VISIBILITIES = ['all', 'manager', 'off'];
    /** größtes Bild in Bytes (begrenzt zusätzlich durch upload_max_filesize) */
    public const MAX_IMAGE_BYTES = 5 * 1024 * 1024;

    /** @var modX */
    private $modx;

    /** @var string Sprache für Texte, gesetzt z. B. vom Connector; leer = aus dem Kontext */
    private $language = '';

    /** @var array Ergebnisse von hasManagerPermission je Benutzer und Berechtigung */
    private $permissionCache = [];

    public function __construct(modX $modx)
    {
        $this->modx = $modx;
    }

    /* ------------------------------------------------------------------ */
    /* Texte                                                               */
    /* ------------------------------------------------------------------ */

    /** Text aus dem Lexikon (sitefeedback:default). */
    public function lex(string $key, array $params = []): string
    {
        return (string) $this->modx->lexicon('sitefeedback.' . $key, $params, $this->language());
    }

    /** Alle Texte mit einem Präfix (ui. für den Button, cmp. für die Verwaltungsseite), Schlüssel ohne Präfix. */
    public function strings(string $prefix): array
    {
        return $this->modx->lexicon->fetch('sitefeedback.' . $prefix, true, $this->language());
    }

    /** Sprache festlegen (z. B. die der Seite, von der eine Meldung kommt); nur zweistellige Kürzel. */
    public function setLanguage(string $language): void
    {
        $this->language = preg_match('~^[a-z]{2}$~', $language) ? $language : '';
    }

    /**
     * Sprache wie in modLexicon::load(): im Manager-Kontext die Manager-Sprache (auch aus der Session),
     * sonst cultureKey. Abfragen ohne Sprache nehmen immer cultureKey und finden im Manager sonst nichts.
     * Das Thema wird für diese Sprache nachgeladen, falls es fehlt.
     */
    public function language(): string
    {
        $language = $this->language;
        if ($language === '') {
            $cultureKey = (string) $this->modx->getOption('cultureKey', null, 'en');
            $language = $this->modx->context && $this->modx->context->get('key') === 'mgr'
                ? (string) $this->modx->getOption('manager_language', $_SESSION ?? [], $cultureKey)
                : $cultureKey;
        }
        if (!$this->modx->lexicon->exists('sitefeedback.issue.page', $language)) {
            $this->modx->lexicon->load($language . ':sitefeedback:default');
        }

        return $language;
    }

    /* ------------------------------------------------------------------ */
    /* Dateien und Einstellungen                                           */
    /* ------------------------------------------------------------------ */

    public function option(string $key, $default = null)
    {
        return $this->modx->getOption('sitefeedback.' . $key, null, $default);
    }

    public function assetsUrl(): string
    {
        return $this->modx->getOption('assets_url') . 'components/sitefeedback/';
    }

    /** URL einer Datei aus assets/components/sitefeedback/ mit Version und Änderungszeit gegen veraltete Browser-Caches. */
    public function assetUrl(string $file): string
    {
        $mtime = @filemtime(MODX_ASSETS_PATH . 'components/sitefeedback/' . $file);

        return $this->assetsUrl() . $file . '?v=' . self::VERSION . ($mtime ? '-' . $mtime : '');
    }

    private function resolvePath(string $path): string
    {
        return str_replace(
            ['{base_path}', '{core_path}', '{assets_path}'],
            [MODX_BASE_PATH, MODX_CORE_PATH, MODX_ASSETS_PATH],
            $path
        );
    }

    /**
     * Ablageordner (sitefeedback.files_path) mit Sperre gegen Webzugriff: .htaccess für Apache und eine leere
     * index.html. Unter Nginx muss der Ordner außerhalb des Webroots liegen oder per Server-Regel gesperrt sein.
     */
    public function filesRoot(): string
    {
        $root = rtrim($this->resolvePath((string) $this->option('files_path', '{core_path}sitefeedback/')), '/') . '/';
        if (!is_dir($root) && !@mkdir($root, 0775, true)) {
            throw new \RuntimeException($this->lex('err.files_dir'));
        }
        if (!is_file($root . '.htaccess')) {
            @file_put_contents($root . '.htaccess', "# SiteFeedback: kein Zugriff über das Web\nRequire all denied\n<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n");
        }
        if (!is_file($root . 'index.html')) {
            @file_put_contents($root . 'index.html', '');
        }

        return $root;
    }

    private function filesPath(int $itemId): string
    {
        return $this->filesRoot() . $itemId . '/';
    }

    /** Klassen, die bei „Bereich auswählen“ nicht als Modulname gelten (regulärer Ausdruck für JavaScript). */
    public function ignoreClasses(): string
    {
        $pattern = trim((string) $this->option('ignore_classes', ''));

        return @preg_match('~' . str_replace('~', '\~', $pattern) . '~', '') === false ? '' : $pattern;
    }

    /**
     * Breakpoints aus sitefeedback.breakpoints („mobil 0, tablet 768, desktop 1200“), aufsteigend sortiert.
     * @return array<int, array{name: string, min: int}>
     */
    public function breakpoints(): array
    {
        $out = [];
        foreach (explode(',', (string) $this->option('breakpoints', '')) as $part) {
            if (preg_match('~^\s*(.+?)\s+(\d+)\s*(px)?\s*$~u', $part, $m)) {
                $out[] = ['name' => mb_substr($m[1], 0, 40), 'min' => (int) $m[2]];
            }
        }
        usort($out, static function ($a, $b) {
            return $a['min'] <=> $b['min'];
        });

        return $out;
    }

    /**
     * Elemente, in deren Markup die Klasse des markierten Moduls vorkommt: ContentBlocks-Felder und -Layouts
     * (falls installiert), Chunks und Templates. Hilft, die Stelle im Code zu finden.
     */
    public function elementsFor(string $module): string
    {
        static $cache = [];
        if (!preg_match('~^[A-Za-z][\w-]{1,60}$~', $module)) {
            return '';
        }
        if (isset($cache[$module])) {
            return $cache[$module];
        }
        $prefix = $this->modx->getOption(\xPDO\xPDO::OPT_TABLE_PREFIX);
        $sources = [
            'cb_field' => [$prefix . 'contentblocks_field', 'template'],
            'cb_layout' => [$prefix . 'contentblocks_layout', 'template'],
            'chunk' => [$prefix . 'site_htmlsnippets', 'snippet'],
            'template' => [$prefix . 'site_templates', 'content'],
        ];
        // die Klasse als ganzes Wort in einem class-Attribut, auch mit MODX-Platzhaltern davor
        $pattern = '~class\s*=\s*["\'][^"\']*(?<![\w-])' . preg_quote($module, '~') . '(?![\w-])~';
        $found = [];
        foreach ($sources as $kind => [$table, $column]) {
            $nameColumn = $kind === 'template' ? 'templatename' : 'name';
            $stmt = $this->modx->prepare('SELECT `id`, `' . $nameColumn . '` AS name, `' . $column . '` AS markup FROM `' . $table . '` WHERE `' . $column . '` LIKE ?');
            try {
                if (!$stmt || !$stmt->execute(['%' . $module . '%'])) {
                    continue; // z. B. ContentBlocks nicht installiert
                }
            } catch (\Throwable $e) {
                continue;
            }
            foreach ($stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                if (preg_match($pattern, (string) $row['markup'])) {
                    $found[] = $this->lex('issue.element_' . $kind) . ' „' . $row['name'] . '“ (' . $row['id'] . ')';
                }
            }
        }

        return $cache[$module] = implode(', ', array_slice($found, 0, 8));
    }

    /** Arten für das Formular aus sitefeedback.types (kommagetrennt); leer = Formular ohne Art. */
    public function types(): array
    {
        return array_values(array_unique(array_filter(array_map(static function ($type) {
            return mb_substr(trim($type), 0, 100);
        }, explode(',', (string) $this->option('types', ''))), 'strlen')));
    }

    /** Arten für den Filter der Verwaltungsseite: eingestellte plus alle, die in Meldungen vorkommen. */
    public function typeFilterOptions(): array
    {
        $types = $this->types();
        $query = $this->modx->newQuery(Item::class);
        $query->select('type');
        $query->distinct();
        if ($query->prepare() && $query->stmt->execute()) {
            foreach ($query->stmt->fetchAll(\PDO::FETCH_COLUMN) as $type) {
                if ((string) $type !== '') {
                    $types[] = (string) $type;
                }
            }
        }

        return array_values(array_unique($types));
    }

    /** Farbe aus einer Einstellung (sitefeedback.button_color, sitefeedback.button_text_color) als #rrggbb, sonst leer. */
    public function color(string $key): string
    {
        $color = trim((string) $this->option($key, ''));
        if (preg_match('~^#([0-9a-f])([0-9a-f])([0-9a-f])$~i', $color, $m)) {
            $color = '#' . $m[1] . $m[1] . $m[2] . $m[2] . $m[3] . $m[3];
        }

        return preg_match('~^#[0-9a-f]{6}$~i', $color) ? strtolower($color) : '';
    }

    /** Größtes Bild in Bytes, das der Server annimmt (5 MB oder weniger, je nach upload_max_filesize). */
    public function maxImageBytes(): int
    {
        $limit = self::MAX_IMAGE_BYTES;
        $ini = strtolower(trim((string) ini_get('upload_max_filesize')));
        $units = ['k' => 1024, 'm' => 1048576, 'g' => 1073741824];
        $bytes = isset($units[substr($ini, -1)]) ? (int) $ini * $units[substr($ini, -1)] : (int) $ini;

        return $bytes > 0 ? min($limit, $bytes) : $limit;
    }

    public function managerUrl(): string
    {
        $site = parse_url((string) $this->modx->getOption('site_url'));
        $origin = ($site['scheme'] ?? 'https') . '://' . ($site['host'] ?? '') . (isset($site['port']) ? ':' . $site['port'] : '');

        return $origin . $this->modx->getOption('manager_url') . '?a=home&namespace=sitefeedback';
    }

    /** Nur http(s)-Adressen gelten als Seiten-URL; alles andere (z. B. javascript:) wird verworfen. */
    public static function safeUrl(string $url): string
    {
        return preg_match('~^https?://~i', $url) ? $url : '';
    }

    /* ------------------------------------------------------------------ */
    /* Benutzer und Berechtigungen                                         */
    /* ------------------------------------------------------------------ */

    /**
     * Angemeldeter, nicht gesperrter Manager-Benutzer aus der Session, unabhängig vom aktuellen Kontext.
     * $modx->getUser('mgr') würde $modx->user für den Rest der Anfrage umstellen.
     */
    public function getManagerUser(): ?modUser
    {
        $id = (int) ($_SESSION['modx.user.contextTokens']['mgr'] ?? 0);
        if ($id < 1) {
            return null;
        }
        $user = $this->modx->getObject(modUser::class, ['id' => $id, 'active' => true]);
        if (!$user instanceof modUser) {
            return null;
        }
        $profile = $user->getOne('Profile');
        if ($profile && ($profile->get('blocked') || ((int) $profile->get('blockeduntil') > time()))) {
            return null;
        }

        return $user;
    }

    /** Alle Meldungen sehen und bearbeiten: Berechtigung sitefeedback_manage (Sudo immer). */
    public function canManage(?modUser $user): bool
    {
        return $this->hasManagerPermission($user, 'sitefeedback_manage');
    }

    /** Verwaltungsseite, Widget, Menü öffnen: sitefeedback_view (eigene Meldungen) oder sitefeedback_manage. */
    public function canView(?modUser $user): bool
    {
        return $this->canManage($user) || $this->hasManagerPermission($user, 'sitefeedback_view');
    }

    /**
     * Stufe des Benutzers: manage (alle), team (alle außer Admin-Meldungen, d. h. ohne die von Benutzern mit
     * Verwaltungsrecht; eigene immer), view (eigene Meldungen) oder none.
     */
    public function accessLevel(?modUser $user): string
    {
        if ($this->canManage($user)) {
            return 'manage';
        }
        if (!$this->canView($user)) {
            return 'none';
        }

        return $this->hasManagerPermission($user, 'sitefeedback_team') ? 'team' : 'view';
    }

    /**
     * Bedingung für die sichtbaren Meldungen (xPDO-where), leer = alle.
     * team: alle außer Rolle admin (gemeldet mit Verwaltungsrecht), also Redaktion und Gäste; eigene immer.
     */
    public function scopeWhere(?modUser $user): array
    {
        $level = $this->accessLevel($user);
        if ($level === 'manage') {
            return [];
        }
        $id = $user ? (int) $user->get('id') : -1;
        if ($level === 'team') {
            return [['role:!=' => 'admin', 'OR:user_id:=' => $id]];
        }

        return ['user_id' => $level === 'view' ? $id : -1];
    }

    /** Darf der Benutzer diese Meldung sehen? Verwalter alle, Stufe team alle außer Admin-Meldungen, sonst nur eigene. */
    public function canSeeItem(?modUser $user, Item $item): bool
    {
        $level = $this->accessLevel($user);
        if ($level === 'manage') {
            return true;
        }
        $own = $user && (int) $item->get('user_id') === (int) $user->get('id');
        if ($level === 'team') {
            return $own || $item->get('role') !== 'admin';
        }

        return $level === 'view' && $own;
    }

    /* ------------------------------------------------------------------ */
    /* Zugriff: welche Benutzergruppen die Meldungen verwalten dürfen      */
    /* ------------------------------------------------------------------ */

    /** Gruppe, die den Zugriff immer behält (Schutz vor Aussperren) */
    public const ACCESS_LOCKED_GROUP = 'Administrator';

    /** Zugriffsrechte in MODX ändern dürfen (MODX-Berechtigung access_permissions, Sudo immer) */
    public function canEditAccess(?modUser $user): bool
    {
        return $this->hasManagerPermission($user, 'access_permissions');
    }

    /** Stufen im Dialog „Zugriff“ und ihre Richtlinien */
    public const ACCESS_POLICIES = ['view' => 'SiteFeedback Melder', 'team' => 'SiteFeedback Redaktion', 'manage' => 'SiteFeedback'];

    private function accessPolicy(string $level): ?modAccessPolicy
    {
        $policy = $this->modx->getObject(modAccessPolicy::class, ['name' => self::ACCESS_POLICIES[$level] ?? '']);

        return $policy instanceof modAccessPolicy ? $policy : null;
    }

    /**
     * Alle Benutzergruppen mit ihrer Stufe im Kontext mgr: none, view (eigene Meldungen), team (alle außer
     * Admin) oder manage (alle).
     * @return array<int, array{id: int, name: string, level: string, locked: bool}>
     */
    public function accessGroups(): array
    {
        $levels = [];
        foreach (array_keys(self::ACCESS_POLICIES) as $level) { // höchste Stufe zuletzt, gewinnt bei mehreren
            $policy = $this->accessPolicy($level);
            if (!$policy) {
                continue;
            }
            foreach ($this->modx->getIterator(modAccessContext::class, ['target' => 'mgr', 'principal_class' => modUserGroup::class, 'policy' => $policy->get('id')]) as $acl) {
                $levels[(int) $acl->get('principal')] = $level;
            }
        }
        $query = $this->modx->newQuery(modUserGroup::class);
        $query->sortby('name', 'ASC');
        $groups = [];
        foreach ($this->modx->getIterator(modUserGroup::class, $query) as $group) {
            $id = (int) $group->get('id');
            $groups[] = [
                'id' => $id,
                'name' => (string) $group->get('name'),
                'level' => $levels[$id] ?? 'none',
                'locked' => $group->get('name') === self::ACCESS_LOCKED_GROUP,
            ];
        }

        return $groups;
    }

    /**
     * Stufe einer Gruppe setzen (none, view, team, manage): die passende Richtlinie im Kontext mgr eintragen, die
     * anderen entfernen, danach Rechte neu laden.
     */
    public function setGroupAccess(int $groupId, string $level): void
    {
        $group = $this->modx->getObject(modUserGroup::class, $groupId);
        if (!$group instanceof modUserGroup || ($level !== 'none' && !isset(self::ACCESS_POLICIES[$level]))) {
            throw new \RuntimeException($this->lex('msg.not_found'));
        }
        if ($level !== 'manage' && $group->get('name') === self::ACCESS_LOCKED_GROUP) {
            throw new \RuntimeException($this->lex('msg.forbidden'));
        }
        foreach (self::ACCESS_POLICIES as $key => $name) {
            $policy = $this->accessPolicy($key);
            if (!$policy) {
                throw new \RuntimeException($this->lex('msg.not_found'));
            }
            $criteria = ['target' => 'mgr', 'principal_class' => modUserGroup::class, 'principal' => $groupId, 'policy' => $policy->get('id')];
            if ($key === $level) {
                if (!$this->modx->getCount(modAccessContext::class, $criteria)) {
                    $acl = $this->modx->newObject(modAccessContext::class);
                    $acl->fromArray($criteria + ['authority' => 9999]); // jede Rolle in der Gruppe
                    $acl->save();
                }
            } else {
                $this->modx->removeCollection(modAccessContext::class, $criteria);
            }
        }
        $this->modx->cacheManager->flushPermissions();
        $this->permissionCache = [];
    }

    /**
     * Berechtigung eines Manager-Benutzers im Kontext mgr.
     * Im Manager selbst gilt $modx->hasPermission(). Auf der Website (Button, Connector) prüft MODX nur den
     * aktuellen, anonymen Benutzer; dort wird die Regel von MODX nachgebildet: Sudo darf alles; sonst eine
     * Kontext-Richtlinie für mgr an einer seiner Gruppen, in der er eine Rolle mit mindestens dieser Autorität
     * hat (kleinere Zahl = mehr Rechte), und die Richtlinie enthält die Berechtigung.
     */
    public function hasManagerPermission(?modUser $user, string $permission): bool
    {
        if (!$user) {
            return false;
        }
        if ($user->get('sudo')) {
            return true;
        }
        if ($this->modx->context && $this->modx->context->get('key') === 'mgr' && $this->modx->user
            && (int) $this->modx->user->get('id') === (int) $user->get('id')) {
            return $this->modx->hasPermission($permission);
        }
        $cacheKey = $user->get('id') . ':' . $permission;
        if (isset($this->permissionCache[$cacheKey])) {
            return $this->permissionCache[$cacheKey];
        }
        $allowed = false;
        $query = $this->modx->newQuery(modAccessContext::class);
        $query->innerJoin(modUserGroupMember::class, 'Member', [
            'Member.user_group = modAccessContext.principal',
            'Member.member' => (int) $user->get('id'),
        ]);
        $query->innerJoin(modUserGroupRole::class, 'Role', 'Role.id = Member.role');
        $query->innerJoin(modAccessPolicy::class, 'Policy', 'Policy.id = modAccessContext.policy');
        $query->where([
            'modAccessContext.target' => 'mgr',
            'modAccessContext.principal_class' => modUserGroup::class,
        ]);
        $query->select(['modAccessContext.authority', 'Role.authority AS role_authority', 'Policy.data']);
        if ($query->prepare() && $query->stmt->execute()) {
            foreach ($query->stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                $data = json_decode((string) $row['data'], true);
                if ((int) $row['role_authority'] <= (int) $row['authority'] && !empty($data[$permission])) {
                    $allowed = true;
                    break;
                }
            }
        }

        return $this->permissionCache[$cacheKey] = $allowed;
    }

    /**
     * Eigenes CSRF-Token des Extras in der Session, für Manager-Benutzer und Besucher gleich.
     * Das Manager-Token (modx.mgr.user.token) gehört nicht ins HTML der Website.
     */
    public function getCsrfToken(): string
    {
        if (empty($_SESSION['sitefeedback.csrf'])) {
            $_SESSION['sitefeedback.csrf'] = bin2hex(random_bytes(16));
        }

        return (string) $_SESSION['sitefeedback.csrf'];
    }

    /** Ohne anonyme Sessions (anonymous_sessions = Nein) können Besucher ohne Login nichts senden. */
    public function anonymousSessionsEnabled(): bool
    {
        return (bool) $this->modx->getOption('anonymous_sessions', null, true);
    }

    /**
     * Bremse für Meldungen ohne Login: je IP höchstens eine alle 10 Sekunden und 10 pro Stunde, insgesamt
     * höchstens 100 pro Tag. Gibt true zurück, wenn die Meldung abgewiesen werden soll.
     */
    public function rateLimited(): bool
    {
        $cache = $this->modx->cacheManager;
        $options = [\xPDO\xPDO::OPT_CACHE_KEY => 'sitefeedback'];
        $now = time();
        $ipKey = 'rate/ip-' . md5((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        $hits = array_filter((array) $cache->get($ipKey, $options), static function ($t) use ($now) {
            return $t > $now - 3600;
        });
        $dayKey = 'rate/day-' . date('Ymd');
        $day = (int) $cache->get($dayKey, $options);
        if (($hits && max($hits) > $now - 10) || count($hits) >= 10 || $day >= 100) {
            return true;
        }
        $hits[] = $now;
        $cache->set($ipKey, $hits, 3600, $options);
        $day++;
        $cache->set($dayKey, $day, 86400, $options);

        return false;
    }

    /* ------------------------------------------------------------------ */
    /* Sichtbarkeit                                                        */
    /* ------------------------------------------------------------------ */

    /** Eingestellte Sichtbarkeit (sitefeedback.visibility): all, manager oder off; Unbekanntes (auch das frühere „link“) gilt als manager. */
    public function visibilitySetting(): string
    {
        $value = strtolower(trim((string) $this->option('visibility', 'manager')));

        return in_array($value, self::VISIBILITIES, true) ? $value : 'manager';
    }

    /**
     * Wirksame Sichtbarkeit: „all“ gilt nur auf öffentlichen Hosts (sitefeedback.visibility_hosts),
     * sonst wie „manager“. So wird Live nicht öffentlich, auch wenn die Einstellung per Gitify mitwandert.
     * Der Host kommt aus der Anfrage: Der Server darf nur seine eigenen Hostnamen beantworten (Standard-Vhost).
     */
    public function visibility(): string
    {
        $value = $this->visibilitySetting();

        return $value === 'all' && !$this->hostIsPublic() ? 'manager' : $value;
    }

    /** Aktueller Host (ohne Port) passt auf einen Eintrag in sitefeedback.visibility_hosts (Platzhalter * erlaubt). */
    public function hostIsPublic(): bool
    {
        return $this->hostMatches('visibility_hosts');
    }

    /**
     * Aktueller Host passt auf sitefeedback.off_hosts: Button dort ganz aus, auch im Manager, z. B. *.local,
     * wenn Meldungen nur auf dem Entwicklungsserver gesammelt werden. Wandert per Gitify mit und wirkt trotzdem
     * nur auf den genannten Hosts. Die Kommandozeile ist davon nicht betroffen.
     */
    public function hostIsOff(): bool
    {
        return $this->hostMatches('off_hosts');
    }

    /** Aktueller Host (ohne Port) passt auf einen Eintrag der Einstellung (kommagetrennt, Platzhalter * erlaubt). */
    private function hostMatches(string $key): bool
    {
        $host = (string) ($_SERVER['HTTP_HOST'] ?? parse_url((string) $this->modx->getOption('site_url'), PHP_URL_HOST));
        $host = strtolower(preg_replace('~:\d+$~', '', $host));
        foreach (explode(',', (string) $this->option($key, '')) as $pattern) {
            $pattern = strtolower(trim($pattern));
            if ($pattern !== '' && fnmatch($pattern, $host)) {
                return true;
            }
        }

        return false;
    }

    /** Button auf der Website: je nach Sichtbarkeit für alle oder nur für im Manager Angemeldete, nie auf Hosts aus off_hosts. */
    public function canSeeFrontend(?modUser $user): bool
    {
        if ($this->hostIsOff()) {
            return false;
        }
        switch ($this->visibility()) {
            case 'all':
                return true;
            case 'manager':
                return $user !== null;
        }

        return false;
    }

    /** Button im Manager: für alle Manager-Benutzer, außer bei Sichtbarkeit „off“ und auf Hosts aus off_hosts. */
    public function canUseManager(?modUser $user): bool
    {
        return $user !== null && $this->visibilitySetting() !== 'off' && !$this->hostIsOff();
    }

    /* ------------------------------------------------------------------ */
    /* Feedback anlegen                                                    */
    /* ------------------------------------------------------------------ */

    /**
     * @param array $feedback title, description, context (array), source (frontend|manager), type, priority, name
     * @param array $images   [['bytes' => …, 'ext' => 'png'], …]
     * @return int            ID der Meldung
     */
    public function submit(?modUser $user, array $feedback, array $images): int
    {
        $now = date('Y-m-d H:i:s');
        $types = $this->types();
        $type = in_array($feedback['type'] ?? '', $types, true) ? $feedback['type'] : ($types[0] ?? '');

        /** @var Item $item */
        $item = $this->modx->newObject(Item::class);
        $item->fromArray([
            'title' => $feedback['title'],
            'description' => $feedback['description'],
            'type' => $type,
            'priority' => ($feedback['priority'] ?? '') === 'high' ? 'high' : 'normal',
            'source' => $feedback['source'],
            'role' => $user ? ($this->canManage($user) ? 'admin' : 'editor') : 'guest',
            'user_id' => $user ? (int) $user->get('id') : 0,
            'reporter_name' => $user ? '' : mb_substr(trim((string) ($feedback['name'] ?? '')), 0, 100),
            'context' => $feedback['context'] + ['commit' => $this->gitCommit()],
            'images' => [],
            'status' => 'open',
            'createdon' => $now,
            'updatedon' => $now,
        ]);
        if (!$item->save()) {
            throw new \RuntimeException($this->lex('err.save'));
        }

        // Bilder schreiben; schlägt das fehl, wird die Meldung wieder entfernt (kein halber Eintrag, keine Doppel)
        $names = [];
        try {
            if ($images) {
                $dir = $this->filesPath((int) $item->get('id'));
                if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
                    throw new \RuntimeException($this->lex('err.files_dir'));
                }
                foreach ($images as $i => $image) {
                    $name = ($i + 1) . '.' . $image['ext'];
                    if (@file_put_contents($dir . $name, $image['bytes']) === false) {
                        throw new \RuntimeException($this->lex('err.files_dir'));
                    }
                    $names[] = $name;
                }
            }
        } catch (\Throwable $e) {
            $item->set('images', $names);
            $this->delete($item);
            throw $e;
        }
        $item->set('images', $names);
        $item->save();

        $this->notify($item);

        return (int) $item->get('id');
    }

    /** Kontext als Zeilen [Bezeichnung, Wert] für Verwaltungsseite, Markdown und Mail. */
    public function contextRows(Item $item): array
    {
        return $this->labelRows($this->contextValues($item));
    }

    /** Kontext als [Schlüssel => Wert] */
    private function contextValues(Item $item): array
    {
        $c = (array) $item->get('context');
        $selection = (array) ($c['selection'] ?? []);

        return [
            'type' => (string) $item->get('type'),
            'priority' => $item->get('priority') === 'high' ? $this->lex('cmp.priority_high') : '',
            'page' => self::safeUrl((string) ($c['url'] ?? '')),
            'resource' => isset($c['resourceId']) ? $c['resourceId'] . ' – ' . ($c['pagetitle'] ?? '') : '',
            'template' => $c['template'] ?? '',
            'context_key' => $c['contextKey'] ?? '',
            'area' => $selection['module'] ?? '',
            'selector' => isset($selection['selector']) ? '`' . $selection['selector'] . '`' : '',
            'area_text' => $selection['text'] ?? '',
            'viewport' => $c['viewport'] ?? '',
            'browser' => $c['userAgent'] ?? '',
            'source' => $this->lex('issue.source_' . ($item->get('source') === 'manager' ? 'manager' : 'frontend')),
            'reported_by' => $this->lex('issue.role_' . $item->get('role'))
                . ($item->get('reporter_name') !== '' ? ': ' . $item->get('reporter_name') : '')
                . ($item->get('user_id') ? ' (' . $this->lex('issue.user_id') . ' ' . $item->get('user_id') . ')' : ''),
            'commit' => $c['commit'] ?? '',
        ];
    }

    /**
     * Technische Details (ab 1.2.0): Element im Code, Breakpoint, Anzeige, Konsolenfehler.
     * Auf der Verwaltungsseite zum Aufklappen, im Markdown als eigener Abschnitt.
     */
    public function technicalRows(Item $item): array
    {
        $c = (array) $item->get('context');
        $module = (string) (((array) ($c['selection'] ?? []))['module'] ?? '');
        $orientation = (string) ($c['orientation'] ?? '');
        $rows = [
            'elements' => $module !== '' ? $this->elementsFor($module) : '',
            'breakpoint' => $c['breakpoint'] ?? '',
            'scroll' => isset($c['scroll']) ? $c['scroll'] . ' px' : '',
            'pixel_ratio' => isset($c['pixelRatio']) ? (string) $c['pixelRatio'] : '',
            'orientation' => in_array($orientation, ['portrait', 'landscape'], true) ? $this->lex('issue.orientation_' . $orientation) : '',
            'language' => $c['language'] ?? '',
            'errors' => isset($c['errors']) ? implode("\n", (array) $c['errors']) : '',
        ];

        return $this->labelRows($rows);
    }

    /** [Schlüssel => Wert] zu [Bezeichnung, Wert], leere Werte entfallen */
    private function labelRows(array $rows): array
    {
        $out = [];
        foreach ($rows as $key => $value) {
            if (trim((string) $value) !== '') {
                $out[] = [$this->lex('issue.' . $key), trim((string) $value)];
            }
        }

        return $out;
    }

    /** Mail an sitefeedback.notify_emails (kommagetrennt), wenn eingetragen. */
    private function notify(Item $item): void
    {
        $emails = array_filter(array_map('trim', explode(',', (string) $this->option('notify_emails', ''))), static function ($email) {
            return filter_var($email, FILTER_VALIDATE_EMAIL);
        });
        if (!$emails) {
            return;
        }
        $e = static function ($s): string {
            return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
        };
        $html = '<p>' . nl2br($e($item->get('description'))) . '</p><table>';
        foreach ($this->contextRows($item) as [$label, $value]) {
            $html .= '<tr><td><strong>' . $e($label) . '</strong></td><td>' . $e($value) . '</td></tr>';
        }
        $html .= '</table>';
        $html .= '<p><a href="' . $e($this->managerUrl()) . '">' . $e($this->lex('mail.open_manager')) . '</a></p>';

        /** @var modPHPMailer $mail */
        $mail = $this->modx->services->has('mail') ? $this->modx->services->get('mail') : new modPHPMailer($this->modx);
        $sender = (string) $this->modx->getOption('emailsender');
        $mail->set(modMail::MAIL_BODY, $html);
        $mail->set(modMail::MAIL_FROM, $sender);
        $mail->set(modMail::MAIL_FROM_NAME, (string) $this->modx->getOption('site_name'));
        $mail->set(modMail::MAIL_SENDER, $sender);
        $mail->set(modMail::MAIL_SUBJECT, $this->lex('mail.subject', ['site' => $this->modx->getOption('site_name'), 'title' => $item->get('title')]));
        foreach ($emails as $email) {
            $mail->address('to', $email);
        }
        $mail->setHTML(true);
        if (!$mail->send()) {
            $this->modx->log(modX::LOG_LEVEL_ERROR, '[SiteFeedback] ' . $this->lex('err.mail') . ' ' . $mail->mailer->ErrorInfo);
        }
        $mail->reset();
    }

    private function gitCommit(): string
    {
        $git = MODX_BASE_PATH . '../.git/';
        $head = @file_get_contents($git . 'HEAD');
        if (!$head) {
            return '';
        }
        $head = trim($head);
        if (strpos($head, 'ref: ') === 0) {
            $ref = substr($head, 5);
            $sha = @file_get_contents($git . $ref);
            if (!$sha && is_readable($git . 'packed-refs')) {
                foreach (file($git . 'packed-refs') as $line) {
                    if (substr(trim($line), -strlen($ref)) === $ref) {
                        $sha = strtok($line, ' ');
                        break;
                    }
                }
            }
            $head = trim((string) $sha);
        }

        return substr($head, 0, 8);
    }

    /* ------------------------------------------------------------------ */
    /* Verwaltungsseite                                                    */
    /* ------------------------------------------------------------------ */

    /**
     * Liste für die Verwaltungsseite. $scope: Bedingung aus scopeWhere() (leer = alle).
     * $internal = false (Stufen „view“ und „team“): Kommentare von der Kommandozeile (origin cli, z. B. Claude Code)
     * zählen nicht mit.
     */
    public function listItems(string $status = 'all', string $source = '', string $type = '', array $scope = [], bool $internal = true): array
    {
        $where = $scope;
        if ($type !== '') {
            $where['type'] = $type;
        }
        if (in_array($status, ['open', 'done'], true)) {
            $where['status'] = $status;
        }
        if (in_array($source, ['frontend', 'manager'], true)) {
            $where['source'] = $source;
        }
        $query = $this->sortQuery($this->modx->newQuery(Item::class, $where));
        $query->limit(500);
        $items = $this->modx->getCollection(Item::class, $query);

        // Kommentare aller Einträge in einer Abfrage zählen
        $counts = [];
        if ($items) {
            $count = $this->modx->newQuery(Comment::class, $this->commentWhere(['item:IN' => array_keys($items)], $internal));
            $count->select(['item', 'COUNT(*) AS total']);
            $count->groupby('item');
            if ($count->prepare() && $count->stmt->execute()) {
                foreach ($count->stmt->fetchAll(\PDO::FETCH_ASSOC) as $row) {
                    $counts[(int) $row['item']] = (int) $row['total'];
                }
            }
        }

        $rows = [];
        foreach ($items as $item) {
            $rows[] = [
                'id' => (int) $item->get('id'),
                'title' => (string) $item->get('title'),
                'status' => (string) $item->get('status'),
                'source' => (string) $item->get('source'),
                'role' => (string) $item->get('role'),
                'type' => (string) $item->get('type'),
                'priority' => (string) $item->get('priority'),
                'createdon' => (string) $item->get('createdon'),
                'comments' => $counts[(int) $item->get('id')] ?? 0,
            ];
        }

        return ['items' => $rows];
    }

    public function getItem(int $id): ?Item
    {
        $item = $this->modx->getObject(Item::class, $id);

        return $item instanceof Item ? $item : null;
    }

    /**
     * Bedingung für Kommentare: ohne $internal (Stufen „view“ und „team“) nur Kommentare aus MODX,
     * Kommentare von der Kommandozeile (origin cli) sehen nur Verwalter.
     */
    public function commentWhere(array $where, bool $internal): array
    {
        return $internal ? $where : $where + ['origin:!=' => 'cli'];
    }

    /** Eintrag mit Kontext und Kommentaren für die Detailansicht ($internal siehe commentWhere). */
    public function itemData(Item $item, bool $internal = true): array
    {
        $comments = [];
        $query = $this->modx->newQuery(Comment::class, $this->commentWhere(['item' => $item->get('id')], $internal));
        $query->sortby('createdon', 'ASC');
        foreach ($this->modx->getIterator(Comment::class, $query) as $comment) {
            $comments[] = [
                'id' => (int) $comment->get('id'),
                'author' => (string) $comment->get('author'),
                'origin' => (string) $comment->get('origin'),
                'body' => (string) $comment->get('body'),
                'createdon' => (string) $comment->get('createdon'),
            ];
        }

        $values = $this->contextValues($item);
        $values['selector'] = trim($values['selector'], '`'); // Backticks nur fürs Markdown

        return [
            'id' => (int) $item->get('id'),
            'title' => (string) $item->get('title'),
            'description' => (string) $item->get('description'),
            'status' => (string) $item->get('status'),
            'type' => (string) $item->get('type'),
            'priority' => (string) $item->get('priority'),
            'createdon' => (string) $item->get('createdon'),
            // sichtbar nur das Wichtigste (Art und Dringlichkeit stehen als Label am Titel), der Rest zum Aufklappen
            'context' => $this->labelRows(array_intersect_key($values, array_flip(['page', 'area', 'area_text', 'reported_by']))),
            'technical' => array_merge(
                $this->labelRows(array_diff_key($values, array_flip(['page', 'area', 'area_text', 'reported_by', 'type', 'priority']))),
                $this->technicalRows($item)
            ),
            'url' => self::safeUrl((string) (((array) $item->get('context'))['url'] ?? '')),
            'images' => (array) $item->get('images'),
            'comments' => $comments,
        ];
    }

    /**
     * Eintrag als Markdown, z. B. zum Einfügen in Claude Code.
     * $absolutePaths: Bilder als Dateipfade (Kommandozeile), sonst als Dateinamen.
     * Meldungen ohne Login sind als nicht vertrauenswürdige Eingabe gekennzeichnet.
     */
    public function markdown(Item $item, bool $absolutePaths = false): string
    {
        $md = '## #' . $item->get('id') . ' ' . $item->get('title') . ' (' . $this->lex('cmp.status_' . $item->get('status')) . ")\n\n";
        if ($item->get('role') === 'guest') {
            $md .= '> ' . $this->lex('issue.untrusted') . "\n\n";
        }
        $description = trim((string) $item->get('description'));
        $md .= ($description !== '' ? $description : '–') . "\n\n";
        $md .= '| ' . $this->lex('issue.context') . " | |\n|---|---|\n";
        foreach ($this->contextRows($item) as [$label, $value]) {
            $md .= '| ' . $label . ' | ' . str_replace(['|', "\n"], ['\|', ' '], $value) . " |\n";
        }
        $technical = $this->technicalRows($item);
        if ($technical) {
            $md .= "\n| " . $this->lex('issue.technical') . " | |\n|---|---|\n";
            foreach ($technical as [$label, $value]) {
                $md .= '| ' . $label . ' | ' . str_replace(['|', "\n"], ['\|', ' · '], $value) . " |\n";
            }
        }
        $images = (array) $item->get('images');
        if ($images) {
            $md .= "\n" . $this->lex('cmp.images') . ":\n";
            foreach ($images as $name) {
                $md .= '- ' . ($absolutePaths ? $this->filesPath((int) $item->get('id')) . $name : $name) . "\n";
            }
        }
        $query = $this->modx->newQuery(Comment::class, ['item' => $item->get('id')]);
        $query->sortby('createdon', 'ASC');
        $comments = $this->modx->getCollection(Comment::class, $query);
        if ($comments) {
            $md .= "\n" . $this->lex('cmp.comments') . ":\n";
            foreach ($comments as $comment) {
                $md .= '- ' . $comment->get('author') . ' (' . $comment->get('createdon') . '): '
                    . str_replace("\n", ' ', (string) $comment->get('body')) . "\n";
            }
        }

        return $md;
    }

    /**
     * Reihenfolge für Liste, Export und Widget: offene oben, dringende zuerst, dann neueste zuerst;
     * erledigte ganz unten, zuletzt erledigte zuerst.
     */
    public function sortQuery(xPDOQuery $query): xPDOQuery
    {
        $query->sortby('status', 'DESC'); // open vor done
        $query->sortby("IF(status = 'open' AND priority = 'high', 0, 1)", 'ASC');
        $query->sortby("IF(status = 'open', createdon, doneon)", 'DESC');
        $query->sortby('id', 'DESC');

        return $query;
    }

    /** Mehrere Einträge als Markdown (Export der Verwaltungsseite). */
    public function exportMarkdown(string $status = 'open', bool $absolutePaths = false): string
    {
        $where = in_array($status, ['open', 'done'], true) ? ['status' => $status] : [];
        $query = $this->sortQuery($this->modx->newQuery(Item::class, $where));
        $md = '# ' . $this->lex('cmp.export_heading', ['site' => $this->modx->getOption('site_name')]) . "\n\n";
        foreach ($this->modx->getIterator(Item::class, $query) as $item) {
            $md .= $this->markdown($item, $absolutePaths) . "\n";
        }

        return $md;
    }

    /** Pfad eines gespeicherten Bildes oder null. */
    public function imageFile(Item $item, string $name): ?string
    {
        if (!in_array($name, (array) $item->get('images'), true) || !preg_match('~^\d+\.(png|jpg|webp|gif)$~', $name)) {
            return null;
        }
        $file = $this->filesPath((int) $item->get('id')) . $name;

        return is_file($file) ? $file : null;
    }

    /** Erledigt bzw. wieder offen. */
    public function setStatus(Item $item, string $status): void
    {
        $done = $status === 'done';
        if ($done && $item->get('status') !== 'done') {
            $item->set('doneon', date('Y-m-d H:i:s'));
        } elseif (!$done) {
            $item->set('doneon', null);
        }
        $item->set('status', $done ? 'done' : 'open');
        $item->set('updatedon', date('Y-m-d H:i:s'));
        $item->save();
    }

    /** Kommentar speichern. Ohne Benutzer (Kommandozeile) zählt $author. */
    public function addComment(Item $item, ?modUser $user, string $body, string $author = 'CLI'): void
    {
        /** @var Comment $comment */
        $comment = $this->modx->newObject(Comment::class);
        $comment->fromArray([
            'item' => (int) $item->get('id'),
            'user_id' => $user ? (int) $user->get('id') : 0,
            'author' => $user ? (string) $user->get('username') : $author,
            'body' => $body,
            'origin' => $user ? 'modx' : 'cli',
            'createdon' => date('Y-m-d H:i:s'),
        ]);
        $comment->save();
        $item->set('updatedon', date('Y-m-d H:i:s'));
        $item->save();
    }

    /** Eintrag mit Kommentaren und Bildern löschen. */
    public function delete(Item $item): void
    {
        $id = (int) $item->get('id');
        if ($id > 0) {
            $dir = $this->filesRoot() . $id . '/';
            foreach ((array) $item->get('images') as $name) {
                if (is_file($dir . $name)) {
                    unlink($dir . $name);
                }
            }
            if (is_dir($dir)) {
                @rmdir($dir);
            }
        }
        $item->remove();
    }
}
