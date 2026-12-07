<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Sheets\Enums;

enum ValueRenderOption: string
{
    case FormattedValue = 'FORMATTED_VALUE';

    case UnformattedValue = 'UNFORMATTED_VALUE';

    case Formula = 'FORMULA';
}
