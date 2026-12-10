<?php

namespace Tests\Unit;

use App\Markdown\FencedCodeExtension;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\MarkdownConverter;
use PHPUnit\Framework\TestCase;

class FencedCodeExtensionTest extends TestCase
{
    public function test_it_renders_filenames_and_tabbed_code_blocks(): void
    {
        $environment = new Environment();
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new FencedCodeExtension());

        $html = (new MarkdownConverter($environment))->convert(<<<'MARKDOWN'
```php filename="example file.php"
echo 'single';
```
```php tab=Class filename=counter.blade.php
echo 'class';
```
```php tab=Functional filename=counter.blade.php
echo 'functional';
```
MARKDOWN)->getContent();

        $this->assertStringContainsString('code-container-filename">example file.php', $html);
        $this->assertStringContainsString('class="tabbed-code"', $html);
        $this->assertStringContainsString('data-tab="Class"', $html);
        $this->assertStringContainsString('data-tab="Functional"', $html);
        $this->assertStringContainsString('code-container-filename">counter.blade.php', $html);
    }
}
