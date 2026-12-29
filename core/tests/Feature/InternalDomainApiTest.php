<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Cis\Services\CisService;
use App\Modules\Gls\Models\Journal;
use App\Modules\Lns\Models\Loan;
use App\Modules\Lns\Services\LnsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use RuntimeException;
use Tests\TestCase;

class InternalDomainApiTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.core.service_token' => 'test-token',
            'services.core.hmac_secret' => 'test-secret',
        ]);
    }

    public function test_customer_profile_requires_signature(): void
    {
        $this->getJson('/api/internal/v1/customers/1')->assertUnauthorized();
    }

    public function test_customer_profile_returns_seeded_customer(): void
    {
        $this->signedRequest('GET', '/api/internal/v1/customers/1')
            ->assertOk()
            ->assertJsonPath('name', 'Nasabah Demo')
            ->assertJsonPath('channel_user_id', 1);
    }

    public function test_customer_identity_can_be_updated_from_channel(): void
    {
        $this->signedRequest('PUT', '/api/internal/v1/customers/1', [
            'name' => 'Nasabah Sinkron',
            'email' => 'sinkron@bis.test',
        ])
            ->assertOk()
            ->assertJsonPath('name', 'Nasabah Sinkron')
            ->assertJsonPath('email', 'sinkron@bis.test');

        $this->assertDatabaseHas('customers', [
            'channel_user_id' => 1,
            'name' => 'Nasabah Sinkron',
            'email' => 'sinkron@bis.test',
        ]);
    }

    public function test_customer_identity_email_must_stay_unique(): void
    {
        app(CisService::class)->createCustomer(50, [
            'nik' => '3204500000000050',
            'name' => 'Nasabah Lain',
            'email' => 'lain@bis.test',
        ]);

        $this->signedRequest('PUT', '/api/internal/v1/customers/1', [
            'email' => 'lain@bis.test',
        ])->assertUnprocessable();
    }

    public function test_loan_products_and_customer_loans_are_exposed(): void
    {
        $this->signedRequest('GET', '/api/internal/v1/loan-products')
            ->assertOk()
            ->assertJsonPath('0.code', 'KM-01');

        $this->signedRequest('GET', '/api/internal/v1/customers/1/loans')
            ->assertOk()
            ->assertJsonFragment(['status' => 'Aktif']);
    }

    public function test_customer_notifications_are_exposed(): void
    {
        $response = $this->signedRequest('GET', '/api/internal/v1/customers/1/notifications')
            ->assertOk();

        $this->assertNotEmpty($response->json());
        $this->assertArrayHasKey('title', $response->json('0'));
        $this->assertArrayHasKey('message', $response->json('0'));
    }

    public function test_write_endpoint_is_idempotent(): void
    {
        $payload = [
            'product_id' => 1,
            'amount' => 5000000,
            'tenor_months' => 12,
        ];
        $headers = ['HTTP_IDEMPOTENCY_KEY' => (string) Str::uuid()];

        $first = $this->signedRequest('POST', '/api/internal/v1/customers/1/loans', $payload, $headers);
        $second = $this->signedRequest('POST', '/api/internal/v1/customers/1/loans', $payload, $headers);

        $first->assertCreated();
        $second->assertCreated()
            ->assertHeader('Idempotent-Replay', 'true');

        $this->assertSame($first->json('id'), $second->json('id'));
    }

    public function test_approval_workflow_disbursement_and_journal_are_consistent(): void
    {
        $service = app(LnsService::class);
        $created = $service->createLoan(1, [
            'product_id' => 1,
            'amount' => 10000000,
            'tenor_months' => 6,
        ]);

        $loanId = $created['id'];
        $officer = User::query()->where('email', 'staf@bis.test')->firstOrFail();
        $analyst = User::query()->where('email', 'analis@bis.test')->firstOrFail();
        $approver = User::query()->where('email', 'komite@bis.test')->firstOrFail();
        $teller = User::query()->where('email', 'teller@bis.test')->firstOrFail();
        $disburser = User::query()->where('email', 'teller2@bis.test')->firstOrFail();

        $service->verify($loanId, $officer->id, 'Diteruskan', null);

        $analysis = $service->analyze($loanId, $analyst->id, [
            'survey_result' => 'Survey lapangan selesai.',
            'collateral' => 'Deposito',
        ]);
        $this->assertSame('Layak', $analysis['recommendation']);

        $approval = $service->approve($loanId, $approver->id, 'Setuju');
        $this->assertSame('Disetujui', $approval['status']);

        $service->recordAkad($loanId, [
            'signer_name' => 'Nasabah Demo',
            'signed_at' => now()->toDateTimeString(),
        ], $teller->id);

        $disbursed = $service->disburse($loanId, $disburser->id);
        $this->assertSame('Aktif', $disbursed['status']);

        $loan = Loan::query()->findOrFail($loanId);

        $this->assertSame(6, $loan->installments()->count());
        $this->assertSame('Aktif', $loan->status);
        $this->assertSame($disburser->id, $loan->disbursed_by);
        $this->assertSame($teller->id, $loan->akad->recorded_by);

        $journal = Journal::query()->where('reference', 'DISB-'.$loanId)->firstOrFail();
        $debit = $journal->lines()->sum('debit');
        $credit = $journal->lines()->sum('credit');

        $this->assertEquals((float) $loan->amount, (float) $debit);
        $this->assertEquals((float) $debit, (float) $credit);
    }

    public function test_missing_customer_returns_404_instead_of_422(): void
    {
        $this->signedRequest('GET', '/api/internal/v1/customers/999')
            ->assertNotFound()
            ->assertJsonPath('message', 'Data tidak ditemukan.');
    }

    public function test_customer_can_be_created_from_channel_user(): void
    {
        $this->signedRequest('POST', '/api/internal/v1/customers', [
            'channel_user_id' => 99,
            'nik' => '3204999999999999',
            'name' => 'Nasabah Baru',
            'email' => 'baru99@example.com',
        ], ['HTTP_IDEMPOTENCY_KEY' => (string) Str::uuid()])
            ->assertCreated()
            ->assertJsonPath('channel_user_id', 99)
            ->assertJsonPath('name', 'Nasabah Baru');
    }

    public function test_customer_store_validation_still_returns_422(): void
    {
        $this->signedRequest('POST', '/api/internal/v1/customers', [
            'nik' => '123',
            'name' => 'Tanpa Channel User',
            'email' => 'tanpa@example.com',
        ])->assertUnprocessable();
    }

    public function test_loan_simulation_is_exposed(): void
    {
        $this->signedRequest('GET', '/api/internal/v1/parameters/required-documents')
            ->assertOk()
            ->assertJson(['ktp', 'kk', 'slip_gaji']);

        $this->signedRequest('POST', '/api/internal/v1/loan-simulations', [
            'product_id' => 1,
            'amount' => 10000000,
            'tenor_months' => 12,
        ])
            ->assertOk()
            ->assertJsonPath('monthly_installment', 958333.33)
            ->assertJsonPath('total_payment', 11499999.96);
    }

    public function test_write_requires_idempotency_key(): void
    {
        $this->signedRequest('POST', '/api/internal/v1/customers', [
            'channel_user_id' => 98,
            'nik' => '3204987654321098',
            'name' => 'Tanpa Idempotency Key',
            'email' => 'tanpa-key@example.com',
        ], ['HTTP_IDEMPOTENCY_KEY' => ''])
            ->assertStatus(400)
            ->assertJsonPath('message', 'Idempotency-Key header is required.');
    }

    public function test_idempotency_key_is_scoped_per_actor(): void
    {
        $payload = [
            'channel_user_id' => 97,
            'nik' => '3204976543211097',
            'name' => 'Cross Actor Demo',
            'email' => 'cross-actor@example.com',
        ];
        $key = (string) Str::uuid();

        $first = $this->signedRequest('POST', '/api/internal/v1/customers', $payload, [
            'HTTP_IDEMPOTENCY_KEY' => $key,
            'HTTP_X_ACTOR_ID' => '11',
        ]);
        $second = $this->signedRequest('POST', '/api/internal/v1/customers', [
            'channel_user_id' => 96,
            'nik' => '3204965432101096',
            'name' => 'Cross Actor Dua',
            'email' => 'cross-actor-dua@example.com',
        ], [
            'HTTP_IDEMPOTENCY_KEY' => $key,
            'HTTP_X_ACTOR_ID' => '12',
        ]);

        $first->assertCreated();
        $second->assertCreated();

        $this->assertNull($second->headers->get('Idempotent-Replay'));
        $this->assertNotSame($first->json('id'), $second->json('id'));
    }

    public function test_service_nonce_cannot_be_replayed(): void
    {
        $path = '/api/internal/v1/modules';
        $timestamp = (string) now()->timestamp;
        $nonce = (string) Str::uuid();
        $signature = hash_hmac('sha256', 'GET|'.$path.'|'.$timestamp.'|'.$nonce.'|', 'test-secret');
        $headers = [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SERVICE_TOKEN' => 'test-token',
            'HTTP_X_TIMESTAMP' => $timestamp,
            'HTTP_X_NONCE' => $nonce,
            'HTTP_X_SIGNATURE' => $signature,
        ];

        $this->call('GET', $path, [], [], [], $headers)->assertOk();
        $this->call('GET', $path, [], [], [], $headers)
            ->assertUnauthorized()
            ->assertJsonPath('message', 'Replayed request nonce.');
    }

    public function test_loan_purpose_and_customer_employment_fields_are_exposed(): void
    {
        $profile = $this->signedRequest('PUT', '/api/internal/v1/customers/1', [
            'work_duration' => 5,
            'monthly_expense' => 2100000,
        ])->assertOk();

        $this->assertSame(5, $profile->json('work_duration'));
        $this->assertEquals(2100000.0, (float) $profile->json('monthly_expense'));

        $created = $this->signedRequest('POST', '/api/internal/v1/customers/1/loans', [
            'product_id' => 1,
            'amount' => 5000000,
            'tenor_months' => 6,
            'purpose' => 'Renovasi rumah',
        ])->assertCreated()->assertJsonPath('purpose', 'Renovasi rumah');

        $this->signedRequest('GET', '/api/internal/v1/customers/1/loans/'.$created->json('id'))
            ->assertOk()
            ->assertJsonPath('purpose', 'Renovasi rumah')
            ->assertJsonPath('timeline.0.key', 'diajukan')
            ->assertJsonPath('timeline.0.state', 'done')
            ->assertJsonPath('timeline.1.state', 'current')
            ->assertJsonPath('rejection_reason', null);
    }

    public function test_create_loan_requires_all_required_documents(): void
    {
        app(CisService::class)->createCustomer(99, [
            'nik' => '3204999999999999',
            'name' => 'Nasabah Tanpa Dokumen',
            'email' => 'tanpa-dokumen@example.com',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Dokumen wajib belum lengkap');

        app(LnsService::class)->createLoan(99, [
            'product_id' => 1,
            'amount' => 5000000,
            'tenor_months' => 6,
        ]);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  array<string, string>  $extraHeaders
     */
    private function signedRequest(string $method, string $path, array $payload = [], array $extraHeaders = []): TestResponse
    {
        $body = $payload === [] ? '' : json_encode($payload, JSON_THROW_ON_ERROR);
        $timestamp = (string) now()->timestamp;
        $nonce = (string) Str::uuid();
        $signature = hash_hmac('sha256', $method.'|'.$path.'|'.$timestamp.'|'.$nonce.'|'.$body, 'test-secret');

        $headers = array_merge([
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_SERVICE_TOKEN' => 'test-token',
            'HTTP_X_TIMESTAMP' => $timestamp,
            'HTTP_X_NONCE' => $nonce,
            'HTTP_X_SIGNATURE' => $signature,
            'HTTP_X_ACTOR_ID' => '1',
            'HTTP_IDEMPOTENCY_KEY' => (string) Str::uuid(),
        ], $extraHeaders);

        return $this->call($method, $path, [], [], [], $headers, $body);
    }
}
