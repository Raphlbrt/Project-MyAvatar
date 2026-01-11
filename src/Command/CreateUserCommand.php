<?php

namespace App\Command;

use App\Entity\Utilisateur;
use App\Service\UtilisateurManagerInterface;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Throwable;

#[AsCommand(
    name: 'utilisateur:create',
    description: 'This command stand for creating user',
)]
class CreateUserCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UtilisateurManagerInterface $utilisateurManager
    )
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);

        $io->title('Création d’un utilisateur');

        try {
            $user = new Utilisateur();
            $user->setLogin($io->ask('Login : '));
            $user->setAdresseEmail($io->ask('Adresse e-mail : '));
            $rolesInput = $io->ask('Rôles (séparés par des virgules) : ', 'ROLE_USER');
            $roles = array_map('trim', explode(',', $rolesInput));
            $user->setRoles($roles);
            $plainPassword = $io->askHidden('Mot de passe : ');
            $this->utilisateurManager->processNewUtilisateur($user, $plainPassword, null);
            $this->entityManager->persist($user);
            $this->entityManager->flush();

            $io->success("L'utilisateur ".$user->getLogin()." a bien été créé !");
            return Command::SUCCESS;

        } catch (Throwable $e) {
            $io->error('Une erreur est survenue : ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
