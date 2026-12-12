<?php

namespace App\Repository;

use App\Blog\Page;
use App\Entity\Post;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\String\Slugger\AsciiSlugger;

/**
 * @extends ServiceEntityRepository<Post>
 */
class PostRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Post::class);
    }

    /**
     * @return Page<Post>
     */
    public function publishedPage(int $page, int $perPage = 9): Page
    {
        $query = $this->createQueryBuilder('p')
            ->where('p.publishedAt IS NOT NULL')
            ->orderBy('p.publishedAt', 'DESC')
            ->addOrderBy('p.id', 'DESC');

        return $this->paginate($query, $page, $perPage);
    }

    /**
     * @return Page<Post>
     */
    public function adminPage(int $page, int $perPage = 10): Page
    {
        $query = $this->createQueryBuilder('p')
            ->orderBy('p.createdAt', 'DESC')
            ->addOrderBy('p.id', 'DESC');

        return $this->paginate($query, $page, $perPage);
    }

    public function findPublishedBySlug(string $slug): ?Post
    {
        return $this->createQueryBuilder('p')
            ->where('p.slug = :slug')
            ->andWhere('p.publishedAt IS NOT NULL')
            ->setParameter('slug', $slug)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @return array{total: int, published: int, drafts: int}
     */
    public function stats(): array
    {
        $total = $this->count();
        $published = (int) $this->createQueryBuilder('p')
            ->select('COUNT(p.id)')
            ->where('p.publishedAt IS NOT NULL')
            ->getQuery()
            ->getSingleScalarResult();

        return ['total' => $total, 'published' => $published, 'drafts' => $total - $published];
    }

    /**
     * A slug no other post has yet: "hello-world", then "hello-world-2"...
     */
    public function uniqueSlug(string $title): string
    {
        $base = (new AsciiSlugger())->slug($title)->lower()->toString() ?: 'post';
        $slug = $base;

        for ($suffix = 2; $this->count(['slug' => $slug]) > 0; ++$suffix) {
            $slug = $base.'-'.$suffix;
        }

        return $slug;
    }

    /**
     * @return Page<Post>
     */
    private function paginate(QueryBuilder $query, int $page, int $perPage): Page
    {
        $total = (int) (clone $query)->select('COUNT(p.id)')->resetDQLPart('orderBy')->getQuery()->getSingleScalarResult();
        $lastPage = max(1, (int) ceil($total / $perPage));
        $current = min(max(1, $page), $lastPage);

        $query->setFirstResult(($current - 1) * $perPage)->setMaxResults($perPage);

        return new Page(iterator_to_array(new Paginator($query, false)), $current, $lastPage, $total);
    }
}
