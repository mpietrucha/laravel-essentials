<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Macro\Console\Commands;

use Illuminate\Support\Facades\Process;
use Mpietrucha\Laravel\Essentials\Console\Command;

class ClearMixinCacheCommand extends Command
{
    /**
     * @var string
     */
    #[\Override]
    protected $signature = 'essentials:clear-mixin-cache';

    /**
     * @var string
     */
    #[\Override]
    protected $description = 'Clear all generated mixin cache files';

    public function handle(): void
    {
        Process::run(['vendor/bin/phpstan', 'clear-result-cache']);

        $this->callSilently(GenerateMixinAnalyzersCommand::class, ['--flush' => true]);

        $this->info('Mixin cache files cleared successfully.');
    }
}
