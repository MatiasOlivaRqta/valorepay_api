<?php

declare(strict_types=1);

namespace App\Http;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Exceptions\MissingAbilityException;
use Throwable;
use ValorePay\Access\Application\Exceptions\InvalidTwoFactorCodeException;
use ValorePay\Access\Application\GetCurrentAdmin\AdminNotFoundException;
use ValorePay\Access\Application\LogIn\InvalidCredentialsException;
use ValorePay\Access\Application\LogIn\TooManyLogInAttemptsException;
use ValorePay\Access\Application\VerifyTwoFactorChallenge\TooManyTwoFactorAttemptsException;
use ValorePay\Access\Domain\Admin\Exceptions\TwoFactorAlreadyEnabledException;
use ValorePay\Access\Domain\Admin\Exceptions\TwoFactorNotEnabledException;
use ValorePay\Access\Domain\Admin\Exceptions\TwoFactorNotStartedException;
use ValorePay\Accounts\Application\Exceptions\AliasAlreadyTakenException;
use ValorePay\Accounts\Application\Exceptions\BankRejectedException;
use ValorePay\Accounts\Application\Exceptions\BankUnavailableException;
use ValorePay\Accounts\Application\Exceptions\CustomerDeactivatedException as AccountsCustomerDeactivatedException;
use ValorePay\Accounts\Application\Exceptions\CustomerNotActiveException;
use ValorePay\Accounts\Application\Exceptions\CustomerNotFoundException as AccountsCustomerNotFoundException;
use ValorePay\Accounts\Application\Exceptions\CustomerWithoutTaxIdException;
use ValorePay\Accounts\Application\Exceptions\CvuNotFoundException;
use ValorePay\Accounts\Application\Exceptions\InsufficientBalanceException;
use ValorePay\Accounts\Domain\Cvu\Exceptions\CvuAlreadyActiveException;
use ValorePay\Accounts\Domain\Cvu\Exceptions\CvuAlreadyClosedException;
use ValorePay\Accounts\Domain\Cvu\Exceptions\CvuAlreadyInactiveException;
use ValorePay\Customers\Application\ConfirmEmail\InvalidEmailConfirmationTokenException;
use ValorePay\Customers\Application\CreatePassword\InvalidPasswordTokenException;
use ValorePay\Customers\Application\DeactivateCustomer\CustomerDeactivationInProgressException;
use ValorePay\Customers\Application\Exceptions\CustomerNotFoundException;
use ValorePay\Customers\Application\Exceptions\InvalidTwoFactorCodeException as ClientInvalidTwoFactorCodeException;
use ValorePay\Customers\Application\Exceptions\VerificationEmailFailedException;
use ValorePay\Customers\Application\LogIn\InvalidCredentialsException as ClientInvalidCredentialsException;
use ValorePay\Customers\Application\LogIn\TooManyLogInAttemptsException as ClientTooManyLogInAttemptsException;
use ValorePay\Customers\Application\VerifyTwoFactorChallenge\TooManyTwoFactorAttemptsException as ClientTooManyTwoFactorAttemptsException;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerAlreadyDeactivatedException;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerNotDeactivatedException;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerNotPendingException;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerPendingActivationException;
use ValorePay\Customers\Domain\Customer\Exceptions\CustomerUnderageException;
use ValorePay\Customers\Domain\Customer\Exceptions\InvalidPasswordException;
use ValorePay\Customers\Domain\Customer\Exceptions\TwoFactorAlreadyEnabledException as ClientTwoFactorAlreadyEnabledException;
use ValorePay\Customers\Domain\Customer\Exceptions\TwoFactorNotEnabledException as ClientTwoFactorNotEnabledException;
use ValorePay\Customers\Domain\Customer\Exceptions\TwoFactorNotStartedException as ClientTwoFactorNotStartedException;
use ValorePay\Customers\Domain\Customer\Exceptions\VerificationEmailCooldownException;
use ValorePay\Customers\Infrastructure\IdentityVerification\Didit\InvalidWebhookSignatureException;
use ValorePay\Fees\Application\Exceptions\ActiveFeeAlreadyExistsException;
use ValorePay\Fees\Application\Exceptions\CustomerNotEligibleException;
use ValorePay\Fees\Application\Exceptions\CustomerNotFoundException as FeesCustomerNotFoundException;
use ValorePay\Fees\Application\Exceptions\CvuNotAvailableForFeeException;
use ValorePay\Fees\Application\Exceptions\FeeNotFoundException;
use ValorePay\Fees\Domain\Fee\Exceptions\FeeAccountWithoutCustomerException;
use ValorePay\Fees\Domain\Fee\Exceptions\FeeAlreadyActiveException;
use ValorePay\Fees\Domain\Fee\Exceptions\FeeAlreadyInactiveException;
use ValorePay\Fees\Domain\Fee\Exceptions\FeeNotActiveException;
use ValorePay\Payments\Application\Exceptions\BankUnavailableException as PaymentsBankUnavailableException;
use ValorePay\Payments\Application\Exceptions\DestinationNotFoundException;
use ValorePay\Payments\Application\Exceptions\IdempotencyKeyRequiredException;
use ValorePay\Payments\Application\Exceptions\IdempotencyKeyReusedException;
use ValorePay\Payments\Application\Exceptions\TransferRejectedException;

