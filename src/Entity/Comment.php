<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'comments')]
class Comment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;
    
    #[ORM\Column(type: 'boolean')]
    private bool $isApproved = false;
    
    #[ORM\Column(type: 'integer')]
    private int $likes = 0;
    
    #[ORM\ManyToOne(targetEntity: Post::class, inversedBy: 'comments')]
    #[ORM\JoinColumn(nullable: false)]
    private ?Post $post = null;
    
    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $content = null;
    
    #[ORM\Column(type: 'datetime')]
    private \DateTimeInterface $createdAt;
    
    public function __construct(bool $isApproved = false, int $likes = 0)
    {
        $this->isApproved = $isApproved;
        $this->likes = $likes;
        $this->createdAt = new \DateTime();
    }
    
    public function getId(): ?int
    {
        return $this->id;
    }
    
    public function isApproved(): bool
    {
        return $this->isApproved;
    }
    
    public function setIsApproved(bool $isApproved): self
    {
        $this->isApproved = $isApproved;
        return $this;
    }
    
    public function getLikes(): int
    {
        return $this->likes;
    }
    
    public function setLikes(int $likes): self
    {
        $this->likes = $likes;
        return $this;
    }
    
    public function getPost(): ?Post
    {
        return $this->post;
    }
    
    public function setPost(?Post $post): self
    {
        $this->post = $post;
        return $this;
    }
    
    public function getContent(): ?string
    {
        return $this->content;
    }
    
    public function setContent(?string $content): self
    {
        $this->content = $content;
        return $this;
    }
    
    public function getCreatedAt(): \DateTimeInterface
    {
        return $this->createdAt;
    }
    
    public function setCreatedAt(\DateTimeInterface $createdAt): self
    {
        $this->createdAt = $createdAt;
        return $this;
    }
    
    public function addLikes(int $count): self
    {
        $this->likes += $count;
        return $this;
    }
    
    public function approve(): self
    {
        $this->isApproved = true;
        return $this;
    }
    
    public function disapprove(): self
    {
        $this->isApproved = false;
        return $this;
    }
}