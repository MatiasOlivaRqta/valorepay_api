<?php

declare(strict_types=1);

use ValorePay\Access\Application\Contracts\AccessTokenRevokerInterface;
use ValorePay\Access\Application\Contracts\AuditedAction;
use ValorePay\Access\Application\Contracts\AuditTrailInterface;
use ValorePay\Access\Application\LogOut\LogOutCommand;
use ValorePay\Access\Application\LogOut\LogOutHandler;
use ValorePay\Access\Domain\Admin\AdminId;

it('revokes the tokens of the admin in the command', function (): void {
    $revoker = new class implements AccessTokenRevokerInterface
    {
        /** @var list<string> */
        public array $revokedAdminIds = [];

        public function revokeAllFor(AdminId $adminId): void
        {
            $this->revokedAdminIds[] = $adminId->value;
        }
    };

    $auditTrail = new class implements AuditTrailInterface
    {
        public function record(string $adminId, AuditedAction $action, string $ipAddress): void {}
    };

    (new LogOutHandler($revoker, $auditTrail))->handle(new LogOutCommand('0199f1d2-6c3a-7b4e-9a2f-3d5c8e1f4a6b', '203.0.113.7'));

    expect($revoker->revokedAdminIds)->toBe(['0199f1d2-6c3a-7b4e-9a2f-3d5c8e1f4a6b']);
});
