<?php

namespace App\Enums;

enum OtpPurpose: string
{
    case ContactVerification = 'contact_verification';
    case PasswordReset = 'password_reset';
    case PhoneChange = 'phone_change';
}
