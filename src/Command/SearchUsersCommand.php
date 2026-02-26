<?php
// src/Command/SearchUsersCommand.php

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

class SearchUsersCommand extends Command
{
    protected static $defaultName = 'app:search-users';

    public function __construct(
        private EntityManagerInterface $entityManager
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Поиск пользователей с фильтрацией')
            ->addOption('email', null, InputOption::VALUE_OPTIONAL, 'Фильтр по email (частичное совпадение)')
            ->addOption('active', null, InputOption::VALUE_OPTIONAL, 'Фильтр по статусу (1=Активен, 0=Не активен)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $emailFilter = $input->getOption('email');
        $activeFilter = $input->getOption('active');

        $qb = $this->entityManager->createQueryBuilder();
        $qb->select('u')
           ->from(User::class, 'u');

        if ($emailFilter) {
            $qb->andWhere('u.email LIKE :email')
               ->setParameter('email', '%' . $emailFilter . '%');
        }

        if ($activeFilter !== null) {
            $status = $activeFilter === '1' ? 'Активен' : 'Не активен';
            $qb->andWhere('u.status = :status')
               ->setParameter('status', $status);
        }

        $qb->orderBy('u.lastName', 'ASC');
        $users = $qb->getQuery()->getResult();

        if (!$emailFilter && $activeFilter === null) {
            $io->title('Все пользователи');
        } else {
            $filters = [];
            if ($emailFilter) $filters[] = "email содержит '$emailFilter'";
            if ($activeFilter !== null) $filters[] = "статус = " . ($activeFilter === '1' ? 'Активен' : 'Не активен');
            $io->title('Результаты поиска: ' . implode(', ', $filters));
        }

        if (empty($users)) {
            $io->warning('Пользователи не найдены.');
            return Command::SUCCESS;
        }

        $tableData = [];
        foreach ($users as $user) {
            $tableData[] = [
                $user->getId(),
                $user->getLastName(),
                $user->getFirstName(),
                $user->getAge(),
                $user->getEmail(),
                $user->getStatus()
            ];
        }

        $io->table(
            ['ID', 'Фамилия', 'Имя', 'Возраст', 'Email', 'Статус'],
            $tableData
        );

        $io->success(sprintf('Найдено пользователей: %d', count($users)));

        return Command::SUCCESS;
    }
}