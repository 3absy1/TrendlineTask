<?php

namespace App\Enums;

enum ChargeStatus: string
{
    case Succeeded = 'succeeded';
    case Failed = 'failed';
}
