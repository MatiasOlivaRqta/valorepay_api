<?php

declare(strict_types=1);

namespace ValorePay\Audit\Domain\AuditEntry;

enum AuditAction: string
{
    case FeeCreated = 'fee_created';
    case FeeUpdated = 'fee_updated';
    case FeeDeactivated = 'fee_deactivated';
    case FeeReactivated = 'fee_reactivated';
    case FeeDeactivatedWithCustomer = 'fee_deactivated_with_customer';
    case FeeReactivatedWithCustomer = 'fee_reactivated_with_customer';
    case PasswordVerified = 'password_verified';
    case LoggedIn = 'logged_in';
    case LoggedOut = 'logged_out';
    case RecoveryCodeUsed = 'recovery_code_used';
    case CustomerUpdated = 'customer_updated';
    case CustomerEmailConfirmed = 'customer_email_confirmed';
    case CustomerLoggedOut = 'customer_logged_out';
    case CustomerRecoveryCodeUsed = 'customer_recovery_code_used';
    case CustomerCreated = 'customer_created';
    case CustomerActivated = 'customer_activated';
    case CustomerDeactivated = 'customer_deactivated';
    case CustomerReactivated = 'customer_reactivated';
    case VerificationEmailResent = 'verification_email_resent';
    case VerificationEmailResendFailed = 'verification_email_resend_failed';
    case CvuOpened = 'cvu_opened';
    case CvuAliasChanged = 'cvu_alias_changed';
    case CvuDeactivated = 'cvu_deactivated';
    case CvuClosed = 'cvu_closed';
    case CvuReactivated = 'cvu_reactivated';
}
