<?php

declare(strict_types=1);

namespace ValorePay\Fees\Infrastructure\Http\Fees;

use App\Http\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use ValorePay\Access\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Access\Application\VerifyTwoFactorChallenge\TooManyTwoFactorAttemptsException;
use ValorePay\Fees\Application\Contracts\CustomerCvusInterface;
use ValorePay\Fees\Application\Exceptions\ActiveFeeAlreadyExistsException;
use ValorePay\Fees\Application\Exceptions\CustomerNotEligibleException;
use ValorePay\Fees\Application\Exceptions\CvuNotAvailableForFeeException;
use ValorePay\Fees\Application\Exceptions\FeeNotFoundException;
use ValorePay\Fees\Application\UpdateFee\UpdateFeeCommand;
use ValorePay\Fees\Application\UpdateFee\UpdateFeeHandler;
use ValorePay\Fees\Domain\Fee\Exceptions\FeeAccountWithoutCustomerException;
use ValorePay\Fees\Domain\Fee\Exceptions\FeeNotActiveException;
use ValorePay\Fees\Domain\Fee\FeeMethod;
use ValorePay\Fees\Domain\Fee\FeePercentage;
use ValorePay\Fees\Domain\Fee\FeeTerms;
use ValorePay\Fees\Domain\Fee\FeeType;
use ValorePay\Fees\Domain\Fee\FixedFee;

final class UpdateFeeController
{
    public function __construct(
        private readonly UpdateFeeHandler $handler,
        private readonly CustomerCvusInterface $customerCvus,
    ) {}

    /**
     * @throws FeeNotFoundException
     * @throws FeeNotActiveException
     * @throws FeeAccountWithoutCustomerException
     * @throws CustomerNotEligibleException
     * @throws CvuNotAvailableForFeeException
     * @throws ActiveFeeAlreadyExistsException
     * @throws InvalidTwoFactorCodeException
     * @throws TooManyTwoFactorAttemptsException
     */
    public function __invoke(UpdateFeeRequest $request, string $id): JsonResponse
    {
        $admin = $request->user('admin') ?? throw new AuthenticationException;
        $fee = $this->handler->handle(new UpdateFeeCommand(
            (string) $admin->getAuthIdentifier(),
            (string) $request->ip(),
            $id,
            new FeeTerms(
                FeeType::from($request->validated('type')),
                FeeMethod::from($request->validated('method')),
                new FeePercentage((int) $request->validated('fee_percentage')),
                new FixedFee((int) $request->validated('fee_fix')),
            ),
            $request->validated('customer_id'),
            $request->validated('cvu_id'),
            $request->validated('code'),
        ));
        $cvuId = $fee->cvuId();
        $numbers = $cvuId === null ? [] : $this->customerCvus->numbersByIds([$cvuId]);

        return ApiResponse::success('Fee updated.', new FeeResource($fee, cvu: $cvuId === null ? null : ($numbers[$cvuId] ?? null)));
    }
}
