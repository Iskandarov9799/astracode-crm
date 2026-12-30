<?php
namespace App\Security;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Http\AccessToken\AccessTokenHandlerInterface;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;

class TokenHandler implements AccessTokenHandlerInterface
{
    public function __construct(private EntityManagerInterface $em) {}

    public function getUserBadgeFrom(#[\SensitiveParameter] string $accessToken): UserBadge
    {
        $user = $this->em->getRepository(User::class)->findOneBy(['token' => hash('sha256', $accessToken)])
            ?? throw new BadCredentialsException();
        $user->activeAt = new \DateTimeImmutable();
        $this->em->flush();
        return new UserBadge($user->email, fn () => $user);
    }
}
