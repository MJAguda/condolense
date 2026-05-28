<?php

use App\Actions\ExtractUnitDetailsAction;
use App\Exceptions\GroqRateLimitException;
use App\Models\Project;
use App\Models\Unit;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Smalot\PdfParser\Parser;

new class extends Component
{
    use WithFileUploads;

    #[Locked]
    public Project $project;

    // Unit form state
    public bool $showUnitForm = false;

    public ?int $editingUnitId = null;

    public bool $aiExtracted = false;  // current form was filled by AI

    public bool $extracting = false;

    public bool $extractingFromPdf = false;

    public string $extractError = '';

    // Paste-and-extract
    public string $rawText = '';

    // Unit form fields
    public string $unitType = '';

    public string $floorArea = '';

    public string $floorNumber = '';

    public string $building = '';

    public string $unitNumber = '';

    public string $totalContractPrice = '';

    public string $paymentScheme = '';

    public string $monthlyAmortization = '';

    public string $downpayment = '';

    public string $downpaymentTerms = '';

    public string $status = 'available';

    // Owner & contract fields
    public string $ownerName = '';

    public string $ownerEmail = '';

    public string $ownerPhone = '';

    public string $ownerAddress = '';

    public string $coOwnerName = '';

    public string $contractNumber = '';

    public string $contractDate = '';

    public string $turnoverDate = '';

    public string $contractNotes = '';

    // Contract PDF
    public $contractPdf = null;  // temporary Livewire upload

    public ?string $existingPdfPath = null;  // stored path of current PDF

    public function mount(Project $project): void
    {
        abort_if($project->user_id !== auth()->id(), 403);
        $this->project = $project;
    }

    #[Computed]
    public function units(): Collection
    {
        return $this->project->units()->latest()->get();
    }

    public function openAdd(): void
    {
        $this->resetUnitForm();
        $this->editingUnitId = null;
        $this->showUnitForm = true;
    }

    public function openEdit(Unit $unit): void
    {
        $this->unitType = $unit->unit_type;
        $this->floorArea = (string) $unit->floor_area;
        $this->floorNumber = $unit->floor_number ? (string) $unit->floor_number : '';
        $this->building = $unit->building ?? '';
        $this->unitNumber = $unit->unit_number ?? '';
        $this->totalContractPrice = (string) $unit->total_contract_price;
        $this->paymentScheme = $unit->payment_scheme ?? '';
        $this->monthlyAmortization = $unit->monthly_amortization ? (string) $unit->monthly_amortization : '';
        $this->downpayment = $unit->downpayment ? (string) $unit->downpayment : '';
        $this->downpaymentTerms = $unit->downpayment_terms ?? '';
        $this->status = $unit->status;
        $this->ownerName = $unit->owner_name ?? '';
        $this->ownerEmail = $unit->owner_email ?? '';
        $this->ownerPhone = $unit->owner_phone ?? '';
        $this->ownerAddress = $unit->owner_address ?? '';
        $this->coOwnerName = $unit->co_owner_name ?? '';
        $this->contractNumber = $unit->contract_number ?? '';
        $this->contractDate = $unit->contract_date?->format('Y-m-d') ?? '';
        $this->turnoverDate = $unit->turnover_date?->format('Y-m-d') ?? '';
        $this->contractNotes = $unit->contract_notes ?? '';
        $this->existingPdfPath = $unit->contract_pdf_path;
        $this->contractPdf = null;
        $this->rawText = '';
        $this->aiExtracted = false;
        $this->editingUnitId = $unit->id;
        $this->showUnitForm = true;
    }

    public function extract(ExtractUnitDetailsAction $action): void
    {
        $this->validate(['rawText' => ['required', 'string', 'max:5000']]);

        $this->extractError = '';
        $this->extracting = true;

        try {
            $data = $action->execute($this->rawText);

            $this->unitType = $data['unit_type'] ?? '';
            $this->floorArea = isset($data['floor_area']) ? (string) $data['floor_area'] : '';
            $this->floorNumber = isset($data['floor_number']) ? (string) $data['floor_number'] : '';
            $this->building = $data['building'] ?? '';
            $this->unitNumber = $data['unit_number'] ?? '';
            $this->totalContractPrice = isset($data['total_contract_price']) ? (string) $data['total_contract_price'] : '';
            $this->paymentScheme = $data['payment_scheme'] ?? '';
            $this->monthlyAmortization = isset($data['monthly_amortization']) ? (string) $data['monthly_amortization'] : '';
            $this->downpayment = isset($data['downpayment']) ? (string) $data['downpayment'] : '';
            $this->downpaymentTerms = $data['downpayment_terms'] ?? '';
            $this->aiExtracted = true;
        } catch (GroqRateLimitException $e) {
            $this->extractError = $e->getMessage();
        } finally {
            $this->extracting = false;
        }
    }

    public function updatedContractPdf(ExtractUnitDetailsAction $action): void
    {
        if (! $this->contractPdf) {
            return;
        }

        $path = $this->contractPdf->getRealPath();

        try {
            $text = (new Parser)->parseFile($path)->getText();
        } catch (Throwable) {
            return;
        }

        if (strlen(trim($text)) < 50) {
            return;
        }

        $this->extractError = '';
        $this->extractingFromPdf = true;

        try {
            $data = $action->execute($text);

            if (! empty($data['unit_type'])) {
                $this->unitType = $data['unit_type'];
            }
            if (isset($data['floor_area'])) {
                $this->floorArea = (string) $data['floor_area'];
            }
            if (isset($data['floor_number'])) {
                $this->floorNumber = (string) $data['floor_number'];
            }
            if (! empty($data['building'])) {
                $this->building = $data['building'];
            }
            if (! empty($data['unit_number'])) {
                $this->unitNumber = $data['unit_number'];
            }
            if (isset($data['total_contract_price'])) {
                $this->totalContractPrice = (string) $data['total_contract_price'];
            }
            if (! empty($data['payment_scheme'])) {
                $this->paymentScheme = $data['payment_scheme'];
            }
            if (isset($data['monthly_amortization'])) {
                $this->monthlyAmortization = (string) $data['monthly_amortization'];
            }
            if (isset($data['downpayment'])) {
                $this->downpayment = (string) $data['downpayment'];
            }
            if (! empty($data['downpayment_terms'])) {
                $this->downpaymentTerms = $data['downpayment_terms'];
            }

            $this->aiExtracted = true;
        } catch (GroqRateLimitException $e) {
            $this->extractError = $e->getMessage();
        } finally {
            $this->extractingFromPdf = false;
        }
    }

    public function saveUnit(): void
    {
        $data = $this->validate([
            'unitType' => ['required', 'in:studio,1br,2br,3br,other'],
            'floorArea' => ['required', 'numeric', 'min:1', 'max:9999'],
            'floorNumber' => ['nullable', 'integer', 'min:1', 'max:200'],
            'building' => ['nullable', 'string', 'max:100'],
            'unitNumber' => ['nullable', 'string', 'max:50'],
            'totalContractPrice' => ['required', 'numeric', 'min:1'],
            'paymentScheme' => ['nullable', 'string', 'max:500'],
            'monthlyAmortization' => ['nullable', 'numeric', 'min:0'],
            'downpayment' => ['nullable', 'numeric', 'min:0'],
            'downpaymentTerms' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:available,reserved,sold'],
            'ownerName' => ['nullable', 'string', 'max:150'],
            'ownerEmail' => ['nullable', 'email', 'max:150'],
            'ownerPhone' => ['nullable', 'string', 'max:30'],
            'ownerAddress' => ['nullable', 'string', 'max:500'],
            'coOwnerName' => ['nullable', 'string', 'max:150'],
            'contractNumber' => ['nullable', 'string', 'max:100'],
            'contractDate' => ['nullable', 'date'],
            'turnoverDate' => ['nullable', 'date'],
            'contractNotes' => ['nullable', 'string', 'max:5000'],
            'contractPdf' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ]);

        $pdfPath = $this->existingPdfPath;
        if ($this->contractPdf) {
            if ($pdfPath) {
                Storage::disk('public')->delete($pdfPath);
            }
            $pdfPath = $this->contractPdf->store('contracts', 'public');
        }

        $payload = [
            'unit_type' => $data['unitType'],
            'floor_area' => $data['floorArea'],
            'floor_number' => $data['floorNumber'] ?: null,
            'building' => $data['building'] ?: null,
            'unit_number' => $data['unitNumber'] ?: null,
            'total_contract_price' => $data['totalContractPrice'],
            'payment_scheme' => $data['paymentScheme'] ?: null,
            'monthly_amortization' => $data['monthlyAmortization'] ?: null,
            'downpayment' => $data['downpayment'] ?: null,
            'downpayment_terms' => $data['downpaymentTerms'] ?: null,
            'status' => $data['status'],
            'raw_text' => $this->rawText ?: null,
            'ai_extracted' => $this->aiExtracted,
            'ai_approved' => true,
            'owner_name' => $data['ownerName'] ?: null,
            'owner_email' => $data['ownerEmail'] ?: null,
            'owner_phone' => $data['ownerPhone'] ?: null,
            'owner_address' => $data['ownerAddress'] ?: null,
            'co_owner_name' => $data['coOwnerName'] ?: null,
            'contract_number' => $data['contractNumber'] ?: null,
            'contract_date' => $data['contractDate'] ?: null,
            'turnover_date' => $data['turnoverDate'] ?: null,
            'contract_notes' => $data['contractNotes'] ?: null,
            'contract_pdf_path' => $pdfPath,
        ];

        if ($this->editingUnitId) {
            $unit = Unit::findOrFail($this->editingUnitId);
            abort_if($unit->project_id !== $this->project->id, 403);
            $unit->update($payload);
        } else {
            $this->project->units()->create($payload);
        }

        $this->resetUnitForm();
        $this->showUnitForm = false;
    }

    public function updateUnitStatus(Unit $unit, string $status): void
    {
        abort_if($unit->project_id !== $this->project->id, 403);
        $unit->update(['status' => $status]);
    }

    public function deleteUnit(Unit $unit): void
    {
        abort_if($unit->project_id !== $this->project->id, 403);
        $unit->delete();
    }

    public function cancel(): void
    {
        $this->resetUnitForm();
        $this->showUnitForm = false;
    }

    private function resetUnitForm(): void
    {
        $this->unitType = '';
        $this->floorArea = '';
        $this->floorNumber = '';
        $this->building = '';
        $this->unitNumber = '';
        $this->totalContractPrice = '';
        $this->paymentScheme = '';
        $this->monthlyAmortization = '';
        $this->downpayment = '';
        $this->downpaymentTerms = '';
        $this->status = 'available';
        $this->ownerName = '';
        $this->ownerEmail = '';
        $this->ownerPhone = '';
        $this->ownerAddress = '';
        $this->coOwnerName = '';
        $this->contractNumber = '';
        $this->contractDate = '';
        $this->turnoverDate = '';
        $this->contractNotes = '';
        $this->contractPdf = null;
        $this->existingPdfPath = null;
        $this->rawText = '';
        $this->aiExtracted = false;
        $this->editingUnitId = null;
        $this->extracting = false;
    }
};
?>

