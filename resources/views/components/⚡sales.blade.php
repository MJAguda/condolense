<?php

use App\Models\Sale;
use Illuminate\Database\Eloquent\Collection;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public bool $showForm = false;

    public ?int $editingId = null;

    public string $client_name = '';

    public string $project_name = '';

    public string $unit_type = 'studio';

    public int|string $units_sold = 1;

    public int|string $tcp_per_unit = '';

    public int|string $commission_rate = '';

    public int|string $incentive_per_unit = 0;

    public bool $saved = false;

    #[Computed]
    public function sales(): Collection
    {
        return auth()->user()->sales()->latest()->get();
    }

    #[Computed]
    public function stats(): array
    {
        $sales = auth()->user()->sales();

        return [
            'transactions' => $sales->count(),
            'units_sold' => (int) $sales->sum('units_sold'),
            'sales_value' => (float) $sales->selectRaw('SUM(tcp_per_unit * units_sold) as total')->value('total'),
            'earnings' => (float) $sales->sum('grand_total'),
        ];
    }

    public function openAdd(): void
    {
        $this->resetForm();
        $this->editingId = null;
        $this->showForm = true;
    }

    public function openEdit(Sale $sale): void
    {
        abort_if($sale->user_id !== auth()->id(), 403);

        $this->client_name = $sale->client_name;
        $this->project_name = $sale->project_name;
        $this->unit_type = $sale->unit_type;
        $this->units_sold = $sale->units_sold;
        $this->tcp_per_unit = (float) $sale->tcp_per_unit;
        $this->commission_rate = round((float) $sale->commission_rate * 100, 4);
        $this->incentive_per_unit = (float) $sale->incentive_per_unit;
        $this->editingId = $sale->id;
        $this->showForm = true;
        $this->saved = false;
    }

    public function save(): void
    {
        $validated = $this->validate([
            'client_name' => ['required', 'string', 'max:255'],
            'project_name' => ['required', 'string', 'max:255'],
            'unit_type' => ['required', 'in:studio,1br,2br,3br,other'],
            'units_sold' => ['required', 'integer', 'min:1'],
            'tcp_per_unit' => ['required', 'numeric', 'min:0'],
            'commission_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'incentive_per_unit' => ['required', 'numeric', 'min:0'],
        ]);

        $rateDecimal = (float) $validated['commission_rate'] / 100;
        $amounts = Sale::computeAmounts(
            (float) $validated['tcp_per_unit'],
            (int) $validated['units_sold'],
            $rateDecimal,
            (float) $validated['incentive_per_unit'],
        );

        $data = array_merge($validated, [
            'commission_rate' => $rateDecimal,
            'commission_amount' => $amounts['commissionAmount'],
            'grand_total' => $amounts['grandTotal'],
        ]);

        if ($this->editingId) {
            $sale = Sale::findOrFail($this->editingId);
            abort_if($sale->user_id !== auth()->id(), 403);
            $sale->update($data);
        } else {
            auth()->user()->sales()->create($data);
        }

        $this->resetForm();
        $this->showForm = false;
        $this->saved = true;
        unset($this->sales, $this->stats);
    }

    public function delete(Sale $sale): void
    {
        abort_if($sale->user_id !== auth()->id(), 403);
        $sale->delete();
        unset($this->sales, $this->stats);
    }

    public function cancel(): void
    {
        $this->resetForm();
        $this->showForm = false;
    }

    private function resetForm(): void
    {
        $this->client_name = '';
        $this->project_name = '';
        $this->unit_type = 'studio';
        $this->units_sold = 1;
        $this->tcp_per_unit = '';
        $this->commission_rate = '';
        $this->incentive_per_unit = 0;
        $this->editingId = null;
        $this->saved = false;
    }
};
?>

