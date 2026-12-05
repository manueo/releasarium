<?php

declare(strict_types=1);

namespace Manueo\Releasarium\Tests\Unit;

use Manueo\Releasarium\Model\IntroTemplate;
use PHPUnit\Framework\TestCase;

final class IntroTemplateTest extends TestCase
{
    public function test_replaces_the_placeholders_with_the_month_and_the_number_of_releases(): void
    {
        $template = new IntroTemplate('Here is what changed in {month}: {count} releases.');

        $intro = $template->render('November 2025', 2);

        $this->assertSame('Here is what changed in November 2025: 2 releases.', $intro);
    }
}
