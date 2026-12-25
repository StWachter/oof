<?php

namespace modmore\SiteDashClient;

class Refresh implements CommandInterface {
    protected $modx;
    protected $params = array();

    public function __construct(\modX $modx, array $params)
    {
        $this->modx = $modx;
        $this->params = $params;
    }

    public function run()
    {
        $data = [];
        $data['client'] = \SiteDashClient::VERSION;
        $data['client_options'] = [
            'supports_return_push' => false,
            'supports_async_execute' => false,
        ];
        $data['modx'] = $this->getMODXData();
        $data['server'] = $this->getServerInformation();
        $data['packages'] = $this->getPackages();
        $data['health'] = $this->getHealth();

        // Output the requested info
        http_response_code(200);
        echo json_encode([
            'success' => true,
            'data' => $data,
        ], JSON_PRETTY_PRINT);
    }

    protected function getMODXData()
    {
        $data = [];
        $data['version'] = include MODX_CORE_PATH . 'docs/version.inc.php';
        $data['version_db'] = $this->modx->getOption('settings_version', null, 'n/a');
        $data['client_url'] = $this->modx->getOption('sitedashclient.assets_url', null, $this->modx->getOption('assets_url') . 'components/sitedashclient/') . 'pull.php';
        $data['site_name'] = $this->modx->getOption('site_name');
        $data['manager_url'] = $this->modx->getOption('manager_url');
        $data['core_outside_root'] = strpos(MODX_CORE_PATH, MODX_BASE_PATH) === false;
        $data['core_folder'] = $data['core_outside_root'] ? false : substr(MODX_CORE_PATH, strlen(MODX_BASE_PATH));
        $data['core_path'] = MODX_CORE_PATH;
        $data['base_path'] = MODX_BASE_PATH;
        $data['base_url'] = MODX_BASE_URL;
        $data['assets_url'] = MODX_ASSETS_URL;
        $data['connectors_path'] = MODX_CONNECTORS_PATH;
        $data['connectors_url'] = MODX_CONNECTORS_URL;
        $data['manager_language'] = $this->modx->getOption('manager_language');
        $data['which_editor'] = $this->modx->getOption('which_editor');

        // Support custom error log names/paths
        $filename = $this->modx->getOption('error_log_filename', null, 'error.log', true);
        $filepath = $this->modx->getOption('error_log_filepath', null, $this->modx->getCachePath() . 'logs/', true);
        $errorFile = rtrim($filepath, '/') . '/' . $filename;
        $data['error_log_size'] = file_exists($errorFile) ? filesize($errorFile) : 0;

        $data['users'] = $this->modx->getCount('modUser');
        $data['users_sudo'] = $this->modx->getCount('modUser', ['sudo' => true]);
        $data['users_sudo_usernames'] = [];
        $c = $this->modx->newQuery('modUser');
        $c->select($this->modx->getSelectColumns('modUser', 'modUser', '', ['id', 'username']));
        $c->where(['sudo' => true]);
        foreach ($this->modx->getIterator('modUser', $c) as $sudoUser) {
            $data['users_sudo_usernames'][] = $sudoUser->get('username');
        }
        return $data;
    }

