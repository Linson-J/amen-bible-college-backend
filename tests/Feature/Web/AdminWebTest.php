<?php

use App\Enums\PaymentStatus;
use App\Enums\Role;

it('redirects guests to the login page', function () {
    $this->get('/admin/students')->assertRedirect('/admin/login');
});

it('logs an admin in and shows the dashboard', function () {
    makeAdmin(Role::Admin, ['email' => 'boss@test.org']);

    $this->post('/admin/login', ['email' => 'boss@test.org', 'password' => 'Passw0rd!x'])->assertRedirect('/admin');
    $this->get('/admin')->assertOk()->assertSee('Dashboard');
});

it('does not let a student log in to the web admin', function () {
    makeStudent(['email' => 'joshua@test.org']);

    $this->post('/admin/login', ['email' => 'joshua@test.org', 'password' => 'Passw0rd!x'])->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('keeps a student session out of /admin even if one existed', function () {
    $s = makeStudent();

    $this->actingAs($s->user)->get('/admin/students')->assertStatus(403);
});

it('lets the seeded super admin in with Admin@123 and no forced password change', function () {
    $this->post('/admin/login', ['email' => 'admin@example.org', 'password' => 'Admin@123'])->assertRedirect('/admin');
    $this->get('/admin/students')->assertOk();
});

it('offers a show/hide button on the password fields', function () {
    $this->get('/admin/login')->assertSee('Show password', false)->assertSee("show ? 'text' : 'password'", false);
    $this->actingAs(makeAdmin())->get('/admin/password')->assertOk()->assertSee('Confirm new password');
});

it('protects web forms with a CSRF token', function () {
    // Laravel skips CSRF verification while running tests, so assert the token is wired into the forms
    // and that the web group (which carries VerifyCsrfToken) is what serves /admin.
    $this->get('/admin/login')->assertSee('name="_token"', false);
    expect(app('router')->getRoutes()->match(request()->create('/admin/login', 'POST'))->gatherMiddleware())
        ->toContain('web');
});

it('renders the student page with payments and the one-time password', function () {
    $admin = makeAdmin();
    $s = makeStudent(['name' => 'Joshua B']);
    makePayment($s);

    $this->actingAs($admin)->withSession(['temporary_password' => 'Tmp-pass-123'])->get("/admin/students/{$s->uuid}")
        ->assertOk()->assertSee('Joshua B')->assertSee('Tmp-pass-123')->assertSee('submitted');

    $this->flushSession();
    $this->actingAs($admin)->get("/admin/students/{$s->uuid}")->assertDontSee('Tmp-pass-123');
});

it('creates a student from the web form', function () {
    $admin = makeAdmin();

    $this->actingAs($admin)->post('/admin/students', ['name' => 'New One', 'email' => 'new@test.org', 'date_of_birth' => '2001-05-04'])
        ->assertRedirect()->assertSessionHas('temporary_password');
});

it('changes a payment status through the web admin and enforces rules', function () {
    $admin = makeAdmin();
    $p = makePayment(makeStudent());

    $this->actingAs($admin)->patch("/admin/payments/{$p->uuid}/status", ['status' => 'rejected'])->assertSessionHasErrors();
    $this->actingAs($admin)->patch("/admin/payments/{$p->uuid}/status", ['status' => 'approved'])->assertSessionHasNoErrors();

    expect($p->fresh()->status)->toBe(PaymentStatus::Approved);
});

it('opens a student directly from a single search hit', function () {
    $admin = makeAdmin();
    $s = makeStudent(['name' => 'Zacharias Unique']);

    $this->actingAs($admin)->get('/admin/search?q=Zacharias')->assertRedirect(route('admin.students.show', $s));
});

it('sends security headers', function () {
    $this->get('/admin/login')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'DENY');
});

it('trusts the hosting proxy so HTTPS and signed URLs resolve correctly', function () {
    $res = $this->withHeaders(['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'college.example.org'])
        ->get('/admin/login');

    $res->assertOk()->assertHeader('Strict-Transport-Security');
});

it('fails loudly when a proof upload to the object store fails', function () {
    expect(config('filesystems.disks.s3.throw'))->toBeTrue();
});
