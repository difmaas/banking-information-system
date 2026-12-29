<?php

namespace App\Livewire;

use App\Contracts\CoreGateway;
use App\Exceptions\CoreGatewayException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Client\ConnectionException;
use Livewire\Component;

class LandingSimulator extends Component
{
    /**
     * @var array<int, array<string, mixed>>
     */
    public array $products = [];

    public int $productId = 0;

    public string $amount = '10000000';

    public int $tenorMonths = 12;

    /**
     * @var array<string, mixed>
     */
    public array $simulation = [];

    public string $simulationError = '';

    public function mount(CoreGateway $core): void
    {
        try {
            $this->products = $core->getLoanProducts();
        } catch (CoreGatewayException|ConnectionException) {
            $this->products = [];
            $this->simulationError = 'Simulasi belum dapat dimuat saat ini. Silakan coba lagi nanti.';

            return;
        }

        $this->productId = (int) ($this->products[0]['id'] ?? 0);
        $this->normaliseTenor();
        $this->calculate($core);
    }

    public function updatedProductId(): void
    {
        $this->normaliseTenor();
        $this->calculate();
    }

    public function updatedAmount(): void
    {
        $this->calculate();
    }

    public function updatedTenorMonths(): void
    {
        $this->calculate();
    }

    public function setAmount(int $amount): void
    {
        $this->amount = (string) $amount;
        $this->calculate();
    }

    public function setTenor(int $tenor): void
    {
        $this->tenorMonths = $tenor;
        $this->calculate();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function product(): ?array
    {
        $product = collect($this->products)->firstWhere('id', $this->productId);

        return is_array($product) ? $product : null;
    }

    /**
     * @return array<int, int>
     */
    public function amountPresets(): array
    {
        $product = $this->product();
        $min = (int) ($product['min_amount'] ?? 0);
        $max = (int) ($product['max_amount'] ?? 0);

        return array_values(array_filter(
            [5_000_000, 10_000_000, 25_000_000, 50_000_000],
            fn (int $preset): bool => ($min === 0 || $preset >= $min) && ($max === 0 || $preset <= $max),
        ));
    }

    /**
     * @return array<int, int>
     */
    public function tenorOptions(): array
    {
        $product = $this->product();
        $min = max(1, (int) ($product['min_tenor_months'] ?? 1));
        $max = max($min, (int) ($product['max_tenor_months'] ?? 60));

        $options = array_values(array_filter(
            [6, 12, 18, 24, 36, 48, 60],
            fn (int $tenor): bool => $tenor >= $min && $tenor <= $max,
        ));

        return $options === [] ? [$min] : $options;
    }

    public function render(): View
    {
        return view('livewire.landing-simulator');
    }

    private function normaliseTenor(): void
    {
        if ($this->product() === null) {
            $this->productId = 0;

            return;
        }

        $options = $this->tenorOptions();

        if (! in_array($this->tenorMonths, $options, true)) {
            $this->tenorMonths = $options[0];
        }
    }

    private function calculate(?CoreGateway $core = null): void
    {
        $this->simulationError = '';

        $product = $this->product();

        if ($product === null) {
            $this->simulation = [];
            $this->simulationError = $this->products === []
                ? 'Simulasi belum dapat dimuat saat ini. Silakan coba lagi nanti.'
                : 'Pilih produk kredit terlebih dahulu.';

            return;
        }

        $amount = (int) preg_replace('/\D+/', '', $this->amount);
        $tenor = (int) $this->tenorMonths;
        $minAmount = (int) ($product['min_amount'] ?? 0);
        $maxAmount = (int) ($product['max_amount'] ?? 0);
        $minTenor = max(1, (int) ($product['min_tenor_months'] ?? 1));
        $maxTenor = max($minTenor, (int) ($product['max_tenor_months'] ?? 60));

        if ($amount <= 0) {
            $this->simulation = [];
            $this->simulationError = 'Masukkan nominal pinjaman untuk melihat simulasi.';

            return;
        }

        if (($minAmount > 0 && $amount < $minAmount) || ($maxAmount > 0 && $amount > $maxAmount)) {
            $this->simulation = [];
            $this->simulationError = sprintf(
                'Nominal harus antara Rp %s dan Rp %s.',
                number_format($minAmount, 0, ',', '.'),
                number_format($maxAmount, 0, ',', '.'),
            );

            return;
        }

        if ($tenor < $minTenor || $tenor > $maxTenor) {
            $this->simulation = [];
            $this->simulationError = sprintf(
                'Tenor harus antara %d dan %d bulan.',
                $minTenor,
                $maxTenor,
            );

            return;
        }

        try {
            $this->simulation = ($core ?? app(CoreGateway::class))->simulateInstallment($this->productId, (float) $amount, $tenor);
        } catch (CoreGatewayException|ConnectionException) {
            $this->simulation = [];
            $this->simulationError = 'Simulasi belum dapat dihitung saat ini. Silakan coba lagi nanti.';
        }
    }
}
