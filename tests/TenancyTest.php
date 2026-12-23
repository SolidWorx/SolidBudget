<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use SolidWorx\Platform\PlatformBundle\Entity\Tenant;
use SolidWorx\Platform\PlatformBundle\Entity\UserTenant;
use SolidWorx\Platform\PlatformBundle\Repository\UserTenantRepository;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

final class TenancyTest extends WebTestCase
{
    public function testUserWithoutWorkspaceCreatesOneAndReturnsToThePage(): void
    {
        $client = self::createClient();
        $user = $this->createUser();
        $client->loginUser($user);

        $client->request('GET', '/profile');
        self::assertResponseRedirects('/tenant/onboarding');

        $crawler = $client->followRedirect();
        $name = (string) $crawler->filter('input[type=text]')->attr('name');
        $client->submit($crawler->filterXPath('//form[.//input[@type="text"]]')->form(), [
            $name => 'Household',
        ]);
        self::assertResponseRedirects('/profile');

        $client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSame(1, self::getContainer()->get(UserTenantRepository::class)->countTenantsForUser($user));
    }

    public function testOnlyWorkspaceIsEnteredAutomatically(): void
    {
        $client = self::createClient();
        $client->loginUser($this->createUser('Home'));

        $client->request('GET', '/');
        self::assertResponseIsSuccessful();
    }

    public function testUserOnlySeesAndEntersTheirOwnWorkspaces(): void
    {
        $client = self::createClient();
        $this->createUser('Someone else');
        $foreign = $this->tenant('Someone else');
        $client->loginUser($this->createUser('Home', 'Business'));

        $client->request('GET', '/');
        self::assertResponseRedirects('/tenant/select');

        $client->followRedirect();
        self::assertSelectorTextContains('body', 'Home');
        self::assertSelectorTextContains('body', 'Business');
        self::assertSelectorTextNotContains('body', 'Someone else');

        $this->select($client, $foreign);
        self::assertResponseStatusCodeSame(403);

        $client->request('GET', '/tenant/select');
        $this->select($client, $this->tenant('Business'));
        self::assertResponseRedirects('/');
        $client->followRedirect();
        self::assertResponseIsSuccessful();
    }

    /**
     * Posts the selection page's own form, with the workspace id swapped for the given one.
     */
    private function select(KernelBrowser $client, Tenant $tenant): void
    {
        $token = $client->getCrawler()->filter('[name=_token]')->attr('value');
        $client->request('POST', '/tenant/select', [
            '_token' => $token,
            'tenant' => (string) $tenant->getId(),
        ]);
    }

    private function tenant(string $name): Tenant
    {
        $tenant = self::getContainer()->get(EntityManagerInterface::class)
            ->getRepository(Tenant::class)->findOneBy([
                'name' => $name,
            ], [
                'id' => 'DESC',
            ]);
        self::assertInstanceOf(Tenant::class, $tenant);

        return $tenant;
    }

    private function createUser(string ...$workspaces): User
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);

        $user = new User();
        $user->setEmail(uniqid('user', true) . '@example.com')
            ->setPassword('unused')
            ->setEnabled(true)
            ->setVerified(true);
        $entityManager->persist($user);

        foreach ($workspaces as $name) {
            $entityManager->persist($tenant = new Tenant($name));
            $entityManager->persist(new UserTenant($user, $tenant));
        }
        $entityManager->flush();

        return $user;
    }
}
