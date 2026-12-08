<?php

use App\Enums\Role;
use App\Models\Announcement;
use App\Models\Setting;

it('has no recipients pages or routes any more', function () {
    $admin = makeAdmin();

    $this->actingAs($admin)->get('/admin/recipients')->assertNotFound();
    $this->actingAs($admin)->get('/admin')->assertDontSee('Recipients');
    expect(\Illuminate\Support\Facades\Schema::hasTable('payment_recipients'))->toBeFalse();
});

it('shows the three payment routes and filters payments by route', function () {
    $admin = makeAdmin();
    $s = makeStudent();
    makePayment($s, ['route' => \App\Enums\PaymentRoute::CountryAdmin, 'pastor_name' => null, 'reference' => 'REF-COUNTRY']);
    makePayment($s, ['route' => \App\Enums\PaymentRoute::Pastor, 'reference' => 'REF-PASTOR']);
    makePayment($s, ['route' => \App\Enums\PaymentRoute::Account, 'pastor_name' => null, 'reference' => 'REF-ACCOUNT']);

    $page = $this->actingAs($admin)->get('/admin/payments')->assertOk()
        ->assertSee('Country level admin · 1')->assertSee('Direct to pastor · 1')->assertSee('Account · 1');
    expect(substr_count($page->getContent(), 'class="badge'))->toBeGreaterThanOrEqual(6);

    $this->actingAs($admin)->get('/admin/payments?route=account')->assertOk()
        ->assertSee('Account', false)->assertDontSee('Pastor John');
    $this->actingAs($admin)->get('/admin/payments?route=pastor')->assertOk()->assertSee('Direct to pastor · Pastor John');
});

it('settings has only the contact section', function () {
    $this->actingAs(makeAdmin(Role::SuperAdmin))->get('/admin/settings')
        ->assertOk()->assertSee('Contact')->assertDontSee('How students pay');
});

it('renders the main admin pages with the new design', function () {
    $admin = makeAdmin(Role::SuperAdmin);
    $s = makeStudent();
    $p = makePayment($s);

    foreach (['/admin', '/admin/students', '/admin/students/create', "/admin/students/{$s->uuid}", '/admin/courses', '/admin/courses/create',
        '/admin/payments', "/admin/payments/{$p->uuid}", '/admin/announcements', '/admin/announcements/create', '/admin/settings'] as $url) {
        $this->actingAs($admin)->get($url)->assertOk()->assertSee('Amen Bible College');
    }
});

it('creates an announcement that students of the audience can see', function () {
    $admin = makeAdmin();

    $this->actingAs($admin)->post('/admin/announcements', [
        'title' => 'Exam week', 'body' => 'Starts Monday', 'audience' => 'all', 'is_published' => '1',
    ])->assertRedirect('/admin/announcements');

    expect(Announcement::count())->toBe(1);
    actingAsStudentToken(makeStudent())->getJson('/api/v1/student/announcements')->assertOk()->assertJsonPath('data.0.title', 'Exam week');
});

it('keeps drafts and other-course announcements away from students', function () {
    Announcement::create(['title' => 'Draft', 'body' => 'x', 'audience' => 'all', 'is_published' => false]);
    Announcement::create(['title' => 'Other course', 'body' => 'x', 'audience' => 'course', 'course_id' => makeCourse()->id, 'is_published' => true]);

    actingAsStudentToken(makeStudent())->getJson('/api/v1/student/announcements')->assertOk()->assertJsonCount(0, 'data');
});

it('restricts settings to super admins', function () {
    $this->actingAs(makeAdmin())->get('/admin/settings')->assertStatus(403);

    $this->actingAs(makeAdmin(Role::SuperAdmin))->put('/admin/settings', [
        'contact_email' => 'office@amen.org', 'contact_whatsapp' => '+41791112233',
    ])->assertSessionHasNoErrors();

    expect(Setting::get('contact_whatsapp'))->toBe('+41791112233');
    actingAsStudentToken(makeStudent())->getJson('/api/v1/student/contact')->assertJsonPath('data.email', 'office@amen.org');
});

it('validates the WhatsApp number format', function () {
    $this->actingAs(makeAdmin(Role::SuperAdmin))->put('/admin/settings', ['contact_whatsapp' => '079 123'])->assertSessionHasErrors('contact_whatsapp');
});
