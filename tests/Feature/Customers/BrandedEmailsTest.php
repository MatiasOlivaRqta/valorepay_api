<?php

declare(strict_types=1);

use ValorePay\Customers\Infrastructure\Mail\EmailConfirmationMail;
use ValorePay\Customers\Infrastructure\Mail\PasswordLinkMail;
use ValorePay\Customers\Infrastructure\Mail\VerificationLinkMail;

it('verification email renders branded html with link and button', function (): void {
    $link = 'https://verify.didit.me/session/branded';

    (new VerificationLinkMail($link))
        ->assertSeeInHtml('ValorePay', false)
        ->assertSeeInHtml('Identity verification (KYC)')
        ->assertSeeInHtml('Verify your ValorePay account')
        ->assertSeeInHtml('Verify my identity')
        ->assertSeeInHtml('href="'.$link.'"', false);
});

it('password link email renders branded html with link, button and 10-minute expiry', function (): void {
    $link = 'https://client.valorepay.test/create-password?token=branded';

    (new PasswordLinkMail($link))
        ->assertSeeInHtml('Account access')
        ->assertSeeInHtml('Create your ValorePay password')
        ->assertSeeInHtml('Create my password')
        ->assertSeeInHtml('expires in 10 minutes')
        ->assertSeeInHtml('href="'.$link.'"', false);
});

it('email confirmation email renders branded html with link, button and 10-minute expiry', function (): void {
    $link = 'https://client.valorepay.test/confirm-email?token=branded';

    (new EmailConfirmationMail($link))
        ->assertSeeInHtml('Email confirmation')
        ->assertSeeInHtml('Confirm your new email')
        ->assertSeeInHtml('Confirm my email')
        ->assertSeeInHtml('expires in 10 minutes')
        ->assertSeeInHtml('href="'.$link.'"', false);
});

it('each email keeps a plain-text alternative with the link', function (): void {
    $link = 'https://client.valorepay.test/link?token=plain';

    (new VerificationLinkMail($link))->assertSeeInText($link);
    (new PasswordLinkMail($link))->assertSeeInText($link)->assertSeeInText('expires in 10 minutes');
    (new EmailConfirmationMail($link))->assertSeeInText($link)->assertSeeInText('expires in 10 minutes');
});
