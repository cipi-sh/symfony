<?php

namespace App\Tests;

use App\Command\SeedCommand;
use App\Entity\Post;
use App\Entity\User;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

final class AdminTest extends AppTestCase
{
    public function testGuestsAreSentToTheLoginPage(): void
    {
        $this->client->request('GET', '/admin/posts');

        self::assertResponseRedirects('/login');
    }

    public function testTheDemoAccountCanSignIn(): void
    {
        $this->runCommand('app:seed');

        $this->client->request('GET', '/login');
        $this->client->submitForm('Sign in', [
            'email' => SeedCommand::DEMO_EMAIL,
            'password' => SeedCommand::DEMO_PASSWORD,
        ]);

        self::assertResponseRedirects('/admin/posts');
        $this->client->followRedirect();
        self::assertSelectorTextContains('h1', 'Posts');
    }

    public function testAWrongPasswordIsRejected(): void
    {
        $this->createUser('demo@cipi.sh');

        $this->client->request('GET', '/login');
        $this->client->submitForm('Sign in', ['email' => 'demo@cipi.sh', 'password' => 'nope']);
        $this->client->followRedirect();

        self::assertSelectorTextContains('form', 'Invalid credentials.');
    }

    public function testTheSeederIsSafeToRunTwice(): void
    {
        $this->runCommand('app:seed');
        $this->runCommand('app:seed');

        self::assertSame(1, $this->entityManager->getRepository(User::class)->count());
        self::assertSame(12, $this->entityManager->getRepository(Post::class)->count());
    }

    public function testTheDashboardCountsPosts(): void
    {
        $user = $this->createUser();
        $this->createPost($user, 'One');
        $this->createPost($user, 'Two', published: false);

        $this->client->loginUser($user);
        $crawler = $this->client->request('GET', '/admin/posts');

        self::assertResponseIsSuccessful();
        self::assertSame(['2', '1', '1'], $crawler->filter('p.tabular-nums')->each(fn ($node) => $node->text()));
    }

    public function testAPostCanBeCreated(): void
    {
        $this->client->loginUser($this->createUser());

        $this->client->request('GET', '/admin/posts/create');
        $this->client->submitForm('Create post', [
            'title' => 'Hello Symfony',
            'body' => 'Body.',
            'published' => '1',
        ]);

        self::assertResponseRedirects('/admin/posts');
        $post = $this->findPost('hello-symfony');
        self::assertNotNull($post);
        self::assertTrue($post->isPublished());
    }

    public function testSlugsStayUnique(): void
    {
        $user = $this->createUser();
        $this->createPost($user, 'Same title', slug: 'same-title');
        $this->client->loginUser($user);

        $this->client->request('GET', '/admin/posts/create');
        $this->client->submitForm('Create post', ['title' => 'Same title', 'body' => 'Body.']);

        self::assertResponseRedirects('/admin/posts');
        self::assertNotNull($this->findPost('same-title-2'));
    }

    public function testAPostNeedsATitleAndABody(): void
    {
        $this->client->loginUser($this->createUser());

        $this->client->request('GET', '/admin/posts/create');
        $this->client->submitForm('Create post', ['title' => ' ', 'body' => ' ']);

        self::assertResponseStatusCodeSame(422);
        self::assertSelectorTextContains('main form', 'The title field is required.');
        self::assertSelectorTextContains('main form', 'The body field is required.');
    }

    public function testUnpublishingTurnsAPostIntoADraft(): void
    {
        $user = $this->createUser();
        $post = $this->createPost($user, 'Live', slug: 'live');
        $this->client->loginUser($user);

        $this->client->request('GET', "/admin/posts/{$post->getId()}/edit");
        $form = $this->client->getCrawler()->selectButton('Save changes')->form();
        $form['title'] = 'Renamed';
        $form['published']->untick();
        $this->client->submit($form);

        self::assertResponseRedirects('/admin/posts');
        $post = $this->findPost('live');
        self::assertSame('Renamed', $post->getTitle());
        self::assertFalse($post->isPublished());
    }

    public function testAPostCanBeDeleted(): void
    {
        $user = $this->createUser();
        $post = $this->createPost($user, 'Doomed', slug: 'doomed');
        $this->client->loginUser($user);

        $this->client->request('GET', '/admin/posts');
        $this->client->submitForm('Delete post');

        self::assertResponseRedirects('/admin/posts');
        self::assertNull($this->findPost('doomed'));
    }

    public function testThePasswordCommandChangesAPassword(): void
    {
        $this->createUser('demo@cipi.sh');

        $tester = $this->runCommand('app:user:password', ['email' => 'DEMO@cipi.sh', '--password' => 'brand-new-secret']);

        $tester->assertCommandIsSuccessful();
        $this->entityManager->clear();
        $user = $this->entityManager->getRepository(User::class)->findOneBy(['email' => 'demo@cipi.sh']);
        self::assertTrue(static::getContainer()->get(UserPasswordHasherInterface::class)->isPasswordValid($user, 'brand-new-secret'));
    }

    /**
     * @param array<string, string> $input
     */
    private function runCommand(string $name, array $input = []): CommandTester
    {
        $application = new Application(static::$kernel);
        $tester = new CommandTester($application->find($name));
        $tester->execute($input);

        return $tester;
    }
}
