<?php

namespace Filament\Account\Auth;

use RuntimeException;

/**
 * Why a sign-in code was not sent or not accepted, in words ready to show on
 * the login page. Anything else that goes wrong (the mail server, for one) is
 * reported, never shown.
 */
class LoginCodeException extends RuntimeException {}
