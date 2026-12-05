<?php

declare(strict_types=1);

namespace Manueo\Releasarium\Tests\Unit;

use InvalidArgumentException;
use Manueo\Releasarium\View\View;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ViewTest extends TestCase
{
    private View $view;

    protected function setUp(): void
    {
        parent::setUp();

        $this->view = new View(__DIR__ . '/fixtures/templates');
    }

    public function test_renders_the_template_with_the_given_data(): void
    {
        $output = $this->view->render('greeting', ['name' => 'Anna']);

        $this->assertSame('Hello Anna', $output);
    }

    public function test_throws_an_exception_for_a_missing_template(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('"missing"');

        $this->view->render('missing');
    }

    public function test_passes_on_an_exception_of_the_template(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Broken template.');

        $this->view->render('failing');
    }

    public function test_closes_its_output_buffer_when_the_template_fails(): void
    {
        $level = ob_get_level();

        try {
            $this->view->render('failing');
        } catch (RuntimeException) {
            // Expected, see the test above. This test is about the buffer.
        }

        $this->assertSame($level, ob_get_level());
    }
}
