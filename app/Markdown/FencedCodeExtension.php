<?php

namespace App\Markdown;

use League\CommonMark\Environment\EnvironmentBuilderInterface;
use League\CommonMark\Event\DocumentParsedEvent;
use League\CommonMark\Extension\CommonMark\Node\Block\FencedCode;
use League\CommonMark\Extension\ExtensionInterface;
use League\CommonMark\Node\Block\Document;
use League\CommonMark\Node\Node;
use League\CommonMark\Node\Query;
use League\CommonMark\Renderer\ChildNodeRendererInterface;
use League\CommonMark\Renderer\NodeRendererInterface;
use League\CommonMark\Util\HtmlElement;

class FencedCodeExtension implements ExtensionInterface
{
    public function register(EnvironmentBuilderInterface $environment): void
    {
        $environment->addEventListener(DocumentParsedEvent::class, [$this, 'onDocumentParsed']);

        $renderer = new class implements NodeRendererInterface {
            public function render(Node $node, ChildNodeRendererInterface $childRenderer)
            {
                if ($node instanceof FencedCodeContainer) {
                    return $this->renderContainer($node, $childRenderer);
                }

                if ($node instanceof TabbedCode) {
                    return $this->renderTabbedCode($node, $childRenderer);
                }

                throw new \InvalidArgumentException('Unsupported fenced code node.');
            }

            private function renderContainer(
                FencedCodeContainer $node,
                ChildNodeRendererInterface $childRenderer
            ): HtmlElement {
                $separator = $childRenderer->getInnerSeparator();

                return new HtmlElement(
                    'div',
                    array_filter([
                        'class' => implode(' ', array_filter([
                            'code-container',
                            $node->parent() instanceof TabbedCode && $node->previous() === null
                                ? 'active'
                                : null,
                        ])),
                        'data-tab' => $node->tab(),
                    ]),
                    [
                        $separator,
                        $this->renderFilename($node),
                        $node->hasFilename() ? $separator : null,
                        $childRenderer->renderNodes($node->children()),
                        $separator,
                    ]
                );
            }

            private function renderTabbedCode(
                TabbedCode $node,
                ChildNodeRendererInterface $childRenderer
            ): HtmlElement {
                $separator = $childRenderer->getInnerSeparator();

                return new HtmlElement(
                    'div',
                    [
                        'class' => 'tabbed-code',
                        'data-group' => $node->group,
                    ],
                    [
                        $separator,
                        new HtmlElement(
                            'div',
                            ['class' => 'tabbed-code-nav'],
                            [
                                $separator,
                                ...array_map(
                                    static fn (FencedCodeContainer $code) => new HtmlElement(
                                        'button',
                                        array_filter([
                                            'type' => 'button',
                                            'class' => implode(' ', array_filter([
                                                'tabbed-code-nav-button',
                                                $code->previous() === null ? 'active' : null,
                                            ])),
                                            'data-tab' => $code->tab(),
                                        ]),
                                        $code->tab()
                                    ) . $separator,
                                    $node->children()
                                ),
                            ]
                        ),
                        $separator,
                        new HtmlElement(
                            'div',
                            ['class' => 'tabbed-code-body'],
                            [
                                $separator,
                                $childRenderer->renderNodes($node->children()),
                                $separator,
                            ]
                        ),
                        $separator,
                    ]
                );
            }

            private function renderFilename(FencedCodeContainer $node): ?HtmlElement
            {
                if (! $node->hasFilename()) {
                    return null;
                }

                return new HtmlElement(
                    'div',
                    ['class' => 'code-container-filename'],
                    [$node->filename()]
                );
            }
        };

        $environment->addRenderer(FencedCodeContainer::class, $renderer);
        $environment->addRenderer(TabbedCode::class, $renderer);
    }

    public function onDocumentParsed(DocumentParsedEvent $event): void
    {
        $nodes = (new Query())
            ->where(Query::type(FencedCode::class))
            ->findAll($event->getDocument());

        $codeContainers = [];

        foreach ($nodes as $node) {
            $codeContainer = new FencedCodeContainer(clone $node);
            $node->replaceWith($codeContainer);
            $codeContainers[] = $codeContainer;
        }

        foreach ($codeContainers as $codeContainer) {
            $this->tab($codeContainer);
        }
    }

    private function tab(FencedCodeContainer $node): void
    {
        if (! $node->parent() instanceof Document || ! $node->hasTab()) {
            return;
        }

        $nodes = [];
        while ($node instanceof FencedCodeContainer) {
            $nodes[] = $node;
            $node = $node->next();
        }

        $tabbedCode = new TabbedCode([
            clone $nodes[0],
            ...array_slice($nodes, 1),
        ]);

        $nodes[0]->replaceWith($tabbedCode);
    }
}
