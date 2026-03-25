<?php

namespace App\Command;

use App\Entity\Comment;
use App\Entity\Post;
use App\Repository\PostRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:check-comments',
    description: 'Проверка комментариев на наличие лайков больше 100',
)]
class CheckCommentsCommand extends Command
{
    private EntityManagerInterface $entityManager;
    private PostRepository $postRepository;
    
    public function __construct(EntityManagerInterface $entityManager, PostRepository $postRepository)
    {
        parent::__construct();
        $this->entityManager = $entityManager;
        $this->postRepository = $postRepository;
    }
    
    protected function configure(): void
    {
        $this
            ->addArgument('post_id', InputArgument::OPTIONAL, 'ID поста для проверки')
            ->addOption('all', 'a', InputOption::VALUE_NONE, 'Проверить все посты')
            ->addOption('approved-only', null, InputOption::VALUE_NONE, 'Проверять только одобренные комментарии');
    }
    
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        $checkAll = $input->getOption('all');
        $approvedOnly = $input->getOption('approved-only');
        $postId = $input->getArgument('post_id');
        
        if ($checkAll) {
            return $this->checkAllPosts($io, $approvedOnly);
        }
        
        if ($postId) {
            return $this->checkSinglePost($io, $postId, $approvedOnly);
        }
        
        $io->error('Пожалуйста, укажите ID поста или используйте опцию --all');
        return Command::FAILURE;
    }
    
    private function checkSinglePost(SymfonyStyle $io, int $postId, bool $approvedOnly): int
    {
        $post = $this->entityManager->getRepository(Post::class)->find($postId);
        
        if (!$post) {
            $io->error("Пост с ID {$postId} не найден");
            return Command::FAILURE;
        }
        
        $io->title("Проверка поста: {$post->getTitle()}");
        
        if ($approvedOnly) {
            $hasComments = $post->hasApprovedCommentWithMoreThan100Likes();
            $message = $hasComments 
                ? '✅ Есть одобренные комментарии с лайками больше 100' 
                : '❌ Нет одобренных комментариев с лайками больше 100';
        } else {
            $hasComments = $post->hasCommentWithMoreThan100Likes();
            $message = $hasComments 
                ? '✅ Есть комментарии с лайками больше 100' 
                : '❌ Нет комментариев с лайками больше 100';
        }
        
        $io->success($message);
        
        // Выводим статистику
        $io->section('Статистика комментариев');
        $this->displayCommentsStats($io, $post);
        
        return Command::SUCCESS;
    }
    
    private function checkAllPosts(SymfonyStyle $io, bool $approvedOnly): int
    {
        $posts = $this->entityManager->getRepository(Post::class)->findAll();
        
        if (empty($posts)) {
            $io->warning('Посты не найдены');
            return Command::SUCCESS;
        }
        
        $io->title("Проверка всех постов");
        
        $rows = [];
        foreach ($posts as $post) {
            if ($approvedOnly) {
                $hasComments = $post->hasApprovedCommentWithMoreThan100Likes();
                $status = $hasComments ? '✅ Да' : '❌ Нет';
            } else {
                $hasComments = $post->hasCommentWithMoreThan100Likes();
                $status = $hasComments ? '✅ Да' : '❌ Нет';
            }
            
            $rows[] = [
                $post->getId(),
                $post->getTitle(),
                $post->getComments()->count(),
                $status
            ];
        }
        
        $io->table(
            ['ID', 'Название', 'Кол-во комментариев', 'Есть комментарии >100 лайков'],
            $rows
        );
        
        return Command::SUCCESS;
    }
    
    private function displayCommentsStats(SymfonyStyle $io, Post $post): void
    {
        $totalComments = $post->getComments()->count();
        $commentsWith100Likes = 0;
        $approvedCommentsWith100Likes = 0;
        
        foreach ($post->getComments() as $comment) {
            if ($comment->getLikes() > 100) {
                $commentsWith100Likes++;
                if ($comment->isApproved()) {
                    $approvedCommentsWith100Likes++;
                }
            }
        }
        
        $io->definitionList(
            'Всего комментариев',
            (string) $totalComments,
            'Комментариев с лайками > 100',
            (string) $commentsWith100Likes,
            'Одобренных комментариев с лайками > 100',
            (string) $approvedCommentsWith100Likes
        );
    }
}