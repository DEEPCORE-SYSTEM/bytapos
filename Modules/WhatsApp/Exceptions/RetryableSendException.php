<?php

namespace Modules\WhatsApp\Exceptions;

/** Fallo temporal de Meta (429/5xx/red): el trabajo se reintenta. */
class RetryableSendException extends \RuntimeException {}
