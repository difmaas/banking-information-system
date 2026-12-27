<?php

namespace Tests\Feature;

use App\Filament\Pages\CreditReport;
use App\Models\User;
use App\Modules\Gls\Models\ChartOfAccount;
use App\Modules\Gls\Models\JournalLine;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_report_service_aggregates_credit_data(): void
    {
        $service = app(ReportService::class);

        $this->assertGreaterThanOrEqual(1, $service->applicationsByStatus()->count());
        $this->assertGreaterThanOrEqual(1, $service->portfolio()->count());
        $this->assertGreaterThanOrEqual(1, $service->installmentsReceived()->count());
    }

    public function test_trial_balance_is_balanced(): void
    {
        $trial = app(ReportService::class)->trialBalance();

        $this->assertTrue($trial['balanced']);
        $this->assertEquals($trial['total_debit'], $trial['total_credit']);
    }

    public function test_general_ledger_returns_running_balance(): void
    {
        $account = ChartOfAccount::query()->where('code', '1300')->firstOrFail();

        $ledger = app(ReportService::class)->generalLedger($account->id);

        $expected = JournalLine::query()
            ->where('account_id', $account->id)
            ->selectRaw('COALESCE(SUM(debit), 0) - COALESCE(SUM(credit), 0) as balance')
            ->value('balance');

        $this->assertGreaterThanOrEqual(1, $ledger->count());
        $this->assertEqualsWithDelta((float) $expected, $ledger->last()['balance'], 0.01);
    }

    public function test_status_filter_keeps_matching_installment_rows(): void
    {
        $komite = User::query()->where('email', 'komite@bis.test')->firstOrFail();
        $this->actingAs($komite);

        $component = Livewire::test(CreditReport::class)
            ->set('status', 'Aktif');

        $this->assertNotEmpty($component->instance()->installments());

        $component->set('status', 'Ditolak');

        $this->assertEmpty($component->instance()->installments());
    }

    public function test_financial_pages_render_for_authorized_roles(): void
    {
        $pages = [
            ['/admin/credit-report', 'komite@bis.test'],
            ['/admin/financial-report', 'komite@bis.test'],
        ];

        foreach ($pages as [$uri, $email]) {
            $user = User::query()->where('email', $email)->firstOrFail();

            $this->flushSession();

            $response = $this->actingAs($user)->get($uri);

            $response->assertOk();
        }
    }

    public function test_financial_report_is_hidden_from_teller(): void
    {
        $user = User::query()->where('email', 'teller@bis.test')->firstOrFail();

        $this->actingAs($user)->get('/admin/financial-report')->assertForbidden();
    }

    public function test_credit_report_is_hidden_from_staff(): void
    {
        $user = User::query()->where('email', 'staf@bis.test')->firstOrFail();

        $this->actingAs($user)->get('/admin/credit-report')->assertForbidden();
    }

    public function test_admin_dashboard_renders_report_widgets(): void
    {
        $user = User::query()->where('email', 'admin@bis.test')->firstOrFail();

        $this->actingAs($user)->get('/admin')->assertOk();
    }
}
