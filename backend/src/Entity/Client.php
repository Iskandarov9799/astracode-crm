<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class Client
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] public ?int $id = null;
    #[ORM\Column] public string $name = '';
    #[ORM\Column(unique: true)] public string $email = '';
    #[ORM\ManyToOne, ORM\JoinColumn(nullable: false)] public ?Company $company = null;
    #[ORM\Column] public ?\DateTimeImmutable $activeAt = null;
}
