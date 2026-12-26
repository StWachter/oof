<?php

namespace AltchaCaptcha;

use AltchaOrg\Altcha\Algorithm\Pbkdf2;
use AltchaOrg\Altcha\Altcha;
use AltchaOrg\Altcha\CreateChallengeOptions;
use AltchaOrg\Altcha\Payload;
use AltchaOrg\Altcha\VerifySolutionOptions;
use MODX\Revolution\modX;
use xPDO\xPDO;

/**
 * altchaCaptcha – creates challenges and verifies solutions (ALTCHA, proof-of-work, self-hosted)
 *
 * The service is the interface for everything that wants to protect a form:
 * - FormIt: hook `altchaCaptcha` (calls verify())
 * - own snippets: $modx->services->get('altchacaptcha')->verify($_POST['altcha'])
 * - widget markup: snippet `altchaCaptchaWidget` or getWidget()
 * - challenges for the widget: assets/components/altchacaptcha/challenge.php (getChallenge())
 *
 * Without an HMAC key (altchacaptcha.hmac_key, created on install) the protection is off:
 * no widget, verify() accepts everything and writes a warning to the error log.
 *
 * @package altchacaptcha
 */
class Service
{
    public const VERSION = '1.0.1';

    /** Cache partition for challenges already used */
    private const CACHE_KEY = 'altchacaptcha';

    public modX $modx;

    /** @var array<string, mixed> */
    private array $config;

    /**
     * @param array<string, mixed> $config overrides system settings (keys without prefix, e.g. cost)
     */
    public function __construct(modX $modx, array $config = [])
    {
        $this->modx = $modx;
        $defaults = [
            'hmac_key' => '',
            'expires' => 1200,
            'cost' => 1000,
            'counter' => 1000,
            'min_seconds' => 0,
            'field' => 'altcha',
            'display' => 'invisible',
            'auto' => 'onfocus',
            'workers' => 2,
            'widget_config' => '{"hideLogo":true,"hideFooter":true}',
            'load' => 'lazy',
            'challenge_url' => '',
        ];
        foreach ($defaults as $key => $default) {
            $this->config[$key] = $config[$key] ?? $modx->getOption('altchacaptcha.' . $key, null, $default);
        }
        $this->config['assets_url'] = $config['assets_url']
            ?? $modx->getOption('altchacaptcha.assets_url', null, $modx->getOption('assets_url') . 'components/altchacaptcha/');
        $this->config['assets_path'] = $config['assets_path']
            ?? $modx->getOption('altchacaptcha.assets_path', null, $modx->getOption('assets_path') . 'components/altchacaptcha/');
        $this->modx->lexicon->load('altchacaptcha:default');
    }

    public function getOption(string $key, mixed $default = null): mixed
    {
        return $this->config[$key] ?? $default;
    }

    /** Set up, i.e. an HMAC key is present? */
    public function isEnabled(): bool
    {
        return trim((string) $this->config['hmac_key']) !== '';
    }

    /**
     * New signed challenge for the widget (response of challenge.php).
     * The counter lies randomly between half and the full value of altchacaptcha.counter,
     * the creation time is signed in data.t (for the time trap altchacaptcha.min_seconds).
     *
     * @return array<string, mixed>
     */
    public function getChallenge(): array
    {
        $max = max(10, (int) $this->config['counter']);
        $challenge = $this->altcha()->createChallenge(new CreateChallengeOptions(
            algorithm: new Pbkdf2(),
            cost: max(1, (int) $this->config['cost']),
            counter: random_int(intdiv($max, 2), $max),
            data: ['t' => time()],
            expiresAt: time() + max(60, (int) $this->config['expires']),
        ));

        return $challenge->toArray();
    }

    /**
     * Verifies the solution from the form field (default: altcha). Each challenge is accepted only once.
     *
     * @param string|null $payload value of the hidden field as sent by the widget (base64)
     * @param string $source only for the log, e.g. form name
     */
    public function verify(?string $payload, string $source = ''): Result
    {
        if (!$this->isEnabled()) {
            $this->modx->log(xPDO::LOG_LEVEL_WARN, '[altchaCaptcha] Not set up (altchacaptcha.hmac_key is empty) – '
                . ($source !== '' ? $source . ' ' : '') . 'accepted without check.');

            return new Result(true, 'disabled');
        }
        $payload = trim((string) $payload);
        if ($payload === '') {
            return $this->fail('missing');
        }

        try {
            $parsed = Payload::fromBase64($payload);
            $result = $this->altcha()->verifySolution(new VerifySolutionOptions(
                algorithm: new Pbkdf2(),
                payload: $parsed,
            ));
        } catch (\Throwable $e) {
            return $this->fail('invalid');
        }

        if ($result->expired) {
            return $this->fail('expired');
        }
        if (!$result->verified) {
            return $this->fail('invalid');
        }

        $params = $parsed->challenge->parameters;
        $minSeconds = (int) $this->config['min_seconds'];
        $created = (int) ($params->data['t'] ?? 0);
        if ($minSeconds > 0 && $created > 0 && time() - $created < $minSeconds) {
            return $this->fail('too_fast');
        }

        // Replay protection: remember the signature until the challenge expires
        $key = 'used/' . hash('sha256', (string) $parsed->challenge->signature);
        $options = [xPDO::OPT_CACHE_KEY => self::CACHE_KEY];
        if ($this->modx->cacheManager->get($key, $options)) {
            return $this->fail('replay');
        }
        $ttl = max(60, (int) ceil((float) ($params->expiresAt ?: time() + 3600) - time()) + 60);
        $used = time();
        $this->modx->cacheManager->set($key, $used, $ttl, $options);

        return new Result(true, 'verified');
    }

