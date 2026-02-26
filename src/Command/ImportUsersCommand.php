<?php
// src/Command/ImportUsersCommand.php

namespace App\Command;

use App\Entity\User;
use Box\Spout\Reader\Common\Creator\ReaderEntityFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Psr\Log\LoggerInterface;

class ImportUsersCommand extends Command
{
    protected static $defaultName = 'app:import-users';

    public function __construct(
        private EntityManagerInterface $entityManager,
        private LoggerInterface $logger,
        private string $projectDir
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->setDescription('Import users from CSV file')
            ->addArgument('filename', InputArgument::OPTIONAL, 'CSV file name (default: users.csv)', 'users.csv');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        $filename = $input->getArgument('filename');
        $filePath = $this->projectDir . '/src/Command/files/' . $filename;
        
        $io->note('Looking for file at: ' . $filePath);
        
        if (!file_exists($filePath)) {
            $io->error('File not found: ' . $filePath);
            return Command::FAILURE;
        }

        $io->success('File found! Starting import with Spout...');
        
        try {
            $reader = ReaderEntityFactory::createCSVReader();
            $reader->setFieldDelimiter(';');
            $reader->setFieldEnclosure('"');
            $reader->open($filePath);
            
            $totalRows = 0;
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $totalRows++;
                }
            }
            
            $reader->close();
            $reader->open($filePath);
            
            $io->progressStart($totalRows - 1);
            
            $successCount = 0;
            $errorCount = 0;
            $isFirstRow = true;
            
            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    if ($isFirstRow) {
                        $isFirstRow = false;
                        continue;
                    }
                    
                    $cells = $row->toArray();
                    
                    if (count($cells) < 5) {
                        $this->logger->error('Invalid row format', ['row' => $cells]);
                        $errorCount++;
                        $io->progressAdvance();
                        continue;
                    }
                    
                    $cells = array_map('trim', $cells);
                    
                    if (!filter_var($cells[3], FILTER_VALIDATE_EMAIL)) {
                        $this->logger->error('Invalid email', ['email' => $cells[3]]);
                        $errorCount++;
                        $io->progressAdvance();
                        continue;
                    }
                    
                    $existing = $this->entityManager->getRepository(User::class)
                        ->findOneBy(['email' => $cells[3]]);
                    
                    if ($existing) {
                        $this->logger->warning('Duplicate email', ['email' => $cells[3]]);
                        $errorCount++;
                        $io->progressAdvance();
                        continue;
                    }
                    
                    $user = new User();
                    $user->setLastName($cells[0]);
                    $user->setFirstName($cells[1]);
                    $user->setAge((int)$cells[2]);
                    $user->setEmail($cells[3]);
                    
                    $status = $cells[4];
                    if ($status === 'Активен' || $status === 'Не активен') {
                        $user->setStatus($status);
                    } else {
                        $user->setStatus('Не активен');
                    }
                    
                    $this->entityManager->persist($user);
                    $successCount++;
                    
                    if ($successCount % 20 === 0) {
                        $this->entityManager->flush();
                    }
                    
                    $io->progressAdvance();
                }
            }
            
            $this->entityManager->flush();
            $reader->close();
            
            $io->progressFinish();
            
            $io->success('Import completed successfully!');
            $io->table(
                ['Metric', 'Count'],
                [
                    ['Successfully imported', $successCount],
                    ['Errors', $errorCount],
                    ['Total processed', $successCount + $errorCount]
                ]
            );
            
            return Command::SUCCESS;
            
        } catch (\Exception $e) {
            $io->error('Error: ' . $e->getMessage());
            $this->logger->error('Import error', ['error' => $e->getMessage()]);
            return Command::FAILURE;
        }
    }
}