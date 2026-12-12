<?php

namespace App\Twig;

use App\Blog\Stack;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Twig\Attribute\AsTwigFilter;
use Twig\Attribute\AsTwigFunction;

/**
 * The same small text format every edition renders: paragraphs split by a blank line,
 * "## " for a heading, `backticks` for code. Everything is escaped first.
 */
final class BlogExtension
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/public')]
        private readonly string $publicDir,
    ) {
    }

    #[AsTwigFilter('post_body', isSafe: ['html'])]
    public function postBody(string $body): string
    {
        $html = [];

        foreach (preg_split('/\n{2,}/', str_replace("\r\n", "\n", trim($body))) ?: [] as $chunk) {
            $chunk = trim($chunk);

            if ($chunk === '') {
                continue;
            }

            if (str_starts_with($chunk, '## ')) {
                $html[] = '<h2 class="mt-4 text-xl font-semibold tracking-tight text-foreground">'.$this->escape(trim(substr($chunk, 3))).'</h2>';

                continue;
            }

            $text = $this->escape(str_replace("\n", ' ', $chunk));
            $text = preg_replace('/`([^`]+)`/', '<code class="rounded bg-muted px-1.5 py-0.5 font-mono text-[0.875em]">$1</code>', $text);
            $html[] = '<p>'.$text.'</p>';
        }

        return implode("\n", $html);
    }

    #[AsTwigFilter('reading_time')]
    public function readingTime(string $body): string
    {
        $words = \count(preg_split('/\s+/', trim($body), -1, \PREG_SPLIT_NO_EMPTY) ?: []);

        return max(1, (int) round($words / 220)).' min read';
    }

    #[AsTwigFilter('excerpt_of')]
    public function excerptOf(?string $excerpt, string $body): string
    {
        if ($excerpt) {
            return $excerpt;
        }

        $text = trim((string) preg_replace('/\s+/', ' ', (string) preg_replace('/^## .*$/m', '', $body)));

        return mb_strlen($text) > 180 ? mb_substr($text, 0, 177).'…' : $text;
    }

    /**
     * @return array{name: string, tagline: string, repository: string, details: list<array{label: string, value: string}>}
     */
    #[AsTwigFunction('stack')]
    public function stack(): array
    {
        return [
            'name' => Stack::NAME,
            'tagline' => Stack::TAGLINE,
            'repository' => Stack::REPOSITORY,
            'details' => Stack::details(),
        ];
    }

    /**
     * A file of public/ with its modification time, so a deploy never serves yesterday's stylesheet.
     */
    #[AsTwigFunction('versioned')]
    public function versioned(string $path): string
    {
        $file = $this->publicDir.'/'.ltrim($path, '/');

        return '/'.ltrim($path, '/').(is_file($file) ? '?v='.filemtime($file) : '');
    }

    private function escape(string $text): string
    {
        return htmlspecialchars($text, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
    }
}
