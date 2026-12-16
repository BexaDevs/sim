<?php

namespace Modules\Relay\Exceptions;

use RuntimeException;

/** The sender encrypted for an out-of-date set of receivers: 409 with the current key set. */
class KeySetMismatch extends RuntimeException {}
