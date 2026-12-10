<?php

namespace App\Markdown;

use League\CommonMark\Node\Block\AbstractBlock;

class TabbedCode extends AbstractBlock
{
    public readonly string $group;

    /**
     * @param array<FencedCodeContainer> $children
     */
    public function __construct(array $children)
    {
        parent::__construct();

        $this->group = md5(implode('', array_map(
            static fn (FencedCodeContainer $child) => $child->tab() ?? '',
            $children
        )));

        $this->replaceChildren($children);
    }
}
