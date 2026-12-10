<?php

namespace App\Command;

use App\Feature\DataImport\Application\DemoData;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputArgument, InputInterface};
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\When;

#[When(env: 'dev')]
#[When(env: 'test')]
#[AsCommand(name: 'evolwars:demo', description: 'Genera o retira los datos de demostración basados en v1.')]
/** Creates or removes the isolated development demo dataset. */
final class ManageDemoData extends Command
{
    public function __construct(private DemoData $demo)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('action', InputArgument::REQUIRED, 'Acción (seed o remove)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $counts = match ($input->getArgument('action')) {
            'seed' => $this->demo->seed(),
            'remove' => $this->demo->remove(),
            default => null,
        };
        if ($counts === null) {
            $output->writeln('Acción no válida. Usa seed o remove.');
            return Command::INVALID;
        }
        foreach ($counts as $kind => $count) {
            $output->writeln("$kind: $count");
        }
        if (!$counts) {
            $output->writeln('No hay datos de demostración.');
        }
        return Command::SUCCESS;
    }
}
