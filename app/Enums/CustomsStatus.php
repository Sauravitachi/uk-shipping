<?php

declare(strict_types=1);

namespace App\Enums;

enum CustomsStatus: string
{
    case NotRequired = 'not_required';
    case Pending = 'pending';
    case Submitted = 'submitted';
    case Cleared = 'cleared';
}
