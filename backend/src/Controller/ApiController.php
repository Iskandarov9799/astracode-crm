<?php
namespace App\Controller;

use App\Entity\{User, Company, Client};
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\{Request, JsonResponse};
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;

#[Route('/api')]
class ApiController extends AbstractController
{
    private const TYPES = ['users' => User::class, 'companies' => Company::class, 'clients' => Client::class];
    private const REQ = ['type' => 'users|companies|clients'];

    public function __construct(private EntityManagerInterface $em, private UserPasswordHasherInterface $hasher) {}

    #[Route('/login', methods: 'POST')]
    public function login(Request $r): JsonResponse
    {
        $d = $r->toArray();
        $u = $this->em->getRepository(User::class)->findOneBy(['email' => mb_strtolower($this->text($d, 'email'))]);
        if (!$u || !$this->hasher->isPasswordValid($u, $this->text($d, 'password', false))) {
            return $this->fail('Email yoki parol noto‘g‘ri', 401);
        }
        $token = bin2hex(random_bytes(32));
        $u->token = hash('sha256', $token);
        $u->activeAt = new \DateTimeImmutable();
        $this->em->flush();
        return $this->json(['token' => $token]);
    }

    #[Route('/me', methods: 'GET')]
    public function me(): JsonResponse { return $this->json($this->row($this->getUser())); }

    #[Route('/logout', methods: 'POST')]
    public function logout(): JsonResponse
    {
        $this->getUser()->token = null;
        $this->em->flush();
        return $this->json([]);
    }

    #[Route('/{type}', requirements: self::REQ, methods: 'GET')]
    public function index(string $type, Request $r): JsonResponse
    {
        $qb = $this->em->getRepository(self::TYPES[$type])->createQueryBuilder('e')->orderBy('e.activeAt', 'DESC');
        $fields = ['name' => 'e.name', 'email' => 'e.email'];
        if ($type === 'clients') {
            $qb->join('e.company', 'c')->addSelect('c');
            $fields['company'] = 'c.name';
        }
        // "Kompaniya: Hammasi" filtri
        if ($type !== 'users' && $id = $r->query->getInt('companyId')) {
            $qb->andWhere(($type === 'clients' ? 'c.id' : 'e.id').' = :cid')->setParameter('cid', $id);
        }
        foreach ($fields as $key => $column) {
            $value = trim($r->query->getString($key));
            if ($value === '') continue;
            $qb->andWhere("LOWER($column) LIKE :$key ESCAPE '!'")
                ->setParameter($key, '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], mb_strtolower($value)).'%');
        }
        $rows = array_map($this->row(...), $qb->getQuery()->getResult());
        // Faollik jadvalda ko‘rinadigan matn ("5 minut oldin") yoki sana (2026-12-23) bo‘yicha qidiriladi
        $active = mb_strtolower(trim($r->query->getString('activeAt')));
        if ($active !== '') {
            $rows = array_values(array_filter($rows, fn (array $row) => str_contains(mb_strtolower($row['active'].' '.$row['activeAt']), $active)));
        }
        return $this->json($rows);
    }

    #[Route('/{type}', requirements: self::REQ, methods: 'POST')]
    public function create(string $type, Request $r): JsonResponse
    {
        $class = self::TYPES[$type];
        return $this->save(new $class(), $r->toArray());
    }

    #[Route('/{type}/{id<\d+>}', requirements: self::REQ, methods: 'PUT')]
    public function update(string $type, int $id, Request $r): JsonResponse
    {
        $e = $this->em->find(self::TYPES[$type], $id);
        return $e ? $this->save($e, $r->toArray()) : $this->fail('Topilmadi', 404);
    }

    #[Route('/{type}/{id<\d+>}', requirements: self::REQ, methods: 'DELETE')]
    public function delete(string $type, int $id): JsonResponse
    {
        $e = $this->em->find(self::TYPES[$type], $id);
        if (!$e) return $this->fail('Topilmadi', 404);
        if ($e === $this->getUser()) return $this->fail('O‘zingizni o‘chira olmaysiz', 409);
        if ($e instanceof Company && $this->em->getRepository(Client::class)->count(['company' => $e])) {
            return $this->fail('Bu kompaniyada mijozlar bor', 409);
        }
        $this->em->remove($e);
        $this->em->flush();
        return $this->json([]);
    }

    private function save(object $e, array $d): JsonResponse
    {
        $name = $this->text($d, 'name');
        $email = mb_strtolower($this->text($d, 'email'));
        $password = $this->text($d, 'password', false);
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) return $this->fail('Ism va to‘g‘ri email kiriting');
        if (mb_strlen($name) > 255 || mb_strlen($email) > 255) return $this->fail('Ism yoki email juda uzun');
        $other = $this->em->getRepository($e::class)->findOneBy(['email' => $email]);
        if ($other && $other !== $e) return $this->fail('Bu email band');
        if ($e instanceof Client) {
            $company = $this->em->find(Company::class, (int) $this->text($d, 'companyId'));
            if (!$company) return $this->fail('Kompaniyani tanlang');
            $e->company = $company;
        } else {
            if (!$e->id && $password === '') return $this->fail('Parol kiriting');
            if ($password !== '') {
                if (strlen($password) < 8) return $this->fail('Parol kamida 8 belgi bo‘lsin');
                $e->password = $this->hasher->hashPassword($e, $password);
                if ($e instanceof User && $e !== $this->getUser()) $e->token = null;
            }
        }
        $e->name = $name;
        $e->email = $email;
        if (!$e instanceof User) $e->activeAt = new \DateTimeImmutable();
        $this->em->persist($e);
        $this->em->flush();
        return $this->json($this->row($e));
    }

    private function row(object $e): array
    {
        $row = ['id' => $e->id, 'name' => $e->name, 'email' => $e->email, 'activeAt' => $e->activeAt?->format(DATE_ATOM), 'active' => $this->ago($e->activeAt)];
        if ($e instanceof Client) $row += ['companyId' => $e->company->id, 'company' => $e->company->name];
        return $row;
    }

    private function ago(?\DateTimeImmutable $date): string
    {
        if (!$date) return '—';
        $minutes = max(0, intdiv(time() - $date->getTimestamp(), 60));
        if ($minutes < 60) return "$minutes minut oldin";
        if ($minutes < 1440) return intdiv($minutes, 60).' soat oldin';
        return $date->format('M j, Y');
    }

    private function text(array $data, string $key, bool $trim = true): string
    {
        $value = $data[$key] ?? '';
        $value = is_scalar($value) ? (string) $value : '';
        return $trim ? trim($value) : $value;
    }

    private function fail(string $message, int $status = 422): JsonResponse
    {
        return $this->json(['error' => $message], $status);
    }
}