    protected function getServerInformation()
    {
        $data = [];
        $data['php_version'] = PHP_VERSION;
        $data['php_binary'] = $this->getPhpBinary();
        $data['php_builddate'] = $this->getPhpBuildDate();
        $data['php_extensions'] = function_exists('get_loaded_extensions') ? get_loaded_extensions() : [];

        global $database_dsn;
        $data['database_dsn'] = isset($database_dsn) ? $database_dsn : '';
        $data['database_table_prefix'] = $this->modx->getOption('table_prefix');

        $connection =& $this->modx->getConnection();
        if ($connection && $pdoInstance = $connection->pdo) {
            $data['pdo_driver'] = $pdoInstance->getAttribute(\PDO::ATTR_DRIVER_NAME);
            $data['pdo_client_version'] = $pdoInstance->getAttribute(\PDO::ATTR_CLIENT_VERSION);
            $data['pdo_server_version'] = $pdoInstance->getAttribute(\PDO::ATTR_SERVER_VERSION);
            $data['database_server_info'] = $pdoInstance->getAttribute(\PDO::ATTR_SERVER_INFO);
        }

        $data['disk_free_space'] = function_exists('disk_free_space') ? @disk_free_space(MODX_BASE_PATH) : false;
        $data['disk_total_space'] = function_exists('disk_total_space') ? @disk_total_space(MODX_BASE_PATH) : false;
        $data['memory_limit'] = ini_get('memory_limit');
        $data['max_execution_time'] = ini_get('max_execution_time');
        $data['session_gc_probability'] = (int)ini_get('session.gc_probability');
        $data['session_gc_divisor'] = (int)ini_get('session.gc_divisor');

        $data['server_addr'] = array_key_exists('SERVER_ADDR', $_SERVER) ? $_SERVER['SERVER_ADDR'] : null;
        $data['server_name'] = array_key_exists('SERVER_NAME', $_SERVER) ? $_SERVER['SERVER_NAME'] : null;
        $data['server_software'] = array_key_exists('SERVER_SOFTWARE', $_SERVER) ? $_SERVER['SERVER_SOFTWARE'] : null;
        $data['server_protocol'] = array_key_exists('SERVER_PROTOCOL', $_SERVER) ? $_SERVER['SERVER_PROTOCOL'] : null;

        $data['https'] = array_key_exists('HTTPS', $_SERVER) ? $_SERVER['HTTPS'] : null;

        return $data;
    }

    /**
     * Best-effort path to the running PHP binary.
     *
     * PHP_BINARY is set for CLI and many FPM/CGI builds. $_SERVER['_'] is often
     * set for CGI/FPM as well, but is usually unset under mod_php. When both are
     * missing, /proc/self/exe on Linux is a single readlink (no path guessing).
     *
     * @return string
     */
    protected function getPhpBinary()
    {
        $sources = array();

        if (defined('PHP_BINARY') && PHP_BINARY !== '') {
            $sources[] = PHP_BINARY;
        }
        if (!empty($_SERVER['_']) && is_string($_SERVER['_'])) {
            $sources[] = $_SERVER['_'];
        }
        foreach (array('PHP_BINARY', 'PHP_PEAR_PHP_BIN') as $envKey) {
            $envValue = getenv($envKey);
            if (is_string($envValue) && $envValue !== '') {
                $sources[] = $envValue;
            }
        }
        if (DIRECTORY_SEPARATOR === '/') {
            $exe = @readlink('/proc/self/exe');
            if (is_string($exe) && $exe !== '') {
                $sources[] = $exe;
            }
        }

        foreach ($sources as $candidate) {
            $binary = $this->normalizePhpBinaryPath($candidate);
            if ($binary !== '' && $this->looksLikePhpBinary($binary)) {
                return $binary;
            }
        }

        return '';
    }

    /**
     * @param mixed $path
     * @return string
     */
    protected function normalizePhpBinaryPath($path)
    {
        if (!is_string($path)) {
            return '';
        }
        $path = trim($path);
        if ($path === '') {
            return '';
        }
        if (strpos($path, ' (deleted)') !== false) {
            $path = str_replace(' (deleted)', '', $path);
        }
        $real = @realpath($path);
        if (is_string($real) && $real !== '') {
            return $real;
        }
        return $path;
    }

    /**
     * @param string $path
     * @return bool
     */
    protected function looksLikePhpBinary($path)
    {
        $base = strtolower(basename($path));
        if ($base === '' || strpos($base, 'php') === false) {
            return false;
        }
        if (strpos($base, 'httpd') !== false || strpos($base, 'apache') !== false) {
            return false;
        }
        return true;
    }

