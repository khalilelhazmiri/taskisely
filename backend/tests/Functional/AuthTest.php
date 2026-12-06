<?php

declare(strict_types=1);

namespace App\Tests\Functional;

final class AuthTest extends ApiTestCase
{
    public function testRegisterReturnsTokenAndUser(): void
    {
        $data = $this->request('POST', '/api/auth/register', [
            'email' => 'New.User@Example.com',
            'password' => 'supersecret',
            'fullName' => 'New User',
        ]);

        $this->assertStatus(201);
        self::assertNotEmpty($data['token']);
        self::assertSame('new.user@example.com', $data['user']['email']);
        self::assertSame('NU', $data['user']['initials']);
        self::assertArrayNotHasKey('password', $data['user']);
    }

    public function testRegisterValidatesPayload(): void
    {
        $data = $this->request('POST', '/api/auth/register', ['email' => 'not-an-email', 'password' => 'short', 'fullName' => '']);

        $this->assertStatus(422);
        $fields = array_column($data['violations'], 'field');
        self::assertContains('email', $fields);
        self::assertContains('password', $fields);
        self::assertContains('fullName', $fields);
    }

    public function testRegisterRejectsDuplicateEmail(): void
    {
        $this->createUser('jane@example.com');

        $this->request('POST', '/api/auth/register', ['email' => 'JANE@example.com', 'password' => 'password123', 'fullName' => 'Jane']);

        $this->assertStatus(409);
    }

    public function testLoginWithValidCredentials(): void
    {
        $this->createUser('jane@example.com', 'password123');

        $data = $this->request('POST', '/api/auth/login', ['email' => 'jane@example.com', 'password' => 'password123']);

        $this->assertStatus(200);
        self::assertNotEmpty($data['token']);
        self::assertSame(3600, $data['expiresIn']);
    }

    public function testLoginWithInvalidCredentials(): void
    {
        $this->createUser('jane@example.com', 'password123');

        $data = $this->request('POST', '/api/auth/login', ['email' => 'jane@example.com', 'password' => 'wrong']);

        $this->assertStatus(401);
        self::assertSame('Invalid email or password.', $data['message']);
    }

    public function testProtectedRoutesRequireToken(): void
    {
        $data = $this->request('GET', '/api/me');

        $this->assertStatus(401);
        self::assertSame(401, $data['status']);
    }

    public function testMeReturnsCurrentUser(): void
    {
        $user = $this->createUser('jane@example.com');

        $data = $this->loginAs($user)->request('GET', '/api/me');

        $this->assertStatus(200);
        self::assertSame('jane@example.com', $data['email']);
        self::assertSame('Jane Doe', $data['fullName']);
    }

    public function testUpdateProfileAndPassword(): void
    {
        $user = $this->createUser('jane@example.com', 'password123');
        $this->loginAs($user);

        $data = $this->request('PATCH', '/api/me', ['fullName' => 'Jane Smith']);
        $this->assertStatus(200);
        self::assertSame('Jane Smith', $data['fullName']);

        $data = $this->request('PATCH', '/api/me', ['currentPassword' => 'nope', 'newPassword' => 'newpassword']);
        $this->assertStatus(422);
        self::assertSame('currentPassword', $data['violations'][0]['field']);

        $this->request('PATCH', '/api/me', ['currentPassword' => 'password123', 'newPassword' => 'newpassword']);
        $this->assertStatus(200);

        $this->logout()->request('POST', '/api/auth/login', ['email' => 'jane@example.com', 'password' => 'newpassword']);
        $this->assertStatus(200);
    }
}
