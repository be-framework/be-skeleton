<?php

declare(strict_types=1);

namespace Be\App\Becoming;

use Be\Framework\Becoming;
use Be\Framework\BecomingInterface;
use DateTimeImmutable;
use Koriym\SemanticLogger\SemanticLoggerInterface;
use Override;

use function dirname;
use function file_put_contents;
use function json_encode;

use const JSON_PRETTY_PRINT;
use const JSON_UNESCAPED_SLASHES;
use const LOCK_EX;

final class DevBecoming implements BecomingInterface
{
    public function __construct(
        private readonly Becoming $becoming,
        private readonly SemanticLoggerInterface $logger,
    ) {
    }

    #[Override]
    public function __invoke(object $input): object
    {
        try {
            return ($this->becoming)($input);
        } finally {
            // Always emit the semantic log — failed runs are exactly the ones
            // we most want to inspect via `composer stree`.
            $this->writeLog();
        }
    }

    private function writeLog(): void
    {
        $json = json_encode($this->logger->flush(), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            return;
        }

        $timestamp = (new DateTimeImmutable())->format('Y-m-d_H-i-s-u');
        file_put_contents(dirname(__DIR__, 2) . "/var/log/{$timestamp}.json", $json, LOCK_EX);
    }
}
