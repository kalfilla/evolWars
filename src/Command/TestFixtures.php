<?php

namespace App\Command;

use App\Feature\Teams\Entity\Membership;
use App\Feature\Teams\Entity\Squad;
use App\Feature\Teams\Entity\Team;
use App\Feature\Users\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\DependencyInjection\Attribute\When;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[When(env: 'dev')]
#[When(env: 'test')]
#[AsCommand(name: 'evolwars:fixtures', description: 'Prepara las cuentas locales de prueba sin mostrar sus credenciales.')]
/** Loads deterministic fixture records into a non-production environment. */
final class TestFixtures extends Command
{
    public function __construct(private EntityManagerInterface $em, private UserPasswordHasherInterface $hasher)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->em->wrapInTransaction(function (): void {
            $team = $this->em->getRepository(Team::class)->findOneBy(['name' => 'Equipo de pruebas']) ?? new Team();
            $team->name = 'Equipo de pruebas';
            $squad = $this->em->getRepository(Squad::class)->findOneBy(['name' => 'Escuadra de pruebas']) ?? new Squad();
            $squad->name = 'Escuadra de pruebas';
            $squad->team = $team;
            $this->em->persist($team);
            $this->em->persist($squad);
            $this->em->flush();
            foreach ([
                'team_member' => ['team' => 'member'],
                'team_admin' => ['team' => 'admin'],
                'team_owner' => ['team' => 'owner'],
                'squad_member' => ['squad' => 'member'],
                'squad_war_arranger' => ['squad' => 'war-arranger'],
                'squad_admin' => ['squad' => 'admin'],
                'squad_owner' => ['squad' => 'owner'],
                'superadmin' => [],
                'global_admin' => [],
                'outsider' => [],
            ] as $fixture => $roles) {
                $username = 'test_'.$fixture;
                $user = $this->em->getRepository(User::class)->findOneBy(['username' => $username]) ?? new User();
                $user->username = $username;
                $user->displayName = $username;
                $user->email = $username.'@example.invalid';
                $user->password = $this->hasher->hashPassword($user, $username);
                $user->active = true;
                $user->globalRole = match ($fixture) {
                    'superadmin' => 'superadmin', 'global_admin' => 'admin', default => 'member',
                };
                $this->em->persist($user);
                $this->em->flush();
                foreach ($roles as $type => $role) {
                    $group = $type === 'team' ? $team : $squad;
                    $membership = $this->em->getRepository(Membership::class)->findOneBy(['user' => $user, $type => $group]) ?? new Membership();
                    $membership->user = $user;
                    $membership->$type = $group;
                    $membership->role = $role;
                    $membership->state = 'active';
                    $this->em->persist($membership);
                }
            }
            $root = $this->em->getRepository(User::class)->findOneBy(['username' => 'superadmin']) ?? new User();
            $root->username = 'superadmin';
            $root->displayName = 'superadmin';
            $root->email = 'superadmin@example.invalid';
            $root->password = $this->hasher->hashPassword($root, 'superadmin');
            $root->globalRole = 'superadmin';
            $root->active = true;
            $this->em->persist($root);
        });
        $output->writeln('Datos de prueba preparados.');

        return Command::SUCCESS;
    }
}
