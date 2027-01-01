<?php

namespace App\Service\Search;

final readonly class SearchResult
{
    public const string HIGHLIGHT_START = "\x01";
    public const string HIGHLIGHT_END = "\x02";

    /**
     * @param list<int>                         $ids
     * @param array<int, array<string, string>> $highlights Highlighted field fragments keyed by document id
     */
    public function __construct(
        public array $ids,
        public int $total,
        public array $highlights = [],
    ) {
    }
}