final class ErrorMap
{
    /** @var array<class-string<Throwable>, array{status: int, code: ErrorCode, message: string}> */
    public const ERRORS = [
        InsufficientBalanceException::class => ['status' => 422, 'code' => ErrorCode::InsufficientBalance, 'message' => 'Insufficient balance.'],
        IdempotencyKeyRequiredException::class => ['status' => 400, 'code' => ErrorCode::IdempotencyKeyRequired, 'message' => 'The Idempotency-Key header is required.'],
        IdempotencyKeyReusedException::class => ['status' => 409, 'code' => ErrorCode::IdempotencyKeyReused, 'message' => 'The idempotency key was already used for a different request.'],
        DestinationNotFoundException::class => ['status' => 422, 'code' => ErrorCode::DestinationNotFound, 'message' => 'Destination account not found.'],
        TransferRejectedException::class => ['status' => 422, 'code' => ErrorCode::TransferRejected, 'message' => 'The bank rejected the transfer.'],
        PaymentsBankUnavailableException::class => ['status' => 503, 'code' => ErrorCode::BankUnavailable, 'message' => 'The bank is unavailable. Please try again.'],
        ClientInvalidCredentialsException::class => ['status' => 401, 'code' => ErrorCode::InvalidCredentials, 'message' => 'Invalid credentials.'],
        ClientTooManyLogInAttemptsException::class => ['status' => 429, 'code' => ErrorCode::TooManyLogInAttempts, 'message' => 'Too many login attempts. Try again later.'],
        ClientInvalidTwoFactorCodeException::class => ['status' => 422, 'code' => ErrorCode::InvalidTwoFactorCode, 'message' => 'Invalid two-factor code.'],
        ClientTooManyTwoFactorAttemptsException::class => ['status' => 429, 'code' => ErrorCode::TooManyTwoFactorAttempts, 'message' => 'Too many wrong codes. Try again later.'],
        ClientTwoFactorNotEnabledException::class => ['status' => 409, 'code' => ErrorCode::TwoFactorNotEnabled, 'message' => 'Two-factor authentication is not enabled.'],
        ClientTwoFactorAlreadyEnabledException::class => ['status' => 409, 'code' => ErrorCode::TwoFactorAlreadyEnabled, 'message' => 'Two-factor authentication is already enabled.'],
        ClientTwoFactorNotStartedException::class => ['status' => 409, 'code' => ErrorCode::TwoFactorNotStarted, 'message' => 'Two-factor linking was not started.'],
        CustomerNotActiveException::class => ['status' => 409, 'code' => ErrorCode::CustomerNotActive, 'message' => 'Only active customers with a CUIT can open a CVU.'],
        CustomerWithoutTaxIdException::class => ['status' => 409, 'code' => ErrorCode::CustomerWithoutTaxId, 'message' => 'The customer has no tax ID.'],
        AliasAlreadyTakenException::class => ['status' => 409, 'code' => ErrorCode::AliasAlreadyTaken, 'message' => 'The alias is already taken.'],
        BankUnavailableException::class => ['status' => 502, 'code' => ErrorCode::BankUnavailable, 'message' => 'The bank is unavailable. Please try again.'],
        BankRejectedException::class => ['status' => 502, 'code' => ErrorCode::BankUnavailable, 'message' => 'The bank is unavailable. Please try again.'],
        CvuNotFoundException::class => ['status' => 404, 'code' => ErrorCode::CvuNotFound, 'message' => 'CVU not found.'],
        CvuAlreadyInactiveException::class => ['status' => 409, 'code' => ErrorCode::CvuAlreadyInactive, 'message' => 'The CVU is already inactive.'],
        CvuAlreadyActiveException::class => ['status' => 409, 'code' => ErrorCode::CvuAlreadyActive, 'message' => 'The CVU is already active.'],
        CvuAlreadyClosedException::class => ['status' => 409, 'code' => ErrorCode::CvuAlreadyClosed, 'message' => 'The CVU is already closed.'],
        AccountsCustomerDeactivatedException::class => ['status' => 409, 'code' => ErrorCode::CustomerDeactivated, 'message' => 'The customer is deactivated.'],
        FeeNotFoundException::class => ['status' => 404, 'code' => ErrorCode::FeeNotFound, 'message' => 'Fee not found.'],
        FeeNotActiveException::class => ['status' => 409, 'code' => ErrorCode::FeeNotActive, 'message' => 'Only active fees can be edited.'],
        FeeAccountWithoutCustomerException::class => ['status' => 422, 'code' => ErrorCode::ValidationError, 'message' => 'An account fee requires a customer.'],
        FeeAlreadyInactiveException::class => ['status' => 409, 'code' => ErrorCode::FeeAlreadyInactive, 'message' => 'The fee is already inactive.'],
        FeeAlreadyActiveException::class => ['status' => 409, 'code' => ErrorCode::FeeAlreadyActive, 'message' => 'The fee is already active.'],
        CustomerNotEligibleException::class => ['status' => 422, 'code' => ErrorCode::CustomerNotEligible, 'message' => 'The customer cannot receive new fees.'],
        CvuNotAvailableForFeeException::class => ['status' => 422, 'code' => ErrorCode::CvuNotAvailableForFee, 'message' => 'The CVU is not available for this fee.'],
        ActiveFeeAlreadyExistsException::class => ['status' => 409, 'code' => ErrorCode::ActiveFeeAlreadyExists, 'message' => 'An active fee already exists for this type and method.'],
        InvalidEmailConfirmationTokenException::class => ['status' => 422, 'code' => ErrorCode::InvalidEmailConfirmationToken, 'message' => 'Invalid email confirmation token.'],
        VerificationEmailFailedException::class => ['status' => 503, 'code' => ErrorCode::EmailDeliveryFailed, 'message' => 'The email could not be sent. Please try again.'],
        InvalidPasswordException::class => ['status' => 422, 'code' => ErrorCode::ValidationError, 'message' => 'The password does not meet the requirements.'],
        InvalidPasswordTokenException::class => ['status' => 422, 'code' => ErrorCode::InvalidPasswordToken, 'message' => 'Invalid password token.'],
        ThrottleRequestsException::class => ['status' => 429, 'code' => ErrorCode::TooManyRequests, 'message' => 'Too many requests. Try again later.'],
        InvalidWebhookSignatureException::class => ['status' => 401, 'code' => ErrorCode::InvalidWebhookSignature, 'message' => 'Invalid webhook signature.'],
        CustomerNotFoundException::class => ['status' => 404, 'code' => ErrorCode::CustomerNotFound, 'message' => 'Customer not found.'],
        AccountsCustomerNotFoundException::class => ['status' => 404, 'code' => ErrorCode::CustomerNotFound, 'message' => 'Customer not found.'],
        FeesCustomerNotFoundException::class => ['status' => 404, 'code' => ErrorCode::CustomerNotFound, 'message' => 'Customer not found.'],
        CustomerAlreadyDeactivatedException::class => ['status' => 409, 'code' => ErrorCode::CustomerAlreadyDeactivated, 'message' => 'Customer already deactivated.'],
        CustomerPendingActivationException::class => ['status' => 409, 'code' => ErrorCode::CustomerNotActive, 'message' => 'Only active customers can be deactivated.'],
        CustomerDeactivationInProgressException::class => ['status' => 409, 'code' => ErrorCode::CustomerDeactivationInProgress, 'message' => 'Another admin is already deactivating this customer. Please try again in a moment.'],
        CustomerNotDeactivatedException::class => ['status' => 409, 'code' => ErrorCode::CustomerNotDeactivated, 'message' => 'Customer is not deactivated.'],
        CustomerNotPendingException::class => ['status' => 409, 'code' => ErrorCode::CustomerNotPending, 'message' => 'The customer is not pending verification.'],
        CustomerUnderageException::class => ['status' => 422, 'code' => ErrorCode::CustomerUnderage, 'message' => 'The customer must be at least 18 years old.'],
        VerificationEmailCooldownException::class => ['status' => 429, 'code' => ErrorCode::VerificationEmailCooldown, 'message' => 'Wait a minute before resending the verification email.'],
        MissingAbilityException::class => ['status' => 403, 'code' => ErrorCode::Forbidden, 'message' => 'Forbidden.'],
        InvalidCredentialsException::class => ['status' => 401, 'code' => ErrorCode::InvalidCredentials, 'message' => 'Invalid credentials.'],
        InvalidTwoFactorCodeException::class => ['status' => 422, 'code' => ErrorCode::InvalidTwoFactorCode, 'message' => 'Invalid two-factor code.'],
        TooManyLogInAttemptsException::class => ['status' => 429, 'code' => ErrorCode::TooManyLogInAttempts, 'message' => 'Too many login attempts. Try again later.'],
        TooManyTwoFactorAttemptsException::class => ['status' => 429, 'code' => ErrorCode::TooManyTwoFactorAttempts, 'message' => 'Too many wrong codes. Try again later.'],
        TwoFactorAlreadyEnabledException::class => ['status' => 409, 'code' => ErrorCode::TwoFactorAlreadyEnabled, 'message' => 'Two-factor authentication is already enabled.'],
        TwoFactorNotEnabledException::class => ['status' => 409, 'code' => ErrorCode::TwoFactorNotEnabled, 'message' => 'Two-factor authentication is not enabled.'],
        TwoFactorNotStartedException::class => ['status' => 409, 'code' => ErrorCode::TwoFactorNotStarted, 'message' => 'Two-factor linking was not started.'],
        AuthenticationException::class => ['status' => 401, 'code' => ErrorCode::Unauthenticated, 'message' => 'Unauthenticated.'],
        AdminNotFoundException::class => ['status' => 401, 'code' => ErrorCode::Unauthenticated, 'message' => 'Unauthenticated.'],
        ValidationException::class => ['status' => 422, 'code' => ErrorCode::ValidationError, 'message' => 'The given data was invalid.'],
    ];

    /** @return array{status: int, code: ErrorCode, message: string}|null */
    public static function find(string $exceptionClass): ?array
    {
        foreach (self::ERRORS as $class => $error) {
            if (is_a($exceptionClass, $class, true)) {
                return $error;
            }
        }

        return null;
    }
}
