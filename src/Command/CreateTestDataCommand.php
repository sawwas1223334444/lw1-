<?php

namespace App\Command;

use App\Entity\Comment;
use App\Entity\Post;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:create-test-data',
    description: 'Создание тестовых данных для проверки комментариев',
)]
class CreateTestDataCommand extends Command
{
    private EntityManagerInterface $entityManager;
    
    public function __construct(EntityManagerInterface $entityManager)
    {
        parent::__construct();
        $this->entityManager = $entityManager;
    }
    
    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        
        // Создаем тестовые посты
        $posts = [
            ['title' => 'Пост с популярными комментариями'],
            ['title' => 'Пост без популярных комментариев'],
            ['title' => 'Пост с одобренными популярными комментариями'],
            ['title' => 'Пост с неодобренными популярными комментариями'],
        ];
        
        foreach ($posts as $postData) {
            $post = new Post($postData['title']);
            $this->entityManager->persist($post);
            
            // Добавляем комментарии
            $this->addCommentsToPost($post);
        }
        
        $this->entityManager->flush();
        
        $io->success('Тестовые данные успешно созданы!');
        $io->info('Используйте команду app:check-comments для проверки');
        
        return Command::SUCCESS;
    }
    
    private function addCommentsToPost(Post $post): void
    {
        $comments = [
            ['likes' => 50, 'approved' => true, 'content' => 'Обычный комментарий'],
            ['likes' => 150, 'approved' => true, 'content' => 'Популярный комментарий 150 лайков'],
            ['likes' => 200, 'approved' => false, 'content' => 'Популярный но неодобренный'],
            ['likes' => 300, 'approved' => true, 'content' => 'Очень популярный комментарий'],
            ['likes' => 80, 'approved' => true, 'content' => 'Еще один обычный комментарий'],
            ['likes' => 500, 'approved' => false, 'content' => 'Мегапопулярный но неодобренный'],
        ];
        
        // Для разных постов добавляем разные комментарии
        switch ($post->getTitle()) {
            case 'Пост без популярных комментариев':
                $comments = array_filter($comments, fn($c) => $c['likes'] <= 100);
                break;
            case 'Пост с одобренными популярными комментариями':
                $comments = array_filter($comments, fn($c) => $c['approved'] && $c['likes'] > 100);
                break;
            case 'Пост с неодобренными популярными комментариями':
                $comments = array_filter($comments, fn($c) => !$c['approved'] && $c['likes'] > 100);
                break;
        }
        
        foreach ($comments as $commentData) {
            $comment = new Comment($commentData['approved'], $commentData['likes']);
            $comment->setContent($commentData['content']);
            $comment->setPost($post);
            $this->entityManager->persist($comment);
        }
    }
}