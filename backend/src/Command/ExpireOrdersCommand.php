<?php

namespace App\Command;

use App\Service\Checkout\OrderService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Releases keys of unpaid orders whose reservation time is over.
 * The app also does this on the fly, but a cron job keeps stock correct even with no traffic.
 */
#[AsCommand(name: 'app:orders:expire', description: 'Expire unpaid orders and put their keys back on sale.')]
final class ExpireOrdersCommand extends Command
{
    public function __construct(private readonly OrderService $orders)
    {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln(\sprintf('Expired %d order(s).', $this->orders->releaseOverdueReservations()));

        return Command::SUCCESS;
    }
}
