<?php

declare(strict_types=1);

namespace ValorePay\Fees\Domain\Fee\Exceptions;

use RuntimeException;

final class FeeNotDeactivatedWithCustomerException extends RuntimeException {}
