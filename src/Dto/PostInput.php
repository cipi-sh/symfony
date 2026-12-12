<?php

namespace App\Dto;

use App\Entity\Post;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * What the post form sends, validated before it touches a Post.
 */
final class PostInput
{
    #[Assert\NotBlank(message: 'The title field is required.')]
    #[Assert\Length(max: 255)]
    public string $title = '';

    #[Assert\Length(max: 300)]
    public ?string $excerpt = null;

    #[Assert\NotBlank(message: 'The body field is required.')]
    public string $body = '';

    public bool $published = false;

    public static function fromRequest(Request $request): self
    {
        $input = new self();
        $input->title = trim((string) $request->request->get('title', ''));
        $input->excerpt = trim((string) $request->request->get('excerpt', '')) ?: null;
        $input->body = trim((string) $request->request->get('body', ''));
        $input->published = $request->request->getBoolean('published');

        return $input;
    }

    public static function fromPost(Post $post): self
    {
        $input = new self();
        $input->title = $post->getTitle();
        $input->excerpt = $post->getExcerpt();
        $input->body = $post->getBody();
        $input->published = $post->isPublished();

        return $input;
    }

    public function applyTo(Post $post): Post
    {
        return $post
            ->setTitle($this->title)
            ->setExcerpt($this->excerpt)
            ->setBody($this->body)
            ->publish($this->published);
    }
}
