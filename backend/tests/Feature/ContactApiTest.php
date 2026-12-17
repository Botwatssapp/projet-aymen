<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class ContactApiTest extends TestCase
{
    public function test_contact_message_accepts_valid_payload(): void
    {
        $this->postJson('/api/v1/contact', [
            'full_name' => 'Amina Benali',
            'email' => 'amina@example.com',
            'subject' => 'Question livraison',
            'message' => 'Bonjour, je souhaite connaître les délais pour Casablanca.',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.received', true);
    }

    public function test_newsletter_accepts_valid_email(): void
    {
        $this->postJson('/api/v1/newsletter', [
            'email' => 'newsletter@example.com',
        ])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.subscribed', true);
    }
}