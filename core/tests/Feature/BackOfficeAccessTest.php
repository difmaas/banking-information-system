<?php

namespace Tests\Feature;

use App\Filament\Pages\Approval;
use App\Filament\Pages\Payment as PaymentPage;
use App\Filament\Pages\PaymentReceipt;
use App\Filament\Pages\VerifyLoan;
use App\Filament\Resources\Permissions\Pages\CreatePermission;
use App\Filament\Resources\Roles\Pages\CreateRole;
use App\Filament\Resources\Roles\RoleResource;
use App\Models\AuditLog;
use App\Models\User;
use App\Modules\Lns\Models\Loan;
use App\Modules\Lns\Models\Payment;
use App\Modules\Lns\Services\LnsService;
use Filament\Enums\ThemeMode;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class BackOfficeAccessTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_permissions_follow_the_access_matrix(): void
    {
        $staf = Role::findByName('StafKredit', 'web');
        $komite = Role::findByName('Komite', 'web');
        $teller = Role::findByName('Teller', 'web');
        $admin = Role::findByName('Admin', 'web');

        $this->assertTrue($staf->hasPermissionTo('lns.verify'));
        $this->assertFalse($staf->hasPermissionTo('lns.approve'));
        $this->assertTrue($komite->hasPermissionTo('lns.approve'));
        $this->assertTrue($komite->hasPermissionTo('lns.reverse'));
        $this->assertTrue($komite->hasPermissionTo('cis.view'));
        $this->assertTrue($teller->hasPermissionTo('lns.disburse'));
        $this->assertTrue($teller->hasPermissionTo('lns.payment'));
        $this->assertFalse($teller->hasPermissionTo('lns.reverse'));
        $this->assertFalse($admin->hasPermissionTo('lns.approve'));
        $this->assertFalse($admin->hasPermissionTo('lns.disburse'));
        $this->assertTrue($admin->hasPermissionTo('parameters.manage'));
    }

    public function test_backoffice_is_light_only(): void
    {
        $panel = Filament::getPanel('admin');

        $this->assertFalse($panel->hasDarkMode());
        $this->assertFalse($panel->hasThemeSwitcher());
        $this->assertSame(ThemeMode::Light, $panel->getDefaultThemeMode());

        $staf = User::query()->where('email', 'staf@bis.test')->firstOrFail();

        $this->actingAs($staf)
            ->get('/admin')
            ->assertOk()
            ->assertSee("localStorage.setItem('filament:theme:mode', 'light')", false)
            ->assertDontSee('loadDarkMode', false)
            ->assertDontSee('class="dark"', false);
    }

    public function test_login_page_uses_core_branding(): void
    {
        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('Masuk ke Back-Office')
            ->assertSee('Gunakan akun internal Anda untuk mengelola operasional kredit.');
    }

    public function test_dashboard_shortcuts_follow_user_permissions(): void
    {
        $staf = User::query()->where('email', 'staf@bis.test')->firstOrFail();

        $this->actingAs($staf)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Selamat')
            ->assertSee('Staf Kredit')
            ->assertSee('Verifikasi Awal')
            ->assertDontSee('Persetujuan');
    }

    public function test_workflow_pages_are_role_gated(): void
    {
        $staf = User::query()->where('email', 'staf@bis.test')->firstOrFail();
        $teller = User::query()->where('email', 'teller@bis.test')->firstOrFail();

        $this->actingAs($staf);
        $this->assertTrue(VerifyLoan::canAccess());
        $this->assertFalse(Approval::canAccess());

        $this->actingAs($teller);
        $this->assertFalse(VerifyLoan::canAccess());
    }

    public function test_workflow_page_renders_for_authorized_role(): void
    {
        $staf = User::query()->where('email', 'staf@bis.test')->firstOrFail();

        $this->actingAs($staf)
            ->get('/admin/verify-loan')
            ->assertOk();
    }

    public function test_authorized_backoffice_pages_render(): void
    {
        $pages = [
            ['/admin/analyze-loan', 'analis@bis.test'],
            ['/admin/approval', 'komite@bis.test'],
            ['/admin/disbursement', 'teller@bis.test'],
            ['/admin/payment', 'teller@bis.test'],
            ['/admin/customers', 'staf@bis.test'],
            ['/admin/loans', 'staf@bis.test'],
            ['/admin/journals', 'komite@bis.test'],
            ['/admin/audit-trail', 'admin@bis.test'],
            ['/admin/roles', 'admin@bis.test'],
            ['/admin/roles/create', 'admin@bis.test'],
            ['/admin/permissions', 'admin@bis.test'],
            ['/admin/permissions/create', 'admin@bis.test'],
        ];

        foreach ($pages as [$uri, $email]) {
            $user = User::query()->where('email', $email)->firstOrFail();

            $this->flushSession();

            $response = $this->actingAs($user)->get($uri);

            $response->assertOk();
        }
    }

    public function test_teller_can_open_payment_receipt(): void
    {
        $teller = User::query()->where('email', 'teller@bis.test')->firstOrFail();
        $payment = Payment::query()->firstOrFail();

        $this->actingAs($teller)
            ->get(PaymentReceipt::getUrl(['payment' => $payment->id]))
            ->assertOk()
            ->assertSee($payment->reference);
    }

    public function test_staff_cannot_open_payment_receipt(): void
    {
        $staff = User::query()->where('email', 'staf@bis.test')->firstOrFail();
        $payment = Payment::query()->firstOrFail();

        $this->actingAs($staff)
            ->get(PaymentReceipt::getUrl(['payment' => $payment->id]))
            ->assertForbidden();
    }

    public function test_komite_can_view_customer_registration_data_and_analysis(): void
    {
        $komite = User::query()->where('email', 'komite@bis.test')->firstOrFail();
        $loan = Loan::query()->where('status', 'Analisis')->firstOrFail();

        $this->actingAs($komite)
            ->get('/admin/customers')
            ->assertOk();

        $this->actingAs($komite)
            ->get('/admin/loans/'.$loan->id)
            ->assertOk()
            ->assertSee('Rekomendasi Sistem')
            ->assertSee('Layak')
            ->assertSee('Survei demo selesai.')
            ->assertSee('Deposito')
            ->assertSee('Notifikasi');
    }

    public function test_pending_restructure_can_only_be_reviewed_by_another_komite(): void
    {
        $loan = Loan::query()->where('status', 'Aktif')->firstOrFail();
        $komite = User::query()->where('email', 'komite@bis.test')->firstOrFail();
        $komite2 = User::query()->where('email', 'komite2@bis.test')->firstOrFail();

        app(LnsService::class)->requestRestructure($loan->id, [
            'type' => 'Reschedule',
            'new_tenor_months' => 4,
            'new_interest_rate' => 1,
            'reason' => 'Nasabah kesulitan bayar',
        ], $komite->id);

        $this->actingAs($komite)
            ->get('/admin/loans/'.$loan->id)
            ->assertOk()
            ->assertDontSee('Setujui Restrukturisasi');

        $this->flushSession();

        $this->actingAs($komite2)
            ->get('/admin/loans/'.$loan->id)
            ->assertOk()
            ->assertSee('Setujui Restrukturisasi')
            ->assertSee('Tolak Restrukturisasi');
    }

    public function test_approval_page_exposes_analysis_details(): void
    {
        $komite = User::query()->where('email', 'komite@bis.test')->firstOrFail();

        $this->actingAs($komite);

        Livewire::test(Approval::class)
            ->assertSee('Rekomendasi Sistem')
            ->assertSee('Lihat Analisis')
            ->assertSee('Layak');
    }

    public function test_teller_can_pay_selected_installment_bill(): void
    {
        $teller = User::query()->where('email', 'teller@bis.test')->firstOrFail();
        $loan = Loan::query()->where('status', 'Aktif')->firstOrFail();
        $installment = $loan->installments()->where('status', 'Belum Lunas')->orderBy('number')->firstOrFail();

        $this->actingAs($teller);

        Livewire::test(PaymentPage::class)
            ->callTableAction('pay', $loan, [
                'installment_id' => $installment->id,
                'amount' => (float) $installment->amount,
                'reference' => 'PAY-UI-TEST',
            ]);

        $this->assertTrue(Payment::query()->where('reference', 'PAY-UI-TEST')->exists());
        $this->assertSame('Lunas', $installment->refresh()->status);
    }

    public function test_admin_can_create_roles_and_permissions(): void
    {
        $admin = User::query()->where('email', 'admin@bis.test')->firstOrFail();
        $permission = Permission::query()->where('name', 'cis.view')->firstOrFail();

        $this->actingAs($admin);

        Livewire::test(CreateRole::class)
            ->fillForm([
                'name' => 'Auditor',
                'guard_name' => 'web',
                'permissions' => [$permission->id],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $role = Role::findByName('Auditor', 'web');
        $this->assertTrue($role->hasPermissionTo('cis.view'));
        $this->assertTrue(RoleResource::canDelete($role));
        $this->assertFalse(RoleResource::canDelete(Role::findByName('Admin', 'web')));

        Livewire::test(CreatePermission::class)
            ->fillForm([
                'name' => 'audit.export',
                'guard_name' => 'web',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertTrue(Permission::query()->where('name', 'audit.export')->exists());
    }

    public function test_workflow_actions_write_audit_logs(): void
    {
        $officer = User::query()->where('email', 'staf@bis.test')->firstOrFail();
        $lns = app(LnsService::class);

        $loan = $lns->createLoan(1, [
            'product_id' => 1,
            'amount' => 5000000,
            'tenor_months' => 6,
        ]);

        $lns->verify($loan['id'], $officer->id, 'Diteruskan', null);

        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'loan.verified')
                ->where('subject_type', Loan::class)
                ->where('subject_id', $loan['id'])
                ->exists(),
        );
    }
}
