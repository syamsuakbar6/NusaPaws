<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AuthAndAccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_displays_password_eye_toggle_and_allows_login_and_logout(): void
    {
        $customer = User::factory()->create([
            'password' => Hash::make('secret123'),
        ]);

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-password-toggle', false);

        $this->post(route('login.store'), [
            'email' => $customer->email,
            'password' => 'secret123',
        ])->assertRedirect(route('home'));

        $this->assertAuthenticatedAs($customer);

        $this->post(route('logout'))
            ->assertRedirect(route('home'));

        $this->assertGuest();
    }

    public function test_admin_login_redirects_to_admin_dashboard_and_blocks_customer(): void
    {
        $admin = User::factory()->admin()->create([
            'password' => Hash::make('admin12345'),
        ]);
        $customer = User::factory()->create();

        $this->actingAs($customer)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->post(route('logout'));

        $this->post(route('login.store'), [
            'email' => $admin->email,
            'password' => 'admin12345',
        ])->assertRedirect(route('admin.dashboard'));

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    public function test_user_can_register_as_customer(): void
    {
        $response = $this->post(route('register.store'), [
            'name' => 'Siti Aminah',
            'email' => 'siti@nusapaws.test',
            'phone' => '081234567890',
            'address' => 'Jl. Anggrek No. 5',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'siti@nusapaws.test')->firstOrFail();
        $this->assertSame(UserRole::Customer, $user->role);
        $this->assertSame('081234567890', $user->phone);
    }

    public function test_authenticated_user_can_change_password_only_with_valid_current_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('oldpass123'),
        ]);

        $this->actingAs($user)
            ->put(route('account.password.update'), [
                'current_password' => 'wrongpass',
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($user)
            ->put(route('account.password.update'), [
                'current_password' => 'oldpass123',
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('newpass123', $user->fresh()->password));
    }

    public function test_user_can_request_and_complete_forgot_password_reset(): void
    {
        Notification::fake();

        $user = User::factory()->create([
            'password' => Hash::make('before123'),
        ]);

        $this->post(route('password.email'), [
            'email' => $user->email,
        ])->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class);

        $token = Password::broker()->createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => $user->email,
            'password' => 'afterreset123',
            'password_confirmation' => 'afterreset123',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('afterreset123', $user->fresh()->password));
    }

    public function test_user_can_change_email_using_old_email_or_registered_phone_when_forgotten(): void
    {
        $user = User::factory()->create([
            'email' => 'lama@nusapaws.test',
            'phone' => '085566778899',
            'password' => Hash::make('secret123'),
        ]);

        // Mismatched old email fails
        $this->actingAs($user)
            ->put(route('account.email.update'), [
                'old_email' => 'salah@nusapaws.test',
                'new_email' => 'baru@nusapaws.test',
                'current_password' => 'secret123',
            ])
            ->assertSessionHasErrors('old_email');

        // Matching old email + password succeeds
        $this->actingAs($user)
            ->put(route('account.email.update'), [
                'old_email' => 'lama@nusapaws.test',
                'new_email' => 'baru@nusapaws.test',
                'current_password' => 'secret123',
            ])
            ->assertRedirect();

        $this->assertSame('baru@nusapaws.test', $user->fresh()->email);

        // Forgot old email mode using registered phone + password succeeds
        $this->actingAs($user->fresh())
            ->put(route('account.email.update'), [
                'forgot_old_email' => '1',
                'phone' => '085566778899',
                'new_email' => 'terbaru@nusapaws.test',
                'current_password' => 'secret123',
            ])
            ->assertRedirect();

        $this->assertSame('terbaru@nusapaws.test', $user->fresh()->email);
    }

    public function test_guest_who_forgot_email_can_recover_or_replace_email_using_phone_and_password(): void
    {
        $user = User::factory()->create([
            'email' => 'lupa@nusapaws.test',
            'phone' => '089988776655',
            'password' => Hash::make('rahasia123'),
        ]);

        // Wrong password rejected
        $this->post(route('password.forgot-email.store'), [
            'phone' => '089988776655',
            'password' => 'salahpass',
        ])->assertSessionHasErrors('phone');

        // Reveal email
        $this->post(route('password.forgot-email.store'), [
            'phone' => '089988776655',
            'password' => 'rahasia123',
        ])->assertSessionHas('recovered_email', 'lupa@nusapaws.test');

        // Directly replace email
        $this->post(route('password.forgot-email.store'), [
            'phone' => '089988776655',
            'password' => 'rahasia123',
            'new_email' => 'gantilangsung@nusapaws.test',
        ])->assertRedirect(route('login'));

        $this->assertSame('gantilangsung@nusapaws.test', $user->fresh()->email);
    }

    public function test_all_auth_and_account_pages_render_properly_with_password_toggles(): void
    {
        $this->get(route('home'))->assertOk()->assertSee('NusaPaws');
        $this->get(route('register'))->assertOk()->assertSee('data-password-toggle', false);
        $this->get(route('password.request'))->assertOk();
        $this->get(route('password.reset', ['token' => 'sample-token', 'email' => 'user@nusapaws.test']))
            ->assertOk()
            ->assertSee('data-password-toggle', false);
        $this->get(route('password.forgot-email'))->assertOk()->assertSee('data-password-toggle', false);

        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('account.settings'))
            ->assertOk()
            ->assertSee($user->email)
            ->assertSee('data-password-toggle', false);
    }

    public function test_authenticated_user_can_update_profile_information(): void
    {
        $user = User::factory()->create([
            'name' => 'Nama Lama',
            'phone' => '081100001111',
            'address' => 'Alamat Lama',
        ]);

        $this->actingAs($user)
            ->put(route('account.profile.update'), [
                'name' => 'Nama Baru',
                'phone' => '081100002222',
                'address' => 'Jl. Baru No. 99',
            ])
            ->assertRedirect();

        $user->refresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame('081100002222', $user->phone);
        $this->assertSame('Jl. Baru No. 99', $user->address);
    }
}
