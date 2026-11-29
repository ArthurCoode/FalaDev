<?php

namespace App\Ai\Exceptions;

use RuntimeException;

/**
 * The model did not give a usable answer: network or provider error, a
 * refusal, a cut-off answer or JSON that does not decode.
 */
class ModelUnavailable extends RuntimeException {}
