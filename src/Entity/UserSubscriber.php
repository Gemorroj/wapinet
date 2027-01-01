<?php

namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Table]
#[ORM\Entity]
class UserSubscriber
{
    #[ORM\Id]
    #[ORM\GeneratedValue(strategy: 'IDENTITY')]
    #[ORM\Column(type: 'integer', nullable: false)]
    private ?int $id = null;

    #[ORM\Column(type: 'boolean', nullable: false, options: ['default' => true])]
    private bool $emailNews = true;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function isEmailNews(): bool
    {
        return $this->emailNews;
    }

    public function setEmailNews(bool $emailNews): self
    {
        $this->emailNews = $emailNews;

        return $this;
    }
}
