<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case BillingOperator = 'billing_operator';
    case Viewer = 'viewer';
    case Client = 'client';
}
