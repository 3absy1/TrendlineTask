<?php

namespace App\Enums;

enum ChargeType: string
{
    case TrialConversion = 'trial_conversion';
    case Renewal = 'renewal';
    case Recovery = 'recovery';
}
