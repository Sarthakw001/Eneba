<?php

namespace App\Command;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/** Give an existing account access to the admin panel: php bin/console app:make-admin you@example.com */
#[AsCommand(name: 'app:make-admin', description: 'Give an existing user the admin role')]
final class MakeAdminCommand extends Command
{
    public function __construct(private readonly UserRepository $users, private readonly EntityManagerInterface $em)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::REQUIRED, 'Email of the account');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = strtolower(trim((string) $input->getArgument('email')));
        $user = $this->users->findOneBy(['email' => $email]);
        if (null === $user) {
            $io->error("No account with the email {$email}. Register it first.");

            return Command::FAILURE;
        }

        $user->addRole('ROLE_ADMIN');
        $this->em->flush();
        $io->success("{$email} is now an admin. They see the admin panel after reloading the page.");

        return Command::SUCCESS;
    }
}
