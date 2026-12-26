<?php

namespace AltchaCaptcha;

/**
 * Result of Service::verify()
 *
 * reason: verified | disabled | missing | invalid | expired | replay | too_fast
 * message: error message for the form (lexicon), empty if ok
 *
 * @package altchacaptcha
 */
final class Result
{
    public function __construct(
        public readonly bool $ok,
        public readonly string $reason,
        public readonly string $message = '',
    ) {
    }
}
