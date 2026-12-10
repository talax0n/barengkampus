<?php

namespace Tests\Feature\Auth;

use App\Enums\Gender;
use App\Models\Faculty;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Ayu Lestari',
            'email' => 'ayu.lestari@binus.ac.id',
            'nim' => '2602123456',
            'faculty_id' => Faculty::factory()->create()->id,
            'gender' => 'female',
            'phone' => '081234567890',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], $overrides);
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')->assertStatus(200)->assertSee('binus.ac.id');
    }

    public function test_registers_with_binus_email_case_insensitive(): void
    {
        $this->post('/register', $this->payload(['email' => 'A.B@BINUS.AC.ID']))->assertRedirect('/dashboard');

        $this->assertAuthenticated();
        $user = User::first();
        $this->assertSame('a.b@binus.ac.id', $user->email);
        $this->assertSame(Gender::Female, $user->gender);
        $this->assertSame('2602123456', $user->nim);
    }

    #[DataProvider('badEmails')]
    public function test_rejects_non_campus_email(string $email): void
    {
        $this->post('/register', $this->payload(['email' => $email]))->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public static function badEmails(): array
    {
        return [['a@gmail.com'], ['a@binus.ac.id.evil.com'], ['a@notbinus.ac.id'], ['a@mail.binus.ac.id']];
    }

    public function test_requires_nim_faculty_gender_and_phone(): void
    {
        $this->post('/register', $this->payload(['nim' => '', 'faculty_id' => 999, 'gender' => 'other', 'phone' => '']))
            ->assertSessionHasErrors(['nim', 'faculty_id', 'gender', 'phone']);
    }

    public function test_unverified_user_cannot_open_find_ride(): void
    {
        $this->actingAs(User::factory()->unverified()->create())
            ->get('/rides/search')->assertRedirect('/verify-email');
    }

    public function test_register_is_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/register', $this->payload(['email' => "x{$i}@gmail.com"]));
        }
        $this->post('/register', $this->payload(['email' => 'y@gmail.com']))->assertStatus(429);
    }
}
