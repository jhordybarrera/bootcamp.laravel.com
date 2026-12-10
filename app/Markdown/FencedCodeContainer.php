<?php

namespace App\Markdown;

use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Node\Block\AbstractBlock;

class FencedCodeContainer extends AbstractBlock
{
    private array $attributes;

    public function __construct(FencedCode $fencedCode)
    {
        parent::__construct();

        $this->attributes = $this->parseAttributes($fencedCode);
        $this->appendChild($fencedCode);
    }

    public function filename(): ?string
    {
        $filename = $this->attributes['filename'] ?? null;

        return is_string($filename) ? $filename : null;
    }

    public function hasFilename(): bool
    {
        return isset($this->attributes['filename']);
    }

    public function tab(): ?string
    {
        $tab = $this->attributes['tab'] ?? null;

        return is_string($tab) ? $tab : null;
    }

    public function hasTab(): bool
    {
        return isset($this->attributes['tab']);
    }

    private function parseAttributes(FencedCode $fencedCode): array
    {
        $info = $fencedCode->getInfo();

        if ($info === null) {
            return [];
        }

        preg_match('/^(\w+\b(?!=))(?:\s(.*))?/', $info, $matches);
        $attributeString = $matches[2] ?? null;

        if ($attributeString === null) {
            return [];
        }

        preg_match_all(
            '/([^=\s]+)(?:=(?:["\']?((?:.(?!["\']?\s+(?:\S+)=|\s*\/?[>"\']))+.)["\']?))?/',
            $attributeString,
            $matches,
            PREG_UNMATCHED_AS_NULL
        );

        $attributes = [];

        foreach ($matches[1] as $index => $key) {
            $attributes[$key] = $matches[2][$index] ?? true;
        }

        return $attributes;
    }
}
