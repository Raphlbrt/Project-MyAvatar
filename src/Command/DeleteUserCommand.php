<?php

namespace App\Command;


use App\Repository\UtilisateurRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'utilisateur:delete',
    description: 'This command stand for deleting an user.',
)]
class DeleteUserCommand extends Command
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private UtilisateurRepository $utilisateurRepository,
    )
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $io->title('Suppression d’un utilisateur');

        try {
            $user = $this->utilisateurRepository->findOneBy(["login" => $io->ask("Login de l'utilisateur à supprimer ? :")]);
            if ($user === null) {
                $io->error("L'utilisateur n'a pas été trouvé.");
                return Command::FAILURE;
            }
            $name = $user->getLogin();
            $this->entityManager->remove($user);
            $this->entityManager->flush();
            $io->success("L'utilisateur ".$name." a été supprimé !");
            return Command::SUCCESS;
        }catch (Throwable $e){
            $io->error('Une erreur est survenue : ' . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
