<?php

namespace modmore\SiteDashClient\Package;

use modmore\SiteDashClient\CommandInterface;
use modX;

class Purge implements CommandInterface
{
    /** @var modX */
    protected $modx;

    /** @var string */
    protected $packageName;

    /** @var array */
    protected $log = [];

    public function __construct(modX $modx, $packageName = '*')
    {
        $this->modx = $modx;
        $name = trim((string)$packageName);
        $this->packageName = $name !== '' ? $name : '*';
    }

    public function run()
    {
        $modxLogs = [];
        $this->modx->setLogLevel(modX::LOG_LEVEL_INFO);
        $this->modx->setLogTarget([
            'target' => 'ARRAY_EXTENDED',
            'options' => [
                'var' => &$modxLogs,
            ],
        ]);

        $this->modx->user = $this->modx->newObject('modUser');
        $this->modx->user->set('username', 'SiteDash');
        $this->modx->user->setSudo(true);
//        if (!$this->ensureManagerUser()) {
//            http_response_code(500);
//            echo json_encode([
//                'success' => false,
//                'message' => 'Unable to run package purge: no active sudo user found in MODX.',
//                'log' => $this->log,
//            ], JSON_PRETTY_PRINT);
//            return;
//        }

        $response = $this->modx->runProcessor('workspace/packages/purge', [
            'packagename' => $this->packageName,
        ]);

        $this->copyLogs($modxLogs);

        if ($response === false || $response === null) {
            http_response_code(500);
            echo json_encode([
                'success' => false,
                'message' => 'Package purge processor could not be loaded.',
                'log' => $this->log,
            ], JSON_PRETTY_PRINT);
            return;
        }

        $success = false;
        $message = '';

        if (is_object($response) && method_exists($response, 'isError')) {
            $success = !$response->isError();
            $message = $response->getMessage();
        } elseif (is_array($response)) {
            $success = !empty($response['success']);
            $message = isset($response['message']) ? (string)$response['message'] : '';
        }

        if (!$success && $message === '') {
            $message = 'Package purge failed.';
        }

        http_response_code($success ? 200 : 500);
        echo json_encode([
            'success' => $success,
            'message' => $message,
            'package' => $this->packageName,
            'log' => $this->log,
        ], JSON_PRETTY_PRINT);
    }

    /**
     * Run processors as a sudo manager user (pull.php has no interactive session).
     *
     * @return bool
     */
    protected function ensureManagerUser()
    {
        if ($this->modx->user && (int)$this->modx->user->get('id') > 0) {
            return true;
        }

        $user = $this->modx->getObject('modUser', ['sudo' => true, 'active' => true]);
        if (!$user) {
            return false;
        }

        $this->modx->user = $user;
        return true;
    }

    /**
     * @param array $logs
     */
    protected function copyLogs(array $logs)
    {
        foreach ($logs as $log) {
            $msg = $log['msg'];
            $msg = str_replace([MODX_CORE_PATH, MODX_BASE_PATH], ['{core_path}', '{base_path}'], $msg);
            $this->log[] = [
                'timestamp' => time(),
                'message' => "[{$log['level']}] {$msg}",
            ];
        }
    }
}
