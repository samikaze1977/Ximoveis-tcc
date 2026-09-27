<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The CPF API could not be reached at all — DNS, TLS, timeout or a refused
 * connection. Distinct from "the API answered and the document is not valid",
 * because only one of the two is the user's fault.
 */
class CpfApiUnavailableException extends RuntimeException
{
}
