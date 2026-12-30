<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\PasswordAuthenticatedUserInterface;

#[ORM\Entity]
class Company implements PasswordAuthenticatedUserInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] public ?int $id = null;
    #[ORM\Column] public string $name = '';
    #[ORM\Column(unique: true)] public string $email = '';
    #[ORM\Column] public string $password = '';
    #[ORM\Column] public ?\DateTimeImmutable $activeAt = null;

    public function getPassword(): string { return $this->password; }
}