    /**
     * PHP 8.5+ exposes PHP_BUILD_DATE; older versions fall back to phpinfo().
     *
     * @return string
     */
    protected function getPhpBuildDate()
    {
        if (defined('PHP_BUILD_DATE')) {
            $buildDate = constant('PHP_BUILD_DATE');
            if (is_string($buildDate) && $buildDate !== '') {
                return preg_replace('/\s+/', ' ', trim($buildDate));
            }
        }

        if (!$this->isFunctionEnabled('phpinfo')) {
            return '';
        }

        $info = '';
        $level = ob_get_level();
        ob_start();
        try {
            @phpinfo(INFO_GENERAL);
            $info = ob_get_contents();
        } catch (\Exception $e) {
            $info = '';
        }
        while (ob_get_level() > $level) {
            ob_end_clean();
        }

        if (!is_string($info) || $info === '') {
            return '';
        }

        $info = str_ireplace(array('</tr>', '<br>', '<br/>', '<br />'), "\n", $info);
        $plain = html_entity_decode(strip_tags($info), ENT_QUOTES, 'UTF-8');
        if (preg_match('/Build Date\s*(?:=>)?\s*([A-Za-z]{3}\s+\d{1,2}\s+\d{4}\s+\d{2}:\d{2}:\d{2})/', $plain, $matches)) {
            return preg_replace('/\s+/', ' ', trim($matches[1]));
        }

        return '';
    }

    /**
     * @param string $function
     * @return bool
     */
    protected function isFunctionEnabled($function)
    {
        if (!function_exists($function)) {
            return false;
        }

        $disabled = ini_get('disable_functions');
        if (is_string($disabled) && $disabled !== '') {
            $list = array_map('trim', explode(',', strtolower($disabled)));
            if (in_array(strtolower($function), $list, true)) {
                return false;
            }
        }

        $suhosin = ini_get('suhosin.executor.func.blacklist');
        if (is_string($suhosin) && $suhosin !== '') {
            $list = array_map('trim', explode(',', strtolower($suhosin)));
            if (in_array(strtolower($function), $list, true)) {
                return false;
            }
        }

        return true;
    }

    protected function getPackages()
    {
        $data = [
            'providers' => [],
            'packages' => [],
        ];

        /** @var \modTransportProvider $provider */
        foreach ($this->modx->getIterator('transport.modTransportProvider') as $provider) {
            $data['providers'][] = [
                'id' => $provider->get('id'),
                'name' => $provider->get('name'),
                'service_url' => $provider->get('service_url'),
                'username' => $provider->get('username'),
            ];
        }

        /** @var \modTransportPackage $package */
        foreach ($this->modx->getIterator('transport.modTransportPackage') as $package) {
            $name = $package->get('package_name');
            $name = strtolower($name);
            if (!array_key_exists($name, $data['packages'])) {
                $data['packages'][$name] = [];
            }
            $data['packages'][$name][] = $package->get([
                'signature',
                'created',
                'updated',
                'installed',
                'state',
                'provider',
                'package_name',
                'version_major',
                'version_minor',
                'version_patch',
                'release',
                'release_index',
            ]);
        }

        return $data;
    }

    protected function getHealth()
    {
        $health = [];

        $skipHealth = array_key_exists('skip_session_health', $this->params) ? (bool)$this->params['skip_session_health'] : false;
        $skipOtherHealth = array_key_exists('skip_other_health_checks', $this->params) ? (bool)$this->params['skip_other_health_checks'] : false;

        $name = $this->modx->getTableName('modSession');
        if (($skipHealth === false) && $statusQuery = $this->modx->query('CHECK TABLE ' . $name)) {
            $status = $statusQuery->fetchAll(\PDO::FETCH_ASSOC);
            $i = [];
            foreach ($status as $s) {
                $i[$s['Msg_type']] = $s['Msg_text'];
            }
            $health['session_table'] = json_encode($i);
        }

        if ($skipOtherHealth === false) {
            $c = 'SELECT TABLE_ROWS, DATA_LENGTH, INDEX_LENGTH FROM information_schema.TABLES WHERE table_schema = ' . $this->modx->quote($this->modx->connection->config['dbname']) . ' AND table_name = ' . $this->modx->quote(trim($name, '`'));

            if ($sizeQuery = $this->modx->query($c)) {
                $rows = $sizeQuery->fetchAll(\PDO::FETCH_ASSOC);
                $health['session_sizes'] = reset($rows);
            }

            if ($lastQuery = $this->modx->query('SELECT access FROM ' . $name . ' ORDER BY access ASC LIMIT 1')) {
                $health['session_oldest'] = $lastQuery->fetchColumn();
            }
        }

        return $health;
    }
}
