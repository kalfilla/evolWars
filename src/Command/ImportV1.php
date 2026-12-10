<?php

namespace App\Command;

use App\Feature\DataImport\Application\LegacyV1Import;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputInterface, InputOption};
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(name: 'evolwars:import:v1', description: 'Importa una instantánea del histórico v1 a la base v3.')]
/** Runs the one-time import of preserved historical v1 records. */
final class ImportV1 extends Command
{
    public function __construct(private LegacyV1Import $import)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addOption('source-db', null, InputOption::VALUE_REQUIRED, 'Base de la referencia v1 en el mismo PostgreSQL', 'evolwars_legacy');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $counts = $this->import->run($input->getOption('source-db'));
        foreach ($counts as $kind => $count) {
            $output->writeln("$kind: $count");
        }
        return Command::SUCCESS;
    }
}
