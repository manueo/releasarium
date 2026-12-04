<?php

declare(strict_types=1);

Namespace Manueo\Releasarium\Model;

final readonly class ReleaseNote
{

public function __construct(public int $id, public string $title, public string $content)
    {
    }


}
