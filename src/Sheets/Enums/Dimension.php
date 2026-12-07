<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Sheets\Enums;

enum Dimension: string
{
    case Rows = 'ROWS';

    case Columns = 'COLUMNS';
}
