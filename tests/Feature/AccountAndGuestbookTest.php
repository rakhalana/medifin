<?php

namespace Tests\Feature;

use App\Models\City;
use App\Models\FeedbackEntry;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AccountAndGuestbookTest extends TestCase
{
    use RefreshDatabase;

    private string $demoPassword;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->demoPassword = (string) config('medifin.demo_default_password', 'MedifinDemo!2026');
    }

    public function test_user_can_update_profile_and_password_without_mutating_identity_keys(): void
    {
        $buyer = User::query()->where('username', 'buyer_sby')->firstOrFail();
        $bandung = City::query()->where('name', 'Bandung')->firstOrFail();
        $originalCode = $buyer->user_code;
        $originalEmail = $buyer->email;

        $this->actingAs($buyer)->patch('/account/profile', [
            'name' => 'Dimas Santoso Baru',
            'date_of_birth' => '1998-04-22',
            'gender' => 'male',
            'address' => 'Jl. Braga No. 12',
            'city_id' => $bandung->id,
            'contact_no' => '081900112233',
            'paypal_id' => 'dimas.new@example.com',
            'preferred_locale' => 'en',
            'username' => 'hacked_name', // ignored
            'role' => 'admin', // ignored
        ])->assertRedirect('/account');

        $buyer->refresh();
        $this->assertSame('Dimas Santoso Baru', $buyer->name);
        $this->assertSame($bandung->id, $buyer->city_id);
        $this->assertSame('en', $buyer->preferred_locale);
        $this->assertSame('buyer_sby', $buyer->username);
        $this->assertSame($originalCode, $buyer->user_code);
        $this->assertSame($originalEmail, $buyer->email);
        $this->assertSame(User::ROLE_BUYER, $buyer->role);

        // Wrong current password rejected
        $this->actingAs($buyer)->from('/account')->patch('/account/password', [
            'current_password' => 'WrongOldPass!',
            'password' => 'NewSecretPass123!',
            'password_confirmation' => 'NewSecretPass123!',
        ])->assertRedirect('/account')->assertSessionHasErrors('current_password');

        // Valid current password updates hash
        $this->actingAs($buyer)->patch('/account/password', [
            'current_password' => $this->demoPassword,
            'password' => 'NewSecretPass123!',
            'password_confirmation' => 'NewSecretPass123!',
        ])->assertRedirect('/account');

        $this->assertTrue(Hash::check('NewSecretPass123!', $buyer->fresh()->password));
    }

    public function test_unified_guestbook_for_visitors_and_feedback_for_buyers(): void
    {
        // Visitor submits guestbook entry
        $this->post('/guestbook', [
            'author_name' => 'Pengunjung Umum',
            'author_email' => 'guest@example.com',
            'message' => 'Tampilan situs sangat bersih dan mudah dipahami.',
        ])->assertRedirect('/guestbook');

        $this->assertDatabaseHas('feedback_entries', [
            'type' => FeedbackEntry::TYPE_GUESTBOOK,
            'author_name' => 'Pengunjung Umum',
            'rating' => null,
        ]);

        // Visitor cannot submit rating
        $this->from('/guestbook')->post('/guestbook', [
            'author_name' => 'Pengunjung Rating',
            'rating' => 5,
            'message' => 'Mencoba mengirim rating tanpa login.',
        ])->assertRedirect('/guestbook')->assertSessionHasErrors('rating');

        // Authenticated buyer submits feedback with rating
        $buyer = User::query()->where('username', 'buyer_sby')->firstOrFail();
        $this->actingAs($buyer)->post('/guestbook', [
            'rating' => 5,
            'message' => 'Pengiriman cepat dan PDF laporan langsung masuk ke email.',
        ])->assertRedirect('/guestbook');

        $this->assertDatabaseHas('feedback_entries', [
            'user_id' => $buyer->id,
            'type' => FeedbackEntry::TYPE_FEEDBACK,
            'rating' => 5,
        ]);

        $this->get('/guestbook')->assertOk()
            ->assertSee('Pengunjung Umum')
            ->assertSee('Pengiriman cepat dan PDF laporan langsung masuk ke email.');
    }
}
