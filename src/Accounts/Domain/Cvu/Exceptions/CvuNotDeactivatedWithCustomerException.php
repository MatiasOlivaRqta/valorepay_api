<?php

declare(strict_types=1);

namespace ValorePay\Accounts\Domain\Cvu\Exceptions;

use RuntimeException;

final class CvuNotDeactivatedWithCustomerException extends RuntimeException {}
