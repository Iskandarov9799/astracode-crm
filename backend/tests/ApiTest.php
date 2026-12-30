<?php
namespace App\Tests;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class ApiTest extends WebTestCase
{
    private KernelBrowser $http;
    private string $token = '';

    protected function setUp(): void
    {
        $this->http = static::createClient();
        $em = static::getContainer()->get(EntityManagerInterface::class);
        $tool = new SchemaTool($em);
        $tool->dropDatabase();
        $tool->createSchema($em->getMetadataFactory()->getAllMetadata());
        $u = new User();
        $u->name = 'Admin';
        $u->email = 'admin@example.com';
        $u->password = static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($u, 'Parol12345');
        $em->persist($u);
        $em->flush();
        $this->token = $this->api('POST', 'login', ['email' => 'admin@example.com', 'password' => 'Parol12345'])['token'];
    }

    private function api(string $method, string $path, ?array $body = null, int $status = 200): array
    {
        $this->http->request($method, "/api/$path", server: ['HTTP_AUTHORIZATION' => 'Bearer '.$this->token, 'CONTENT_TYPE' => 'application/json'], content: $body === null ? null : json_encode($body));
        self::assertSame($status, $this->http->getResponse()->getStatusCode(), "$method $path: ".substr((string) $this->http->getResponse()->getContent(), 0, 500));
        return json_decode((string) $this->http->getResponse()->getContent(), true) ?? [];
    }

    private function names(string $path): array
    {
        return array_column($this->api('GET', $path), 'name');
    }

    public function testApiRequiresLogin(): void
    {
        $this->token = 'wrong';
        $this->api('GET', 'users', status: 401);
        $this->api('POST', 'login', ['email' => 'admin@example.com', 'password' => 'bad'], 401);
    }

    public function testCreatedUserCanLogInAndBeManaged(): void
    {
        $user = $this->api('POST', 'users', ['name' => 'Ali', 'email' => 'Ali@Example.com', 'password' => 'secret123']);
        self::assertArrayNotHasKey('password', $user);
        $this->api('POST', 'users', ['name' => 'Ali', 'email' => 'ali@example.com', 'password' => 'secret123'], 422);
        $this->api('POST', 'users', ['name' => 'Vali', 'email' => 'vali@example.com', 'password' => 'short'], 422);
        $this->api('POST', 'login', ['email' => 'ALI@example.com', 'password' => 'secret123']);

        // parol bo‘sh qoldirilsa o‘zgarmaydi, yangisi berilsa almashadi
        $this->api('PUT', "users/{$user['id']}", ['name' => 'Ali 2', 'email' => 'ali@example.com', 'password' => '']);
        $this->api('POST', 'login', ['email' => 'ali@example.com', 'password' => 'secret123']);
        $this->api('PUT', "users/{$user['id']}", ['name' => 'Ali 2', 'email' => 'ali@example.com', 'password' => 'newsecret1']);
        $this->api('POST', 'login', ['email' => 'ali@example.com', 'password' => 'secret123'], 401);

        $this->api('DELETE', "users/{$user['id']}");
        self::assertSame(['Admin'], $this->names('users'));
        $this->api('DELETE', 'users/'.$this->api('GET', 'me')['id'], status: 409);
    }

    public function testCompaniesAndClients(): void
    {
        $a = $this->api('POST', 'companies', ['name' => 'Astra_code', 'email' => 'a@a.uz', 'password' => 'secret123']);
        $b = $this->api('POST', 'companies', ['name' => 'Тошкент', 'email' => 'b@b.uz', 'password' => 'secret123']);
        $this->api('POST', 'clients', ['name' => 'Olim', 'email' => 'o@o.uz'], 422);
        $c = $this->api('POST', 'clients', ['name' => 'Olim', 'email' => 'o@o.uz', 'companyId' => $a['id']]);
        self::assertSame('Astra_code', $c['company']);
        $this->api('POST', 'clients', ['name' => 'Karim', 'email' => 'k@k.uz', 'companyId' => $b['id']]);

        self::assertSame(['Olim'], $this->names('clients?company=ASTRA'));
        self::assertSame(['Karim'], $this->names('clients?companyId='.$b['id']));
        self::assertSame(['Karim'], $this->names('clients?name=kar&email=k@k'));
        self::assertSame(['Тошкент'], $this->names('companies?name='.urlencode('тОШ')));
        self::assertSame(['Astra_code'], $this->names('companies?name=_'));
        self::assertSame(['Astra_code'], $this->names('companies?companyId='.$a['id']));
        self::assertCount(2, $this->names('clients?activeAt=minut'));
        self::assertCount(2, $this->names('clients?activeAt='.date('Y-m-d')));
        self::assertCount(0, $this->names('clients?activeAt=1999'));

        $c = $this->api('PUT', "clients/{$c['id']}", ['name' => 'Olimjon', 'email' => 'o@o.uz', 'companyId' => $b['id']]);
        self::assertSame(['Olimjon', 'Тошкент'], [$c['name'], $c['company']]);
        $this->api('DELETE', "companies/{$b['id']}", status: 409);
        $this->api('DELETE', "clients/{$c['id']}");
        $this->api('PUT', "companies/{$a['id']}", ['name' => 'Astra', 'email' => 'a@a.uz']);
        $this->api('DELETE', "companies/{$a['id']}");
        self::assertSame(['Тошкент'], $this->names('companies'));
    }
}
