<?php

namespace App\Entity;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'posts')]
class Post
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;
    
    #[ORM\Column(length: 255)]
    private string $title;
    
    #[ORM\OneToMany(mappedBy: 'post', targetEntity: Comment::class, cascade: ['persist', 'remove'], orphanRemoval: true)]
    private Collection $comments;
    
    public function __construct(string $title)
    {
        $this->title = $title;
        $this->comments = new ArrayCollection();
    }
    
    public function getId(): ?int
    {
        return $this->id;
    }
    
    public function getTitle(): string
    {
        return $this->title;
    }
    
    public function setTitle(string $title): self
    {
        $this->title = $title;
        return $this;
    }
    
    public function getComments(): Collection
    {
        return $this->comments;
    }
    
    public function addComment(Comment $comment): self
    {
        if (!$this->comments->contains($comment)) {
            $this->comments->add($comment);
            $comment->setPost($this);
        }
        
        return $this;
    }
    
    public function removeComment(Comment $comment): self
    {
        if ($this->comments->removeElement($comment)) {
            if ($comment->getPost() === $this) {
                $comment->setPost(null);
            }
        }
        
        return $this;
    }
    
    /*функция которая проверит, есть ли комментарий с лайками больше 100*/
    public function hasCommentWithMoreThan100Likes(): bool
    {
        foreach ($this->comments as $comment) {
            if ($comment->getLikes() > 100) {
                return true;
            }
        }
        
        return false;
    }
    
    /*функция которая проверит что, есть хотя бы один одобренный комментарий и у него больше 100 лайков*/
    public function hasApprovedCommentWithMoreThan100Likes(): bool
    {
        foreach ($this->comments as $comment) {
            if ($comment->isApproved() && $comment->getLikes() > 100) {
                return true;
            }
        }
        
        return false;
    }
    
    /*Получить все комментарии с лайками больше 100*/
    public function getCommentsWithMoreThan100Likes(): array
    {
        $result = [];
        foreach ($this->comments as $comment) {
            if ($comment->getLikes() > 100) {
                $result[] = $comment;
            }
        }
        
        return $result;
    }
    
    /* Получить все одобренные комментарии с лайками больше 100*/
    public function getApprovedCommentsWithMoreThan100Likes(): array
    {
        $result = [];
        foreach ($this->comments as $comment) {
            if ($comment->isApproved() && $comment->getLikes() > 100) {
                $result[] = $comment;
            }
        }
        
        return $result;
    }
    
    /*Получить количество комментариев с лайками больше 100 */
    public function countCommentsWithMoreThan100Likes(): int
    {
        $count = 0;
        foreach ($this->comments as $comment) {
            if ($comment->getLikes() > 100) {
                $count++;
            }
        }
        
        return $count;
    }
    
    /*Получить количество одобренных комментариев с лайками больше 100*/
    public function countApprovedCommentsWithMoreThan100Likes(): int
    {
        $count = 0;
        foreach ($this->comments as $comment) {
            if ($comment->isApproved() && $comment->getLikes() > 100) {
                $count++;
            }
        }
        
        return $count;
    }
}