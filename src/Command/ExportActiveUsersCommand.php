<?php

namespace App\Command;

use App\Repository\UserRepository;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;

class ExportActiveUsersCommand extends Command
{
    protected static $defaultName = 'app:export:active-users';
    
    private $userRepository;
    private $params;

    public function __construct(UserRepository $userRepository, ParameterBagInterface $params)
    {
        $this->userRepository = $userRepository;
        $this->params = $params;
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Export active users')
            ->addOption('from', null, InputOption::VALUE_REQUIRED, 'From date', '2024-01-01')
            ->addOption('to', null, InputOption::VALUE_REQUIRED, 'To date', '2024-12-31');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        $from = new \DateTimeImmutable($input->getOption('from') . ' 00:00:00');
        $to = new \DateTimeImmutable($input->getOption('to') . ' 23:59:59');

        $io->info('Export from ' . $from->format('Y-m-d') . ' to ' . $to->format('Y-m-d'));

        $users = $this->userRepository->findActiveUsersWithPaidOrders($from, $to);

        if (empty($users)) {
            $io->warning('No users found');
            return Command::SUCCESS;
        }

        // Get project directory
        $projectDir = $this->params->get('kernel.project_dir');
        
        // Create folder
        $date = date('Y-m-d');
        $folder = $projectDir . '/files/' . $date;
        
        if (!is_dir($folder)) {
            mkdir($folder, 0777, true);
        }

        // Create CSV file
        $filename = uniqid() . '.csv';
        $filepath = $folder . '/' . $filename;

        $file = fopen($filepath, 'w');
        
        // Headers
        fputcsv($file, ['ID', 'Email', 'Total Orders', 'Total', 'Avg', 'Category']);
        
        // Data
        foreach ($users as $user) {
            $total = (float)$user['totalAmount'];
            
            if ($total > 5000) {
                $cat = 'VIP';
            } elseif ($total > 1000) {
                $cat = 'Regular';
            } else {
                $cat = 'Low';
            }
            
            fputcsv($file, [
                $user['id'],
                $user['email'],
                $user['totalOrders'],
                number_format($total, 2, '.', ''),
                number_format((float)$user['avgAmount'], 2, '.', ''),
                $cat
            ]);
        }
        
        fclose($file);

        $io->success('Done! File: ' . $filepath);
        $io->success('Users found: ' . count($users));

        return Command::SUCCESS;
    }
}