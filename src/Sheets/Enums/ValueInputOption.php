<?php

declare(strict_types=1);

namespace Mpietrucha\Laravel\Essentials\Sheets\Enums;

enum ValueInputOption: string
{
    case Raw = 'RAW';

    case UserEntered = 'USER_ENTERED';
}
