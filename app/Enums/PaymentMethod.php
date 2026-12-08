<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Cash = 'cash';
    case BankTransfer = 'bank_transfer';
    case Twint = 'twint';
    case Upi = 'upi';
    case Other = 'other';
}
