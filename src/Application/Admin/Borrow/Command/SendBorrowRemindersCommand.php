<?php

declare(strict_types=1);

namespace App\Application\Admin\Borrow\Command;

use App\Application\Admin\Borrow\Service\BorrowReminderService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:borrow:send-reminders',
    description: 'Send pending due-soon and overdue email reminders for active borrows.',
)]
final class SendBorrowRemindersCommand extends Command
{
    public function __construct(
        private readonly BorrowReminderService $reminderService,
    ) {
        parent::__construct();
    }

    #[\Override]
    protected function configure(): void
    {
        $this
            ->addOption('lead-days', null, InputOption::VALUE_REQUIRED, 'Days before due date to send pending reminder', '2')
            ->addOption('cooldown-hours', null, InputOption::VALUE_REQUIRED, 'Hours between overdue reminders', '24');
    }

    #[\Override]
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $leadDays = (int) $input->getOption('lead-days');
        $cooldownHours = (int) $input->getOption('cooldown-hours');

        $result = $this->reminderService->sendAllReminders(
            pendingLeadDays: $leadDays,
            overdueCooldownHours: $cooldownHours,
        );

        $io->success(sprintf(
            'Reminders dispatched — Pending: %d, Overdue: %d',
            $result['pendingSent'],
            $result['overdueSent']
        ));

        return Command::SUCCESS;
    }
}
