<?php

namespace Tests\Feature\Smoke;

use Tests\TenantTestCase;

/**
 * Sending a real email through the mailer (array transport in tests): the reset
 * link email covers mail config, notifications and the mail views.
 */
class PasswordResetMailTest extends TenantTestCase
{
    public function test_password_reset_email_is_sent(): void
    {
        $this->post($this->tenantUrl('password/email'), ['email' => 'admin@admin.com'])
            ->assertSessionHasNoErrors();

        $messages = app('mail.manager')->mailer('array')->getSymfonyTransport()->messages();

        $this->assertCount(1, $messages);
        $email = $messages[0]->getOriginalMessage();
        $this->assertSame('admin@admin.com', $email->getTo()[0]->getAddress());
        $this->assertStringContainsString('password/reset/', $email->getHtmlBody());
    }
}