<div>
    {{-- Stat Bar --}}
    @php $stats = $this->stats; @endphp
    <div class="grid grid-cols-2 gap-4 mb-6">
        <div class="bg-white rounded-xl border border-gray-200 p-4">
            <p class="text-xs text-gray-400 mb-1">Transactions</p>
            <p class="text-2xl font-bold text-gray-900">{{ number_format($stats['transactions']) }}</p>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-4">
            <p class="text-xs text-gray-400 mb-1">Units Sold</p>
            <p class="text-2xl font-bold text-gray-900">{{ number_format($stats['units_sold']) }}</p>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-4">
            <p class="text-xs text-gray-400 mb-1">Sales Value</p>
            <p class="text-2xl font-bold text-gray-900">₱{{ number_format($stats['sales_value'], 0) }}</p>
        </div>
        <div class="bg-white rounded-xl border border-gray-200 p-4">
            <p class="text-xs text-gray-400 mb-1">Earnings</p>
            <p class="text-2xl font-bold text-teal-700">₱{{ number_format($stats['earnings'], 0) }}</p>
        </div>
    </div>

    {{-- Header --}}
    <div class="flex items-center justify-between mb-4">
        <div>
            @if($saved)
                <span class="text-green-600 text-sm">Sale saved.</span>
            @endif
        </div>
        <button wire:click="openAdd"
                class="bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
            + Add Sale
        </button>
    </div>

    {{-- Form --}}
    @if($showForm)
        <div class="bg-white rounded-xl border border-indigo-200 p-6 mb-6 shadow-sm"
             x-data="{
                 tcp: {{ (float) $tcp_per_unit ?: 0 }},
                 units: {{ (int) $units_sold ?: 1 }},
                 rate: {{ (float) $commission_rate ?: 0 }},
                 incentive: {{ (float) $incentive_per_unit ?: 0 }},
                 get commission() { return this.tcp * this.units * (this.rate / 100); },
                 get total() { return this.commission + (this.incentive * this.units); }
             }">
            <h2 class="text-base font-semibold text-gray-900 mb-4">
                {{ $editingId ? 'Edit Sale' : 'Record New Sale' }}
            </h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Client Name <span class="text-red-500">*</span></label>
                    <input type="text" wire:model="client_name" placeholder="e.g. Juan dela Cruz"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('client_name') border-red-400 @enderror">
                    @error('client_name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Project <span class="text-red-500">*</span></label>
                    <input type="text" wire:model="project_name" placeholder="e.g. Smdc Light Residences"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('project_name') border-red-400 @enderror">
                    @error('project_name') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Unit Type <span class="text-red-500">*</span></label>
                    <select wire:model="unit_type"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="studio">Studio</option>
                        <option value="1br">1BR</option>
                        <option value="2br">2BR</option>
                        <option value="3br">3BR</option>
                        <option value="other">Other</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Units Sold <span class="text-red-500">*</span></label>
                    <input type="number" wire:model="units_sold" x-model.number="units" min="1" step="1"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('units_sold') border-red-400 @enderror">
                    @error('units_sold') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">TCP per Unit (₱) <span class="text-red-500">*</span></label>
                    <input type="number" wire:model="tcp_per_unit" x-model.number="tcp" min="0" step="1000"
                           placeholder="e.g. 5000000"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('tcp_per_unit') border-red-400 @enderror">
                    @error('tcp_per_unit') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Commission Rate (%) <span class="text-red-500">*</span></label>
                    <input type="number" wire:model="commission_rate" x-model.number="rate" min="0" max="100" step="0.01"
                           placeholder="e.g. 5"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('commission_rate') border-red-400 @enderror">
                    @error('commission_rate') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Incentive per Unit (₱) <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input type="number" wire:model="incentive_per_unit" x-model.number="incentive" min="0" step="1000"
                           placeholder="0"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('incentive_per_unit') border-red-400 @enderror">
                    @error('incentive_per_unit') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="bg-gray-50 rounded-lg p-3 flex flex-col gap-1">
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-500">Commission:</span>
                        <span class="font-medium text-gray-800" x-text="'₱' + commission.toLocaleString('en-PH', {minimumFractionDigits: 0, maximumFractionDigits: 0})">₱0</span>
                    </div>
                    <div class="flex items-center justify-between text-sm border-t border-gray-200 pt-1 mt-1">
                        <span class="text-gray-700 font-medium">Total Earnings:</span>
                        <span class="font-bold text-teal-700" x-text="'₱' + total.toLocaleString('en-PH', {minimumFractionDigits: 0, maximumFractionDigits: 0})">₱0</span>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-3 mt-4">
                <button wire:click="save" wire:loading.attr="disabled"
                        class="bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
                    <span wire:loading.remove wire:target="save">{{ $editingId ? 'Save Changes' : 'Record Sale' }}</span>
                    <span wire:loading wire:target="save">Saving...</span>
                </button>
                <button wire:click="cancel" class="text-sm text-gray-500 hover:text-gray-700">Cancel</button>
            </div>
        </div>
    @endif

    {{-- Table --}}
    @php $sales = $this->sales; @endphp

    @if($sales->isEmpty())
        <div class="text-center py-16 bg-white rounded-xl border border-gray-200">
            <p class="text-gray-400 text-sm">No sales recorded yet. Add your first closed deal.</p>
        </div>
    @else
        <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-gray-100">
                            <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Client</th>
                            <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Project</th>
                            <th class="text-left px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Type</th>
                            <th class="text-right px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Units</th>
                            <th class="text-right px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">TCP/unit</th>
                            <th class="text-right px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Commission</th>
                            <th class="text-right px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Incentive/unit</th>
                            <th class="text-right px-4 py-3 text-xs font-semibold text-gray-500 uppercase tracking-wide">Earnings</th>
                            <th class="px-4 py-3"></th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-50">
                        @foreach($sales as $sale)
                            <tr class="hover:bg-gray-50 transition">
                                <td class="px-4 py-3 font-medium text-gray-900">{{ $sale->client_name }}</td>
                                <td class="px-4 py-3 text-gray-600">{{ $sale->project_name }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-indigo-50 text-indigo-700">
                                        {{ $sale->unitTypeLabel() }}
                                    </span>
                                </td>
                                <td class="px-4 py-3 text-right text-gray-700">{{ $sale->units_sold }}</td>
                                <td class="px-4 py-3 text-right text-gray-700">₱{{ number_format((float) $sale->tcp_per_unit, 0) }}</td>
                                <td class="px-4 py-3 text-right text-gray-700">{{ round((float) $sale->commission_rate * 100, 2) }}%</td>
                                <td class="px-4 py-3 text-right text-gray-700">₱{{ number_format((float) $sale->incentive_per_unit, 0) }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-teal-700">₱{{ number_format((float) $sale->grand_total, 0) }}</td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-1 justify-end">
                                        <button wire:click="openEdit({{ $sale->id }})"
                                                class="text-gray-300 hover:text-indigo-500 p-1 transition" title="Edit">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z" />
                                            </svg>
                                        </button>
                                        <button wire:click="delete({{ $sale->id }})"
                                                wire:confirm="Delete this sale record?"
                                                class="text-gray-300 hover:text-red-500 p-1 transition" title="Delete">
                                            <svg xmlns="http://www.w3.org/2000/svg" width="15" height="15" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
                                            </svg>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</div>
