<?php

declare(strict_types=1);

namespace App\Enums;

enum UserRole: string
{
    case Client = 'client';
    case Dispatcher = 'dispatcher';
    case AccountManager = 'account_manager';
    case Admin = 'admin';
}
