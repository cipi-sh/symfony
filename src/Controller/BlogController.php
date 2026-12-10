<?php

namespace App\Controller;

use App\Repository\PostRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

final class BlogController extends AbstractController
{
    public function __construct(private readonly PostRepository $posts)
    {
    }

    #[Route('/', name: 'blog_index', methods: ['GET'])]
    public function index(#[MapQueryParameter] int $page = 1): Response
    {
        return $this->render('blog/index.html.twig', [
            'posts' => $this->posts->publishedPage($page),
        ]);
    }

    #[Route('/posts/{slug}', name: 'blog_show', methods: ['GET'])]
    public function show(string $slug): Response
    {
        $post = $this->posts->findPublishedBySlug($slug) ?? throw $this->createNotFoundException();

        return $this->render('blog/show.html.twig', ['post' => $post]);
    }
}
