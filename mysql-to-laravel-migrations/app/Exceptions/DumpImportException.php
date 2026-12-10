<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * An uploaded dump contains a statement that MySQL refused to run.
 */
class DumpImportException extends RuntimeException {}
