<?php

namespace App\Controller\Admin;

use App\Dto\PostInput;
use App\Entity\Post;
use App\Entity\User;
use App\Repository\PostRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

#[Route('/admin')]
#[IsGranted('ROLE_USER')]
final class PostController extends AbstractController
{
    public function __construct(
        private readonly PostRepository $posts,
        private readonly EntityManagerInterface $entityManager,
        private readonly ValidatorInterface $validator,
    ) {
    }

    #[Route('', name: 'admin', methods: ['GET'])]
    public function home(): Response
    {
        return $this->redirectToRoute('admin_posts');
    }

    #[Route('/posts', name: 'admin_posts', methods: ['GET'])]
    public function index(#[MapQueryParameter] int $page = 1): Response
    {
        return $this->render('admin/posts/index.html.twig', [
            'posts' => $this->posts->adminPage($page),
            'stats' => $this->posts->stats(),
        ]);
    }

    #[Route('/posts/create', name: 'admin_posts_create', methods: ['GET'])]
    public function create(): Response
    {
        return $this->render('admin/posts/create.html.twig', [
            'input' => new PostInput(),
            'errors' => [],
        ]);
    }

    #[Route('/posts', name: 'admin_posts_store', methods: ['POST'])]
    public function store(Request $request, #[CurrentUser] User $user): Response
    {
        $input = PostInput::fromRequest($request);

        if ($response = $this->invalid($request, $input, 'admin/posts/create.html.twig')) {
            return $response;
        }

        $post = $input->applyTo(new Post())
            ->setUser($user)
            ->setSlug($this->posts->uniqueSlug($input->title));

        $this->entityManager->persist($post);
        $this->entityManager->flush();

        $this->addFlash('status', 'Post created.');

        return $this->redirectToRoute('admin_posts');
    }

    #[Route('/posts/{id}/edit', name: 'admin_posts_edit', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function edit(int $id): Response
    {
        $post = $this->find($id);

        return $this->render('admin/posts/edit.html.twig', [
            'post' => $post,
            'input' => PostInput::fromPost($post),
            'errors' => [],
        ]);
    }

    #[Route('/posts/{id}', name: 'admin_posts_update', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function update(Request $request, int $id): Response
    {
        $post = $this->find($id);
        $input = PostInput::fromRequest($request);

        if ($response = $this->invalid($request, $input, 'admin/posts/edit.html.twig', ['post' => $post])) {
            return $response;
        }

        $input->applyTo($post);
        $this->entityManager->flush();

        $this->addFlash('status', 'Post saved.');

        return $this->redirectToRoute('admin_posts');
    }

    #[Route('/posts/{id}/delete', name: 'admin_posts_destroy', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function destroy(Request $request, int $id): Response
    {
        $post = $this->find($id);

        if (!$this->isCsrfTokenValid('delete-post-'.$id, $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $this->entityManager->remove($post);
        $this->entityManager->flush();

        $this->addFlash('status', 'Post deleted.');

        return $this->redirectToRoute('admin_posts');
    }

    private function find(int $id): Post
    {
        return $this->posts->find($id) ?? throw $this->createNotFoundException();
    }

    /**
     * The form again, with its errors, when the token or the input is not valid.
     *
     * @param array<string, mixed> $context
     */
    private function invalid(Request $request, PostInput $input, string $template, array $context = []): ?Response
    {
        if (!$this->isCsrfTokenValid('post-form', $request->request->getString('_token'))) {
            throw $this->createAccessDeniedException('Invalid CSRF token.');
        }

        $violations = $this->validator->validate($input);

        if (\count($violations) === 0) {
            return null;
        }

        $errors = [];
        foreach ($violations as $violation) {
            $errors[$violation->getPropertyPath()] ??= (string) $violation->getMessage();
        }

        return $this->render($template, [...$context, 'input' => $input, 'errors' => $errors], new Response(status: Response::HTTP_UNPROCESSABLE_ENTITY));
    }
}
