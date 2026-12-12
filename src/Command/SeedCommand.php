<?php

namespace App\Command;

use App\Entity\Post;
use App\Entity\User;
use App\Repository\PostRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

/**
 * The demo account and the demo posts every edition of the blog shares.
 * Running it again restores the demo posts and keeps the account's password.
 */
#[AsCommand(name: 'app:seed', description: 'Create the demo account and the demo posts')]
final class SeedCommand
{
    public const DEMO_EMAIL = 'demo@cipi.sh';

    public const DEMO_PASSWORD = 'Demo[123]@_CiPi!!!';

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserRepository $users,
        private readonly PostRepository $posts,
        private readonly UserPasswordHasherInterface $hasher,
        #[Autowire('%kernel.project_dir%/data/posts.json')]
        private readonly string $demoPosts,
    ) {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $user = $this->users->findOneByEmail(self::DEMO_EMAIL);

        if (!$user) {
            $user = (new User())->setName('Cipi Demo')->setEmail(self::DEMO_EMAIL)->setRoles(['ROLE_ADMIN']);
            $user->setPassword($this->hasher->hashPassword($user, self::DEMO_PASSWORD));
            $this->entityManager->persist($user);
            $io->writeln('Created the demo account <info>'.self::DEMO_EMAIL.'</info>');
        }

        $demo = json_decode((string) file_get_contents($this->demoPosts), true, flags: \JSON_THROW_ON_ERROR);

        foreach ($demo as $data) {
            $post = $this->posts->findOneBy(['slug' => $data['slug']]) ?? (new Post())->setSlug($data['slug'])->setUser($user);

            $post->setTitle($data['title'])
                ->setExcerpt($data['excerpt'])
                ->setBody($data['body'])
                ->setPublishedAt($data['published'] ? new \DateTimeImmutable("-{$data['days_ago']} days") : null);

            $this->entityManager->persist($post);
        }

        $this->entityManager->flush();

        $io->success(\count($demo).' demo posts seeded.');

        return Command::SUCCESS;
    }
}
