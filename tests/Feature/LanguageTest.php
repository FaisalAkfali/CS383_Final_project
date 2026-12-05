<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LanguageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_switch_languages_and_keep_the_choice_in_the_session(): void
    {
        $this->post(route('language.update'), ['locale' => 'ar'])->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertSee('lang="ar" dir="rtl"', false)
            ->assertSee('طابق البطاقات وتجاوز أفضل نتيجة حققتها.')
            ->assertSee('طريقة اللعب')
            ->assertSee('أنماط اللعب');

        $this->get(route('login'))
            ->assertOk()
            ->assertSee('أدخل بيانات تسجيل الدخول')
            ->assertSee('ليس لديك حساب؟');

        $this->get(route('player.play'))
            ->assertOk()
            ->assertSee('lang="ar" dir="rtl"', false)
            ->assertSee('كلاسيكي')
            ->assertSee('بطاقة مخفية');

        $this->post(route('language.update'), ['locale' => 'en'])->assertRedirect();
        $this->get(route('player.play'))->assertSee('lang="en" dir="ltr"', false)->assertSee('Classic');
    }

    public function test_signed_in_user_language_is_saved_and_restored_without_a_session_preference(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('language.update'), ['locale' => 'ar'])->assertRedirect();
        $this->assertDatabaseHas('users', ['id' => $user->id, 'locale' => 'ar']);

        $this->flushSession();
        $this->actingAs($user->fresh())->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('lang="ar" dir="rtl"', false)
            ->assertSee('الملف الشخصي');
    }

    public function test_unsupported_language_is_rejected(): void
    {
        $user = User::factory()->create(['locale' => 'en']);

        $this->actingAs($user)->post(route('language.update'), ['locale' => 'fr'])
            ->assertSessionHasErrors('locale');
        $this->assertDatabaseHas('users', ['id' => $user->id, 'locale' => 'en']);
    }

    public function test_validation_and_authentication_errors_are_localized(): void
    {
        $this->withSession(['locale' => 'ar'])->post(route('register'), [
            'name' => '',
            'email' => 'not-an-email',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors([
            'name' => 'حقل الاسم مطلوب.',
            'email' => 'يجب أن يكون حقل البريد الإلكتروني بريداً إلكترونياً صالحاً.',
        ]);

        $this->withSession(['locale' => 'ar'])->post(route('login'), [
            'email' => 'unknown@example.com',
            'password' => 'incorrect',
        ])->assertSessionHasErrors(['email' => 'بيانات تسجيل الدخول غير صحيحة.']);
    }
}
