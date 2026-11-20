<?php

declare(strict_types=1);

namespace App\Http;

enum ErrorCode: string
{
    case IdempotencyKeyRequired = 'IDEMPOTENCY_KEY_REQUIRED';
    case IdempotencyKeyReused = 'IDEMPOTENCY_KEY_REUSED';
    case InsufficientBalance = 'INSUFFICIENT_BALANCE';
    case DestinationNotFound = 'DESTINATION_NOT_FOUND';
    case TransferRejected = 'TRANSFER_REJECTED';
    case CustomerNotActive = 'CUSTOMER_NOT_ACTIVE';
    case CustomerWithoutTaxId = 'CUSTOMER_WITHOUT_TAX_ID';
    case AliasAlreadyTaken = 'ALIAS_ALREADY_TAKEN';
    case BankUnavailable = 'BANK_UNAVAILABLE';
    case CvuNotFound = 'CVU_NOT_FOUND';
    case CvuAlreadyInactive = 'CVU_ALREADY_INACTIVE';
    case CvuAlreadyActive = 'CVU_ALREADY_ACTIVE';
    case CvuAlreadyClosed = 'CVU_ALREADY_CLOSED';
    case CustomerDeactivated = 'CUSTOMER_DEACTIVATED';
    case ActiveFeeAlreadyExists = 'ACTIVE_FEE_ALREADY_EXISTS';
    case CvuNotAvailableForFee = 'CVU_NOT_AVAILABLE_FOR_FEE';
    case CustomerAlreadyDeactivated = 'CUSTOMER_ALREADY_DEACTIVATED';
    case CustomerDeactivationInProgress = 'CUSTOMER_DEACTIVATION_IN_PROGRESS';
    case CustomerNotDeactivated = 'CUSTOMER_NOT_DEACTIVATED';
    case CustomerNotEligible = 'CUSTOMER_NOT_ELIGIBLE';
    case CustomerNotFound = 'CUSTOMER_NOT_FOUND';
    case CustomerNotPending = 'CUSTOMER_NOT_PENDING';
    case CustomerUnderage = 'CUSTOMER_UNDERAGE';
    case EmailDeliveryFailed = 'EMAIL_DELIVERY_FAILED';
    case Forbidden = 'FORBIDDEN';
    case FeeNotFound = 'FEE_NOT_FOUND';
    case FeeNotActive = 'FEE_NOT_ACTIVE';
    case FeeAlreadyInactive = 'FEE_ALREADY_INACTIVE';
    case FeeAlreadyActive = 'FEE_ALREADY_ACTIVE';
    case InternalError = 'INTERNAL_ERROR';
    case InvalidCredentials = 'INVALID_CREDENTIALS';
    case InvalidEmailConfirmationToken = 'INVALID_EMAIL_CONFIRMATION_TOKEN';
    case InvalidPasswordToken = 'INVALID_PASSWORD_TOKEN';
    case InvalidTwoFactorCode = 'INVALID_TWO_FACTOR_CODE';
    case InvalidWebhookSignature = 'INVALID_WEBHOOK_SIGNATURE';
    case TooManyLogInAttempts = 'TOO_MANY_LOGIN_ATTEMPTS';
    case TooManyRequests = 'TOO_MANY_REQUESTS';
    case TooManyTwoFactorAttempts = 'TOO_MANY_TWO_FACTOR_ATTEMPTS';
    case TwoFactorAlreadyEnabled = 'TWO_FACTOR_ALREADY_ENABLED';
    case TwoFactorNotEnabled = 'TWO_FACTOR_NOT_ENABLED';
    case TwoFactorNotStarted = 'TWO_FACTOR_NOT_STARTED';
    case Unauthenticated = 'UNAUTHENTICATED';
    case ValidationError = 'VALIDATION_ERROR';
    case VerificationEmailCooldown = 'VERIFICATION_EMAIL_COOLDOWN';
}
