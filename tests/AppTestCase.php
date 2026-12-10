<?php

namespace App\Tests;

use App\Entity\Post;
use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * Every test starts from empty tables of the test database (blog_test), migrated once by CI or by hand:
 *   php bin/console doctrine:database:create --env=test
 *   php bin/console doctrine:migrations:migrate --env=test --no-interaction
 */
abstract class AppTestCase extends WebTestCase
{
    protected KernelBrowser $client;

    protected EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        $this->client = static::createClient();
        $this->entityManager = static::getContainer()->get(EntityManagerInterface::class);

        $connection = $this->entityManager->getConnection();
        $connection->executeStatement('DELETE FROM posts');
        $connection->executeStatement('DELETE FROM users');
    }

    protected function createUser(string $email = 'admin@example.com', string $password = 'password'): User
    {
        $user = (new User())->setName('Admin')->setEmail($email)->setRoles(['ROLE_ADMIN']);
        $user->setPassword(static::getContainer()->get(UserPasswordHasherInterface::class)->hashPassword($user, $password));

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }

    protected function createPost(User $user, string $title, bool $published = true, ?string $slug = null): Post
    {
        $post = (new Post())
            ->setUser($user)
            ->setTitle($title)
            ->setSlug($slug ?? strtolower(str_replace(' ', '-', $title)))
            ->setBody("A paragraph.\n\nAnother one.")
            ->setPublishedAt($published ? new \DateTimeImmutable('-1 day') : null);

        $this->entityManager->persist($post);
        $this->entityManager->flush();

        return $post;
    }

    protected function findPost(string $slug): ?Post
    {
        $this->entityManager->clear();

        return $this->entityManager->getRepository(Post::class)->findOneBy(['slug' => $slug]);
    }
}
