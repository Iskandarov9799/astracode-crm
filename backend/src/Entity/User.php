<?php
namespace App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Security\Core\User\{UserInterface, PasswordAuthenticatedUserInterface};

#[ORM\Entity]
#[ORM\Table(name: 'app_user')]
class User implements UserInterface, PasswordAuthenticatedUserInterface
{
    #[ORM\Id, ORM\GeneratedValue, ORM\Column] public ?int $id = null;
    #[ORM\Column] public string $name = '';
    #[ORM\Column(unique: true)] public string $email = '';
    #[ORM\Column] public string $password = '';
    #[ORM\Column(nullable: true, unique: true)] public ?string $token = null;
    #[ORM\Column(nullable: true)] public ?\DateTimeImmutable $activeAt = null;

    public function getUserIdentifier(): string { return $this->email; }
    public function getPassword(): string { return $this->password; }
    public function getRoles(): array { return ['ROLE_USER']; }
    public function eraseCredentials(): void {}
}