    /**
     * Widget markup (chunk altchaCaptchaWidget or &tpl); registers the scripts for load=lazy/eager.
     *
     * @param array<string, mixed> $properties override the settings: display, auto, workers,
     *        language, name, configuration (JSON), load (lazy|eager|none), tpl, msgWaiting/msgError
     *        (status texts instead of the lexicon); further properties go to the chunk as placeholders
     */
    public function getWidget(array $properties = []): string
    {
        if (!$this->isEnabled()) {
            return '';
        }
        $get = fn (string $key, mixed $default) => ($properties[$key] ?? '') !== '' ? $properties[$key] : $default;
        $load = (string) $get('load', $this->config['load']);
        // de_AT → de-AT: the widget only understands the hyphen when matching its translations
        $language = str_replace('_', '-', (string) $get('language', $this->modx->getOption('cultureKey', null, 'en')));
        $assets = $this->config['assets_url'];

        if ($load === 'lazy' || $load === 'eager') {
            $this->modx->regClientScript('<script src="' . $assets . 'js/altchacaptcha.js?v=' . self::VERSION . '" defer></script>', true);
        }
        if ($load === 'eager') {
            $this->modx->regClientStartupScript('<script type="module" src="' . $assets . 'js/altcha.min.js?v=' . self::VERSION . '"></script>', true);
            $file = $this->getLanguageFile($language);
            if ($file !== '') {
                $this->modx->regClientStartupScript('<script type="module" src="' . $assets . 'js/i18n/' . $file . '.js?v=' . self::VERSION . '"></script>', true);
            }
        }

        $configuration = (string) $get('configuration', $this->config['widget_config']);
        if (json_decode($configuration) === null) {
            $configuration = '{}';
        }
        $placeholders = [
            'challengeUrl' => (string) ($this->config['challenge_url'] ?: $assets . 'challenge.php'),
            'name' => (string) $get('name', $this->config['field']),
            'display' => (string) $get('display', $this->config['display']),
            'auto' => (string) $get('auto', $this->config['auto']),
            'workers' => (int) $get('workers', $this->config['workers']),
            'language' => $language,
            'configuration' => $configuration,
            'msgWaiting' => (string) $get('msgWaiting', $this->modx->lexicon('altchacaptcha.status.waiting')),
            'msgError' => (string) $get('msgError', $this->modx->lexicon('altchacaptcha.status.error')),
        ];
        $placeholders = array_map(fn ($value) => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'), $placeholders);

        // Further properties go unchanged to the own chunk as placeholders (e.g. id, error)
        $reserved = ['tpl', 'load'];
        foreach ($properties as $key => $value) {
            if (is_string($key) && !isset($placeholders[$key]) && !in_array($key, $reserved, true) && is_scalar($value)) {
                $placeholders[$key] = (string) $value;
            }
        }

        return (string) $this->modx->getChunk((string) $get('tpl', 'altchaCaptchaWidget'), $placeholders);
    }

    /**
     * Widget translation in js/i18n/ for a language (file name without .js), empty for English
     * (built in) and languages without a translation. Same order as in altchacaptcha.js:
     * exact (pt-br), base language (de-at → de), main variant (fr → fr-fr), first variant (zh → zh-cn).
     */
    public function getLanguageFile(string $language): string
    {
        $lang = strtolower(str_replace('_', '-', trim($language)));
        $base = explode('-', $lang)[0];
        if ($lang === '' || $base === 'en') {
            return '';
        }
        $available = array_map(fn (string $file) => basename($file, '.js'), glob($this->config['assets_path'] . 'js/i18n/*.js') ?: []);
        foreach ([$lang, $base, $base . '-' . $base] as $code) {
            if (in_array($code, $available, true)) {
                return $code;
            }
        }
        foreach ($available as $code) {
            if (explode('-', $code)[0] === $base) {
                return $code;
            }
        }

        return '';
    }

    private function fail(string $reason): Result
    {
        $message = $this->modx->lexicon($reason === 'missing' ? 'altchacaptcha.error.missing' : 'altchacaptcha.error.failed');

        return new Result(false, $reason, $message);
    }

    private function altcha(): Altcha
    {
        return new Altcha(hmacSignatureSecret: trim((string) $this->config['hmac_key']));
    }
}
