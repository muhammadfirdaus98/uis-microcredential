<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The message is written for the person who tries to log in.
 */
class GoogleLoginRefused extends RuntimeException {}
