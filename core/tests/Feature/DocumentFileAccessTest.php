<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Cis\Models\Customer;
use App\Modules\Cis\Models\CustomerDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class DocumentFileAccessTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function createCustomer(int $channelUserId = 7): Customer
    {
        return Customer::query()->create([
            'channel_user_id' => $channelUserId,
            'nik' => '320101010101000'.$channelUserId,
            'name' => 'Nasabah '.$channelUserId,
            'email' => 'nasabah'.$channelUserId.'@bis.test',
        ]);
    }

    private function createDocument(Customer $customer, string $path = 'documents/7/ktp.png'): CustomerDocument
    {
        return $customer->documents()->create([
            'type' => 'ktp',
            'name' => 'ktp.png',
            'path' => $path,
            'size' => 1024,
            'mime' => 'image/png',
            'uploaded_at' => now(),
        ]);
    }

    private function fakeChannelFile(): void
    {
        config([
            'services.channel.base_url' => 'http://localhost:8000',
            'services.channel.service_token' => 'test-token',
            'services.channel.hmac_secret' => 'test-secret',
        ]);

        Http::fake([
            'http://localhost:8000/*' => Http::response('png-bytes', 200, ['Content-Type' => 'image/png']),
        ]);
    }

    public function test_authorized_staff_can_preview_customer_document(): void
    {
        $this->fakeChannelFile();

        $customer = $this->createCustomer();
        $document = $this->createDocument($customer);
        $staff = User::query()->where('email', 'staf@bis.test')->firstOrFail();

        $response = $this->actingAs($staff)
            ->get(route('admin.customers.documents.file', ['customer' => $customer, 'document' => $document]))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertSee('png-bytes', false);

        $this->assertStringContainsString('inline', $response->headers->get('Content-Disposition'));

        Http::assertSent(fn ($request): bool => $request->hasHeader('X-Service-Token')
            && $request->hasHeader('X-Signature')
            && str_contains($request->url(), '/api/internal/v1/customers/7/documents/file')
            && str_contains($request->url(), 'path=documents%2F7%2Fktp.png'));

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $staff->id,
            'action' => 'document.viewed',
            'subject_id' => $document->id,
        ]);
    }

    public function test_authorized_staff_can_download_customer_document(): void
    {
        $this->fakeChannelFile();

        $customer = $this->createCustomer();
        $document = $this->createDocument($customer);
        $komite = User::query()->where('email', 'komite@bis.test')->firstOrFail();

        $response = $this->actingAs($komite)
            ->get(route('admin.customers.documents.file', [
                'customer' => $customer,
                'document' => $document,
                'download' => 1,
            ]))
            ->assertOk();

        $this->assertStringContainsString('attachment', $response->headers->get('Content-Disposition'));

        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $komite->id,
            'action' => 'document.downloaded',
            'subject_id' => $document->id,
        ]);
    }

    public function test_teller_cannot_access_customer_document(): void
    {
        $this->fakeChannelFile();

        $customer = $this->createCustomer();
        $document = $this->createDocument($customer);
        $teller = User::query()->where('email', 'teller@bis.test')->firstOrFail();

        $this->actingAs($teller)
            ->get(route('admin.customers.documents.file', ['customer' => $customer, 'document' => $document]))
            ->assertForbidden();

        Http::assertNothingSent();
        $this->assertDatabaseMissing('audit_logs', ['action' => 'document.viewed']);
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $customer = $this->createCustomer();
        $document = $this->createDocument($customer);

        $this->get(route('admin.customers.documents.file', ['customer' => $customer, 'document' => $document]))
            ->assertRedirect('/admin/login');
    }

    public function test_document_must_belong_to_the_customer_in_the_route(): void
    {
        $this->fakeChannelFile();

        $customer = $this->createCustomer(7);
        $other = $this->createCustomer(8);
        $document = $this->createDocument($other, 'documents/8/ktp.png');
        $staff = User::query()->where('email', 'staf@bis.test')->firstOrFail();

        $this->actingAs($staff)
            ->get(route('admin.customers.documents.file', ['customer' => $customer, 'document' => $document]))
            ->assertNotFound();

        Http::assertNothingSent();
    }

    public function test_missing_channel_file_returns_not_found(): void
    {
        config([
            'services.channel.base_url' => 'http://localhost:8000',
            'services.channel.service_token' => 'test-token',
            'services.channel.hmac_secret' => 'test-secret',
        ]);

        Http::fake([
            'http://localhost:8000/*' => Http::response('', 404),
        ]);

        $customer = $this->createCustomer();
        $document = $this->createDocument($customer);
        $staff = User::query()->where('email', 'staf@bis.test')->firstOrFail();

        $this->actingAs($staff)
            ->get(route('admin.customers.documents.file', ['customer' => $customer, 'document' => $document]))
            ->assertNotFound();

        $this->assertDatabaseMissing('audit_logs', ['action' => 'document.viewed']);
    }

    public function test_document_view_permission_excludes_teller(): void
    {
        $this->assertTrue(User::query()->where('email', 'admin@bis.test')->firstOrFail()->can('cis.document.view'));
        $this->assertTrue(User::query()->where('email', 'staf@bis.test')->firstOrFail()->can('cis.document.view'));
        $this->assertTrue(User::query()->where('email', 'analis@bis.test')->firstOrFail()->can('cis.document.view'));
        $this->assertTrue(User::query()->where('email', 'komite@bis.test')->firstOrFail()->can('cis.document.view'));
        $this->assertFalse(User::query()->where('email', 'teller@bis.test')->firstOrFail()->can('cis.document.view'));
    }
}
