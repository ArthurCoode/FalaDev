<?php

namespace App\Interview\Exceptions;

use RuntimeException;

/**
 * The interviewer could not choose the next question. Nothing of the
 * current step is saved, so the user can simply try again.
 */
class InterviewerUnavailable extends RuntimeException {}