<div>
    {{-- Project header --}}
    <div class="bg-white rounded-xl border border-gray-200 p-6 mb-6">
        <div class="flex items-start justify-between gap-4">
            <div>
                <h2 class="text-lg font-bold text-gray-900">{{ $project->name }}</h2>
                <p class="text-sm text-gray-500">{{ $project->developer }} · {{ $project->location }}</p>
                @if($project->address)
                    <p class="text-xs text-gray-400 mt-0.5">{{ $project->address }}</p>
                @endif
                @if($project->description)
                    <p class="text-sm text-gray-600 mt-2">{{ $project->description }}</p>
                @endif
            </div>
            <button wire:click="openAdd"
                    class="flex-shrink-0 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
                + Add Unit
            </button>
        </div>
    </div>

    {{-- Unit form --}}
    @if($showUnitForm)
        <div class="bg-white rounded-xl border border-indigo-200 shadow-sm p-6 mb-6"
             x-init="$el.scrollIntoView({behavior: 'smooth', block: 'start'})">
            <h3 class="text-base font-semibold text-gray-900 mb-4">
                {{ $editingUnitId ? 'Edit Unit' : 'Add Unit' }}
            </h3>

            {{-- AI extraction paste area --}}
            @if(!$editingUnitId)
                <div class="mb-6 bg-gray-50 border border-gray-200 rounded-lg p-4">
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Paste unit details for AI extraction
                        <span class="text-gray-400 font-normal">(optional — or fill the form manually below)</span>
                    </label>
                    <textarea wire:model="rawText" rows="4"
                              placeholder="Paste any text about this unit — brochure copy, pricing sheet, email, etc. The AI will extract the details for you."
                              class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-none @error('rawText') border-red-400 @enderror"></textarea>
                    @error('rawText') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    <div class="mt-2 flex items-center gap-3">
                        <button wire:click="extract" wire:loading.attr="disabled"
                                style="background:#7c3aed;color:#fff;font-size:.875rem;font-weight:600;padding:.375rem 1rem;border-radius:.5rem;border:none;cursor:pointer;opacity:1"
                                class="disabled:opacity-60 transition">
                            <span wire:loading.remove wire:target="extract">Extract with AI</span>
                            <span wire:loading wire:target="extract">Extracting...</span>
                        </button>
                        <span class="text-xs text-gray-400">AI will populate the fields below — review before saving.</span>
                    </div>
                    @if($extractError)
                        <p class="mt-2 text-sm text-amber-700 bg-amber-50 border border-amber-200 rounded-lg px-3 py-2">{{ $extractError }}</p>
                    @endif
                </div>
            @endif

            {{-- AI-extracted notice --}}
            @if($aiExtracted)
                <div class="mb-4 bg-amber-50 border border-amber-200 rounded-lg px-4 py-3 flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" style="flex-shrink:0;color:#f59e0b" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9.813 15.904 9 18.75l-.813-2.846a4.5 4.5 0 0 0-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 0 0 3.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 0 0 3.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 0 0-3.09 3.09Z" />
                    </svg>
                    <p class="text-sm text-amber-800">
                        <span class="font-semibold">AI-extracted details below.</span>
                        Review each field carefully, edit anything incorrect, then click <strong>Approve & Save</strong>.
                    </p>
                </div>
            @endif

            {{-- Unit fields --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                {{-- Unit type --}}
                <div class="{{ $aiExtracted && $unitType ? 'ring-2 ring-amber-300 rounded-lg p-1 -m-1' : '' }}">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Unit Type <span class="text-red-500">*</span></label>
                    <select wire:model="unitType"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('unitType') border-red-400 @enderror">
                        <option value="">Select type</option>
                        <option value="studio">Studio</option>
                        <option value="1br">1BR</option>
                        <option value="2br">2BR</option>
                        <option value="3br">3BR</option>
                        <option value="other">Other</option>
                    </select>
                    @error('unitType') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Floor area --}}
                <div class="{{ $aiExtracted && $floorArea ? 'ring-2 ring-amber-300 rounded-lg p-1 -m-1' : '' }}">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Floor Area (sqm) <span class="text-red-500">*</span></label>
                    <input type="number" step="0.01" wire:model="floorArea" placeholder="e.g. 32.5"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('floorArea') border-red-400 @enderror">
                    @error('floorArea') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Total contract price --}}
                <div class="{{ $aiExtracted && $totalContractPrice ? 'ring-2 ring-amber-300 rounded-lg p-1 -m-1' : '' }}">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Total Contract Price (₱) <span class="text-red-500">*</span></label>
                    <input type="number" step="0.01" wire:model="totalContractPrice" placeholder="e.g. 5800000"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('totalContractPrice') border-red-400 @enderror">
                    @error('totalContractPrice') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Floor number --}}
                <div class="{{ $aiExtracted && $floorNumber ? 'ring-2 ring-amber-300 rounded-lg p-1 -m-1' : '' }}">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Floor <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input type="number" wire:model="floorNumber" placeholder="e.g. 15"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                {{-- Building --}}
                <div class="{{ $aiExtracted && $building ? 'ring-2 ring-amber-300 rounded-lg p-1 -m-1' : '' }}">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Building / Tower <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input type="text" wire:model="building" placeholder="e.g. Tower A"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                {{-- Unit number --}}
                <div class="{{ $aiExtracted && $unitNumber ? 'ring-2 ring-amber-300 rounded-lg p-1 -m-1' : '' }}">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Unit Number <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input type="text" wire:model="unitNumber" placeholder="e.g. 1502"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                {{-- Monthly amortization --}}
                <div class="{{ $aiExtracted && $monthlyAmortization ? 'ring-2 ring-amber-300 rounded-lg p-1 -m-1' : '' }}">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Monthly Amortization (₱) <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input type="number" step="0.01" wire:model="monthlyAmortization" placeholder="e.g. 28500"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                {{-- Downpayment --}}
                <div class="{{ $aiExtracted && $downpayment ? 'ring-2 ring-amber-300 rounded-lg p-1 -m-1' : '' }}">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Downpayment (₱) <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input type="number" step="0.01" wire:model="downpayment" placeholder="e.g. 580000"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                {{-- Status --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                    <select wire:model.live="status"
                            class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        <option value="available">Available</option>
                        <option value="reserved">Reserved</option>
                        <option value="sold">Sold</option>
                    </select>
                </div>

                {{-- Payment scheme --}}
                <div class="sm:col-span-2 lg:col-span-2 {{ $aiExtracted && $paymentScheme ? 'ring-2 ring-amber-300 rounded-lg p-1 -m-1' : '' }}">
                    <label class="block text-sm font-medium text-gray-700 mb-1">Payment Scheme <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input type="text" wire:model="paymentScheme" placeholder="e.g. Bank financing, 10% DP spread over 24 months"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('paymentScheme') border-red-400 @enderror">
                    @error('paymentScheme') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                </div>

                {{-- Downpayment terms --}}
                <div class="{{ $aiExtracted && $downpaymentTerms ? 'ring-2 ring-amber-300 rounded-lg p-1 -m-1' : '' }}">
                    <label class="block text-sm font-medium text-gray-700 mb-1">DP Terms <span class="text-gray-400 font-normal">(optional)</span></label>
                    <input type="text" wire:model="downpaymentTerms" placeholder="e.g. 10% over 24 months"
                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                </div>

                {{-- Contract PDF — always visible --}}
                <div class="sm:col-span-2 lg:col-span-3">
                    <label class="block text-sm font-medium text-gray-700 mb-1">
                        Contract PDF
                        <span class="text-gray-400 font-normal">(optional, max 10 MB)</span>
                    </label>
                    @if($existingPdfPath)
                        <div class="flex items-center gap-3 mb-2 text-sm">
                            <a href="{{ Storage::disk('public')->url($existingPdfPath) }}"
                               target="_blank"
                               class="text-indigo-600 hover:text-indigo-800 font-medium underline">
                                View current contract PDF
                            </a>
                            <span class="text-gray-400">— upload a new file below to replace it</span>
                        </div>
                    @else
                        <p class="text-xs text-amber-600 mb-2">No contract uploaded yet — attach a PDF below.</p>
                    @endif
                    <input type="file" wire:model="contractPdf" accept=".pdf"
                           class="w-full text-sm text-gray-600 file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                    @error('contractPdf') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                    @if($extractingFromPdf)
                        <p class="text-xs text-indigo-600 mt-1">Extracting details from PDF...</p>
                    @elseif($contractPdf)
                        <p class="text-xs text-green-600 mt-1">Ready to upload: {{ $contractPdf->getClientOriginalName() }}</p>
                    @endif
                </div>
            </div>

            {{-- Owner & Contract section — shown when status is reserved or sold --}}
            @if(in_array($status, ['reserved', 'sold']))
                <div class="mt-6 border-t border-gray-200 pt-6">
                    <h4 class="text-sm font-semibold text-gray-700 mb-4">Owner & Contract Details</h4>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                        {{-- Owner Name --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Owner Name</label>
                            <input type="text" wire:model="ownerName" placeholder="e.g. Juan dela Cruz"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('ownerName') border-red-400 @enderror">
                            @error('ownerName') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        {{-- Co-owner --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Co-owner / Spouse <span class="text-gray-400 font-normal">(optional)</span></label>
                            <input type="text" wire:model="coOwnerName" placeholder="e.g. Maria dela Cruz"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>

                        {{-- Owner Phone --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Phone <span class="text-gray-400 font-normal">(optional)</span></label>
                            <input type="text" wire:model="ownerPhone" placeholder="e.g. 09171234567"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>

                        {{-- Owner Email --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Email <span class="text-gray-400 font-normal">(optional)</span></label>
                            <input type="email" wire:model="ownerEmail" placeholder="e.g. juan@email.com"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('ownerEmail') border-red-400 @enderror">
                            @error('ownerEmail') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        {{-- Contract Number --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Contract No. <span class="text-gray-400 font-normal">(optional)</span></label>
                            <input type="text" wire:model="contractNumber" placeholder="e.g. CTS-2024-001"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>

                        {{-- Contract Date --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Contract Date <span class="text-gray-400 font-normal">(optional)</span></label>
                            <input type="date" wire:model="contractDate"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('contractDate') border-red-400 @enderror">
                            @error('contractDate') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        {{-- Turnover Date --}}
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Turnover Date <span class="text-gray-400 font-normal">(optional)</span></label>
                            <input type="date" wire:model="turnoverDate"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 @error('turnoverDate') border-red-400 @enderror">
                            @error('turnoverDate') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        {{-- Owner Address --}}
                        <div class="sm:col-span-2">
                            <label class="block text-sm font-medium text-gray-700 mb-1">Owner Address <span class="text-gray-400 font-normal">(optional)</span></label>
                            <input type="text" wire:model="ownerAddress" placeholder="Permanent address"
                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500">
                        </div>

                        {{-- Contract Notes --}}
                        <div class="sm:col-span-2 lg:col-span-3">
                            <label class="block text-sm font-medium text-gray-700 mb-1">
                                Special Clauses or Amendments
                                <span class="text-gray-400 font-normal">(optional)</span>
                            </label>
                            <textarea wire:model="contractNotes" rows="3"
                                      placeholder="e.g. Agent agreed to paint walls prior to turnover. Warranty on HVAC extended to 2 years per verbal agreement on 2024-03-15."
                                      class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500 resize-y @error('contractNotes') border-red-400 @enderror"></textarea>
                            @error('contractNotes') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                    </div>
                </div>
            @endif

            <div class="flex items-center gap-3 mt-5">
                <button wire:click="saveUnit" wire:loading.attr="disabled"
                        class="bg-indigo-600 hover:bg-indigo-700 disabled:opacity-60 text-white text-sm font-semibold px-4 py-2 rounded-lg transition">
                    <span wire:loading.remove wire:target="saveUnit">{{ $aiExtracted ? 'Approve & Save' : ($editingUnitId ? 'Save Changes' : 'Save Unit') }}</span>
                    <span wire:loading wire:target="saveUnit">Saving...</span>
                </button>
                <button wire:click="cancel" class="text-sm text-gray-500 hover:text-gray-700">Cancel</button>
            </div>
        </div>
    @endif

    {{-- Units list --}}
    @php $units = $this->units; @endphp

    @if($units->isEmpty())
        <div class="text-center py-12 bg-white rounded-xl border border-gray-200">
            <p class="text-gray-400 text-sm">No units added yet. Click <strong>+ Add Unit</strong> to get started.</p>
        </div>
    @else
        {{-- Summary chips --}}
        @php
            $available = $units->where('status', 'available')->count();
            $reserved  = $units->where('status', 'reserved')->count();
            $sold      = $units->where('status', 'sold')->count();
        @endphp
        <div class="flex gap-3 mb-4 flex-wrap">
            <span class="text-xs bg-green-50 text-green-700 px-3 py-1 rounded-full font-medium">{{ $available }} Available</span>
            <span class="text-xs bg-yellow-50 text-yellow-700 px-3 py-1 rounded-full font-medium">{{ $reserved }} Reserved</span>
            <span class="text-xs bg-gray-100 text-gray-500 px-3 py-1 rounded-full font-medium">{{ $sold }} Sold</span>
        </div>

        <div class="bg-white rounded-xl border border-gray-200 overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th class="text-left text-xs font-semibold text-gray-500 px-4 py-3">Unit</th>
                        <th class="text-left text-xs font-semibold text-gray-500 px-4 py-3">Details</th>
                        <th class="text-right text-xs font-semibold text-gray-500 px-4 py-3">TCP</th>
                        <th class="text-right text-xs font-semibold text-gray-500 px-4 py-3">Monthly</th>
                        <th class="text-left text-xs font-semibold text-gray-500 px-4 py-3">Status</th>
                        <th class="px-4 py-3"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @foreach($units as $unit)
                        <tr class="hover:bg-gray-50 transition">
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-2">
                                    <span class="font-semibold text-gray-900">{{ $unit->unitTypeLabel() }}</span>
                                    @if($unit->ai_extracted)
                                        <span class="text-xs bg-violet-50 text-violet-600 px-1.5 py-0.5 rounded font-medium" title="AI-extracted">AI</span>
                                    @endif
                                </div>
                                @if($unit->unit_number || $unit->building)
                                    <p class="text-xs text-gray-400 mt-0.5">
                                        {{ collect([$unit->building, $unit->unit_number ? '#'.$unit->unit_number : null])->filter()->join(' · ') }}
                                    </p>
                                @endif
                                @if($unit->owner_name)
                                    <p class="text-xs text-indigo-500 mt-0.5">{{ $unit->owner_name }}</p>
                                @endif
                                @if($unit->contract_pdf_path)
                                    <a href="{{ Storage::disk('public')->url($unit->contract_pdf_path) }}"
                                       target="_blank"
                                       class="text-xs text-gray-400 hover:text-indigo-600 mt-0.5 inline-flex items-center gap-0.5">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m.75 12 3 3m0 0 3-3m-3 3v-6m-1.5-9H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                        </svg>
                                        Contract PDF
                                    </a>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-gray-600">
                                <p>{{ number_format($unit->floor_area, 0) }} sqm
                                    @if($unit->floor_number) · Floor {{ $unit->floor_number }}@endif
                                </p>
                                @if($unit->payment_scheme)
                                    <p class="text-xs text-gray-400 mt-0.5 max-w-xs truncate">{{ $unit->payment_scheme }}</p>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right text-gray-900 font-medium whitespace-nowrap">
                                ₱{{ number_format($unit->total_contract_price / 1_000_000, 2) }}M
                            </td>
                            <td class="px-4 py-3 text-right text-gray-600 whitespace-nowrap">
                                @if($unit->monthly_amortization)
                                    ₱{{ number_format($unit->monthly_amortization) }}
                                @else
                                    <span class="text-gray-300">—</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex gap-1">
                                    <button wire:click="updateUnitStatus({{ $unit->id }}, 'available')"
                                            style="{{ $unit->status === 'available' ? 'background:#f0fdf4;color:#15803d;font-weight:600' : 'background:#f9fafb;color:#9ca3af' }};font-size:.7rem;padding:.2rem .55rem;border-radius:9999px;border:none;cursor:pointer">
                                        Available
                                    </button>
                                    <button wire:click="updateUnitStatus({{ $unit->id }}, 'reserved')"
                                            style="{{ $unit->status === 'reserved' ? 'background:#fefce8;color:#a16207;font-weight:600' : 'background:#f9fafb;color:#9ca3af' }};font-size:.7rem;padding:.2rem .55rem;border-radius:9999px;border:none;cursor:pointer">
                                        Reserved
                                    </button>
                                    <button wire:click="updateUnitStatus({{ $unit->id }}, 'sold')"
                                            style="{{ $unit->status === 'sold' ? 'background:#f3f4f6;color:#374151;font-weight:600' : 'background:#f9fafb;color:#9ca3af' }};font-size:.7rem;padding:.2rem .55rem;border-radius:9999px;border:none;cursor:pointer">
                                        Sold
                                    </button>
                                </div>
                            </td>
                            <td class="px-4 py-3">
                                <div class="flex items-center gap-1 justify-end">
                                    <button wire:click="openEdit({{ $unit->id }})"
                                            style="background:#eef2ff;color:#4f46e5;font-size:.7rem;font-weight:600;padding:.25rem .65rem;border-radius:.5rem;border:none;cursor:pointer;display:inline-flex;align-items:center;gap:.25rem"
                                            title="Edit unit">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Z" />
                                        </svg>
                                        Edit
                                    </button>
                                    <button wire:click="deleteUnit({{ $unit->id }})"
                                            wire:confirm="Delete this unit?"
                                            class="text-gray-300 hover:text-red-500 p-1 transition" title="Delete">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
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
    @endif
</div>
