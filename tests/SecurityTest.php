<?php

declare(strict_types=1);

namespace App\Tests;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use SolidWorx\Platform\PlatformBundle\Entity\Tenant;
use SolidWorx\Platform\PlatformBundle\Entity\UserTenant;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\Mime\Email;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class SecurityTest extends WebTestCase
{
    private const string PASSWORD = 'correct-horse-battery-staple';

    #[DataProvider('publicPages')]
    public function testPageIsPublic(string $path): void
    {
        self::createClient()->request('GET', $path);

        self::assertResponseIsSuccessful();
    }

    public static function publicPages(): iterable
    {
        yield ['/login'];
        yield ['/reset-password'];
    }

    #[DataProvider('protectedPages')]
    public function testPageNeedsLogin(string $path): void
    {
        self::createClient()->request('GET', $path);

        self::assertResponseRedirects('/login');
    }

    public static function protectedPages(): iterable
    {
        yield ['/'];
        yield ['/profile'];
        yield ['/profile/two-factor'];
    }

    public function testPasswordCanBeResetFromTheEmailedLink(): void
    {
        $client = self::createClient();
        $email = (string) $this->createUser()->getEmail();

        $form = $client->request('GET', '/reset-password')->filterXPath('//form[.//input[@type="email"]]')->form();
        $client->submit($form, [
            $this->field($client, 'input[type=email]') => $email,
        ]);

        self::assertResponseRedirects('/reset-password/check-email');
        self::assertEmailCount(1);
        $message = self::getMailerMessage();
        self::assertInstanceOf(Email::class, $message);
        self::assertEmailAddressContains($message, 'To', $email);
        self::assertEmailHasHeader($message, 'From');
        $html = $message->getHtmlBody();
        self::assertIsString($html);
        self::assertSame(1, preg_match('~/reset-password/reset/\w+~', $html, $link));

        $client->request('GET', $link[0]);
        $client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('input[type=password]');
    }

    public function testUserWithoutTwoFactorSignsStraightIn(): void
    {
        $client = self::createClient();
        $this->signIn($client, $this->createUser());

        $client->request('GET', '/profile/two-factor');
        self::assertResponseIsSuccessful();
    }

    public function testUserWithTwoFactorMustEnterTheEmailedCode(): void
    {
        $client = self::createClient();
        $user = $this->createUser(twoFactor: true);
        $this->signIn($client, $user);

        // Password alone must not open any page.
        $client->request('GET', '/profile');
        self::assertResponseRedirects('/2fa');

        $crawler = $client->followRedirect();
        self::assertResponseIsSuccessful();
        self::assertSelectorExists('[name=_auth_code]');

        $code = self::getContainer()->get(EntityManagerInterface::class)
            ->getRepository(User::class)->findOneBy([
                'email' => $user->getEmail(),
            ])?->getEmailAuthCode();
        $client->submit($crawler->filterXPath('//form[.//input[@name="_auth_code"]]')->form(), [
            '_auth_code' => $code,
        ]);

        $client->request('GET', '/profile');
        self::assertResponseIsSuccessful();
    }

    private function field(KernelBrowser $client, string $selector): string
    {
        return (string) $client->getCrawler()->filter($selector)->attr('name');
    }

    private function signIn(KernelBrowser $client, User $user): void
    {
        $form = $client->request('GET', '/login')->filterXPath('//form[.//input[@name="_password"]]')->form();
        $client->submit($form, [
            '_username' => $user->getEmail(),
            '_password' => self::PASSWORD,
        ]);

        self::assertResponseRedirects();
    }

    private function createUser(bool $twoFactor = false): User
    {
        $user = new User();
        $user->setEmail(uniqid('user', true) . '@example.com')
            ->setEnabled(true)
            ->setVerified(true);
        $user->setPassword(self::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, self::PASSWORD));
        $user->enableEmailAuth($twoFactor);

        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->persist($user);
        // Without a workspace every page redirects to onboarding (see TenancyTest).
        $entityManager->persist($tenant = new Tenant('Test workspace'));
        $entityManager->persist(new UserTenant($user, $tenant));
        $entityManager->flush();

        return $user;
    }
}
