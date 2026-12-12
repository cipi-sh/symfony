<?php

namespace App\Blog;

/**
 * One page of a list: its items and where it sits among the others.
 *
 * @template T
 */
final readonly class Page
{
    /**
     * @param list<T> $items
     */
    public function __construct(
        public array $items,
        public int $current,
        public int $last,
        public int $total,
    ) {
    }

    /**
     * The page numbers to link: the first two, the last two and three on each side of the current one.
     *
     * @return list<int|null> null where pages are left out
     */
    public function numbers(): array
    {
        $numbers = [];
        $previous = 0;

        for ($n = 1; $n <= $this->last; ++$n) {
            if ($n > 2 && $n < $this->last - 1 && abs($n - $this->current) > 3) {
                continue;
            }

            if ($n - $previous > 1) {
                $numbers[] = null;
            }

            $numbers[] = $n;
            $previous = $n;
        }

        return $numbers;
    }
}
