<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminPasswordTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_password_form_and_rotation(): void
    {
        $this->withoutVite();
        $old = Str::random(15);
        $new = Str::random(16);
        $admin = User::factory()->create(['vai_tro' => 'admin', 'password' => Hash::make($old)]);
        $this->actingAs($admin)->get('/admin')->assertSee('/admin/doi-mat-khau');
        $this->get('/admin/doi-mat-khau')->assertOk()->assertSee(route('account.password.update'))->assertSee('current_password')->assertDontSee($old);
        $this->get('/tai-khoan')->assertForbidden();
        $session = session()->getId();
        $this->from('/admin/doi-mat-khau')->put('/tai-khoan/doi-mat-khau', ['current_password' => $old, 'password' => $new, 'password_confirmation' => $new])->assertRedirect('/admin/doi-mat-khau')->assertSessionHas('success');
        $this->assertTrue(Hash::check($new, $admin->fresh()->password));
        $this->assertNotSame($session, session()->getId());
        $this->get('/admin/doi-mat-khau')->assertOk()->assertDontSee($new);
    }

    public function test_invalid_credentials_and_denied_roles_cannot_change_admin_password(): void
    {
        $this->withoutVite();
        $old = Str::random(16);
        $admin = User::factory()->create(['vai_tro' => 'admin', 'password' => Hash::make($old)]);
        $url = '/tai-khoan/doi-mat-khau';
        $form = '/admin/doi-mat-khau';
        $data = ['current_password' => $old, 'password' => Str::random(18)];
        $data['password_confirmation'] = $data['password'];
        $this->get($form)->assertRedirect('/dang-nhap');
        $this->put($url, $data)->assertRedirect('/dang-nhap');
        $this->actingAs(User::factory()->create())->get($form)->assertForbidden();
        $this->flushSession()->actingAs($admin);
        foreach ([['current_password' => 'wrong'], ['password' => 'short', 'password_confirmation' => 'short'], ['password_confirmation' => 'bad']] as $invalid) {
            $this->put($url, $invalid + $data)->assertSessionHasErrors(isset($invalid['current_password']) ? 'current_password' : 'password');
        }
        $admin->forceFill(['trang_thai' => 'vo_hieu_hoa'])->save();
        $this->actingAs($admin)->get($form)->assertForbidden();
        $this->actingAs($admin)->put($url, $data)->assertForbidden();
        $this->assertTrue(Hash::check($old, $admin->fresh()->password));
    }
}
