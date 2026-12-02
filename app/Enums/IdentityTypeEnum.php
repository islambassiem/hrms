<?php

declare(strict_types=1);

namespace App\Enums;

enum IdentityTypeEnum: int
{
    case NATIONAL_IDENTITY = 1;

    case GULF_ID = 2;

    case IQAMA = 3;

    case PASSPORT = 4;

    case BORDERLINE_NUMBER = 5;
}
