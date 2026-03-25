<?php

namespace App\Tests\Entity;

use App\Entity\Comment;
use App\Entity\Post;
use PHPUnit\Framework\TestCase;

class PostTest extends TestCase
{
    public function testHasCommentWithMoreThan100Likes(): void
    {
        $post = new Post('Test Post');
        
        // Добавляем комментарий с 50 лайками
        $comment1 = new Comment(false, 50);
        $post->addComment($comment1);
        
        $this->assertFalse($post->hasCommentWithMoreThan100Likes());
        
        // Добавляем комментарий с 150 лайками
        $comment2 = new Comment(false, 150);
        $post->addComment($comment2);
        
        $this->assertTrue($post->hasCommentWithMoreThan100Likes());
    }
    
    public function testHasApprovedCommentWithMoreThan100Likes(): void
    {
        $post = new Post('Test Post');
        
        // Добавляем неодобренный комментарий с 150 лайками
        $comment1 = new Comment(false, 150);
        $post->addComment($comment1);
        
        $this->assertFalse($post->hasApprovedCommentWithMoreThan100Likes());
        
        // Добавляем одобренный комментарий с 150 лайками
        $comment2 = new Comment(true, 150);
        $post->addComment($comment2);
        
        $this->assertTrue($post->hasApprovedCommentWithMoreThan100Likes());
    }
    
    public function testHasCommentWithMoreThan100LikesCriteria(): void
    {
        $post = new Post('Test Post');
        
        $comment1 = new Comment(false, 50);
        $comment2 = new Comment(false, 150);
        $comment3 = new Comment(true, 200);
        
        $post->addComment($comment1);
        $post->addComment($comment2);
        $post->addComment($comment3);
        
        $this->assertTrue($post->hasCommentWithMoreThan100LikesCriteria());
    }
    
    public function testGetCommentsWithMoreThan100Likes(): void
    {
        $post = new Post('Test Post');
        
        $comment1 = new Comment(false, 50);
        $comment2 = new Comment(false, 150);
        $comment3 = new Comment(true, 200);
        
        $post->addComment($comment1);
        $post->addComment($comment2);
        $post->addComment($comment3);
        
        $popularComments = $post->getCommentsWithMoreThan100Likes();
        
        $this->assertCount(2, $popularComments);
        $this->assertTrue($popularComments->contains($comment2));
        $this->assertTrue($popularComments->contains($comment3));
        $this->assertFalse($popularComments->contains($comment1));
    }
}