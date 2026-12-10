<?php

namespace App\Command;

use App\Core\Api\Input;
use App\Feature\Users\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\{InputArgument, InputInterface};
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\Question;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'evolwars:create-admin', description: 'Crea una cuenta de superadministración.')]
/** Creates the initial global administrator account interactively. */
final class CreateAdmin extends Command
{
    public function __construct(private EntityManagerInterface $em, private UserPasswordHasherInterface $hasher)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('username', InputArgument::REQUIRED, 'Nombre de usuario');
        $this->addArgument('email', InputArgument::REQUIRED, 'Correo electrónico');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        if (!$input->isInteractive()) {
            $output->writeln('<error>Ejecuta este comando de forma interactiva para introducir la contraseña de forma oculta.</error>');
            return Command::FAILURE;
        }
        $email = strtolower(Input::text($input->getArgument('email'), 'email', 254));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $output->writeln('<error>El correo electrónico no es válido.</error>');
            return Command::INVALID;
        }
        $question = (new Question('Contraseña (entre 12 caracteres y 72 bytes): '))->setHidden(true)->setHiddenFallback(false);
        $password = $this->getHelper('question')->ask($input, $output, $question);
        if (!is_string($password) || mb_strlen($password) < 12 || strlen($password) > 72 || str_contains($password, "\0")) {
            $output->writeln('<error>La contraseña no tiene una longitud válida.</error>');
            return Command::INVALID;
        }

        $user = new User();
        $user->username = Input::text($input->getArgument('username'), 'username', 100);
        $user->displayName = $user->username;
        $user->email = $email;
        $user->password = $this->hasher->hashPassword($user, $password);
        $user->globalRole = 'superadmin';
        $this->em->persist($user);
        try {
            $this->em->flush();
        } catch (\Doctrine\DBAL\Exception\UniqueConstraintViolationException) {
            $output->writeln('<error>El correo electrónico o el nombre de usuario ya está en uso.</error>');
            return Command::FAILURE;
        }

        $output->writeln('Cuenta de superadministración creada.');
        return Command::SUCCESS;
    }
}
