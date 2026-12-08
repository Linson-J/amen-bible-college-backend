<?php

namespace App\Enums;

/** The three ways a student can pay. */
enum PaymentRoute: string
{
    case CountryAdmin = 'country_admin';   // paid to the country-level admin
    case Pastor = 'pastor';                // handed directly to a pastor
    case Account = 'account';              // paid straight into the college account

    public function label(): string
    {
        return match ($this) {
            self::CountryAdmin => 'Country level admin',
            self::Pastor => 'Direct to pastor',
            self::Account => 'Account',
        };
    }

    /** Badge colour used in the admin UI. */
    public function tone(): string
    {
        return match ($this) {
            self::CountryAdmin => 'info',
            self::Pastor => 'warn',
            self::Account => 'ok',
        };
    }
}
