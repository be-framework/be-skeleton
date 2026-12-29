<?php

declare(strict_types=1);

namespace Be\App;

use Be\App\Final\Hello;
use Be\App\Input\HelloInput;
use Be\App\Module\DevModule;
use Be\Framework\BecomingInterface;
use PHPUnit\Framework\TestCase;
use Ray\Di\Injector;

use function array_diff;
use function array_map;
use function array_values;
use function dirname;
use function file_get_contents;
use function glob;
use function json_decode;
use function unlink;

use const JSON_THROW_ON_ERROR;

final class DevModuleTest extends TestCase
{
    public function testWritesSemanticLog(): void
    {
        $pattern = dirname(__DIR__) . '/var/log/*.json';
        $before = glob($pattern);
        $becoming = (new Injector(new DevModule()))->getInstance(BecomingInterface::class);

        $final = $becoming(new HelloInput('World'));

        $written = array_values(array_diff(glob($pattern), $before));
        $logs = array_map(static fn (string $file): array => json_decode(file_get_contents($file), true, flags: JSON_THROW_ON_ERROR), $written);
        array_map(unlink(...), $written);

        $this->assertInstanceOf(Hello::class, $final);
        $this->assertCount(1, $logs);
        $this->assertNotEmpty($logs[0]['log']);
    }
}
