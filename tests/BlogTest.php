<?php

namespace App\Tests;

final class BlogTest extends AppTestCase
{
    public function testTheHomePageListsPublishedPosts(): void
    {
        $user = $this->createUser();
        $this->createPost($user, 'Live post');
        $this->createPost($user, 'Hidden draft', published: false);

        $crawler = $this->client->request('GET', '/');

        self::assertResponseIsSuccessful();
        self::assertCount(1, $crawler->filter('article'));
        self::assertSelectorTextContains('article h2', 'Live post');
    }

    public function testAPublishedPostHasItsOwnPage(): void
    {
        $this->createPost($this->createUser(), 'Hello Symfony', slug: 'hello-symfony');

        $this->client->request('GET', '/posts/hello-symfony');

        self::assertResponseIsSuccessful();
        self::assertSelectorTextContains('h1', 'Hello Symfony');
        self::assertSelectorExists('article p');
    }

    public function testDraftsAreNotPublic(): void
    {
        $this->createPost($this->createUser(), 'Secret', published: false, slug: 'secret');

        $this->client->request('GET', '/posts/secret');

        self::assertResponseStatusCodeSame(404);
    }

    public function testEveryPageSaysWhichStackServesIt(): void
    {
        $this->client->request('GET', '/');

        self::assertSelectorTextContains('footer', 'Served by Symfony');
    }

    public function testTheHealthRouteAnswers(): void
    {
        $this->client->request('GET', '/up');

        self::assertResponseIsSuccessful();
    }
}
