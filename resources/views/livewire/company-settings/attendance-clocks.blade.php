<?php

use App\Domains\Tenancy\Support\CurrentCompany;
use App\Domains\TimeRecords\Actions\ConfigureAttendanceClockAction;
use App\Models\AttendanceClock;
use App\Models\Company;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Component;

new class extends Component {
    public string $clockName = '';
    public string $serial = '';
    public string $centerId = '';
    public string $clockId = '';
    public string $clockUserId = '';
    public string $employeeCode = '';
    public bool $showRegisterPanel = false;
    public bool $showLinkPanel = false;

    public function openRegisterPanel(): void
    {
        $this->company();
        $this->resetValidation();
        $this->reset('clockName', 'serial', 'centerId', 'showLinkPanel');
        $this->showRegisterPanel = true;
    }

    public function openLinkPanel(?int $clockId = null): void
    {
        $company = $this->company();
        if ($clockId !== null) {
            AttendanceClock::query()->where('company_id', $company->id)->findOrFail($clockId);
        }
        $this->resetValidation();
        $this->reset('clockUserId', 'employeeCode', 'showRegisterPanel');
        $this->clockId = $clockId === null ? '' : (string) $clockId;
        $this->showLinkPanel = true;
    }

    public function register(ConfigureAttendanceClockAction $action): void
    {
        $company = $this->company();
        $clock = $action->register($company, $this->validate([
            'clockName' => 'required|string|max:100',
            'serial' => ['required', 'regex:/\A[A-Za-z0-9_-]{1,64}\z/'],
            'centerId' => 'required|integer',
        ]));
        $this->reset('clockName', 'serial', 'centerId');
        $this->clockId = (string) $clock->id;
        $this->showRegisterPanel = false;
        session()->flash('status', 'Reloj registrado.');
    }

    public function linkWorker(ConfigureAttendanceClockAction $action): void
    {
        $company = $this->company();
        $action->link($company, $this->validate([
            'clockId' => 'required|integer',
            'clockUserId' => ['required', 'regex:/\A[0-9]{1,32}\z/'],
            'employeeCode' => 'required|string|max:255',
        ]));
        $this->reset('clockUserId', 'employeeCode');
        $this->showLinkPanel = false;
        session()->flash('status', 'Trabajador vinculado al reloj.');
    }

    public function unlinkWorker(int $clockId, int $workerId, string $clockUserId, ConfigureAttendanceClockAction $action): void
    {
        $removed = $action->unlink($this->company(), $clockId, $workerId, $clockUserId);
        session()->flash('status', $removed ? 'Vínculo eliminado. Se conservan las checadas registradas.' : 'El vínculo ya no existe.');
    }

    public function with(): array
    {
        $company = $this->company();

        return [
            'pendingEvents' => DB::table('attendance_clock_pending_events as pending')
                ->join('attendance_clocks as clock', 'clock.id', '=', 'pending.attendance_clock_id')
                ->where('clock.company_id', $company->id)
                ->latest('pending.id')->limit(50)
                ->get(['clock.name', 'pending.clock_user_id', 'pending.occurred_local_date', 'pending.occurred_local_time', 'pending.reason', 'pending.event_type']),
            'centers' => $company->centers()->where('status', 'active')->orderBy('name')->get(),
            'clocks' => AttendanceClock::query()->where('company_id', $company->id)
                ->with(['center' => fn ($query) => $query->where('company_id', $company->id),
                    'workers' => fn ($query) => $query->where('workers.company_id', $company->id)])
                ->orderBy('name')->get(),
        ];
    }

    private function company(): Company
    {
        $company = app(CurrentCompany::class)->get();
        abort_unless($company, 403);
        Gate::authorize('update', $company);

        return $company;
    }
}; ?>

<div class="space-y-6">
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div>
        <flux:heading size="xl">Relojes de asistencia</flux:heading>
        <flux:link :href="route('company-settings.index')">Volver a configuración de empresa</flux:link>
        </div>
        <div class="flex flex-wrap gap-3">
            <button type="button" class="btn-outline" wire:click="openLinkPanel" @disabled($clocks->isEmpty())>Vincular trabajador</button>
            <button type="button" class="btn-primary" wire:click="openRegisterPanel">Registrar reloj</button>
        </div>
    </div>

    @if (session('status'))
        <p role="status">{{ session('status') }}</p>
    @endif

    <x-side-panel wire:model="showRegisterPanel" title="Registrar reloj" subheading="Agrega un lector a un centro de esta empresa." labelledby="register-clock-title">
        <form wire:submit="register" class="flex flex-1 flex-col">
            <div class="flex-1 space-y-4 p-5 sm:p-6">
            <x-ui.panel-section title="Datos del reloj" tone="blue">
            <flux:input wire:model="clockName" label="Nombre del reloj" required />
            <flux:input wire:model="serial" label="Número de serie" required />
            <flux:select wire:model="centerId" label="Centro de trabajo" required>
                <option value="">Seleccionar centro</option>
                @foreach ($centers as $center)
                    <option value="{{ $center->id }}">{{ $center->name }}</option>
                @endforeach
            </flux:select>
            </x-ui.panel-section>
            </div>
            <div class="flex flex-wrap justify-end gap-3 border-t border-surface-line bg-white px-5 py-4">
                <button type="button" class="btn-ghost" wire:click="$set('showRegisterPanel', false)">Cancelar</button>
                <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="register">Registrar reloj</button>
            </div>
        </form>
    </x-side-panel>

    <x-side-panel wire:model="showLinkPanel" title="Vincular trabajador" subheading="Relaciona el ID del lector con el trabajador de Vera Time." labelledby="link-clock-worker-title">
        <form wire:submit="linkWorker" class="flex flex-1 flex-col">
            <div class="flex-1 space-y-4 p-5 sm:p-6">
            <x-ui.panel-section title="Datos de la vinculación" tone="blue">
            <flux:select wire:model="clockId" label="Reloj" required>
                <option value="">Seleccionar reloj</option>
                @foreach ($clocks as $clock)
                    <option value="{{ $clock->id }}">{{ $clock->name }} · {{ $clock->serial }}</option>
                @endforeach
            </flux:select>
            <flux:input wire:model="clockUserId" label="ID de usuario en el reloj" inputmode="numeric" required />
            <flux:input wire:model="employeeCode" label="Código del trabajador en Vera Time" required />
            </x-ui.panel-section>
            </div>
            <div class="flex flex-wrap justify-end gap-3 border-t border-surface-line bg-white px-5 py-4">
                <button type="button" class="btn-ghost" wire:click="$set('showLinkPanel', false)">Cancelar</button>
                <button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="linkWorker" @disabled($clocks->isEmpty())>Vincular trabajador</button>
            </div>
        </form>
    </x-side-panel>

    <section class="space-y-3">
        <flux:heading>Relojes registrados</flux:heading>
        @forelse ($clocks as $clock)
            <div wire:key="clock-{{ $clock->id }}" class="rounded-lg border border-surface-line p-4">
                <flux:heading>{{ $clock->name }}</flux:heading>
                <flux:text>{{ $clock->serial }} · {{ $clock->center?->name }}</flux:text>
                <button type="button" class="btn-outline btn-sm mt-3" wire:click="openLinkPanel({{ $clock->id }})">Vincular trabajador</button>
                <ul class="mt-2 space-y-1 text-sm">
                    @forelse ($clock->workers as $worker)
                        <li wire:key="clock-link-{{ $clock->id }}-{{ $worker->pivot->clock_user_id }}" class="flex items-center gap-3">
                            <span>ID {{ $worker->pivot->clock_user_id }} → {{ $worker->employee_code }}</span>
                            <button type="button" class="btn-danger btn-sm" wire:loading.attr="disabled"
                                wire:click="unlinkWorker({{ $clock->id }}, {{ $worker->id }}, {{ json_encode((string) $worker->pivot->clock_user_id, JSON_THROW_ON_ERROR) }})"
                                wire:confirm="¿Desvincular este ID del trabajador? Las checadas registradas se conservan.">
                                Desvincular
                            </button>
                        </li>
                    @empty
                        <li>Sin trabajadores vinculados.</li>
                    @endforelse
                </ul>
            </div>
        @empty
            <flux:text>Aún no hay relojes registrados en esta empresa.</flux:text>
        @endforelse
    </section>
    @if ($pendingEvents->isNotEmpty())
        <section class="space-y-3">
            <flux:heading>Checadas pendientes de identificar o clasificar</flux:heading>
            <flux:text>Últimas 50 checadas pendientes. Se conservan fuera del historial de jornada.</flux:text>
            <ul class="space-y-2 text-sm">
                @foreach ($pendingEvents as $event)
                    <li>
                        {{ $event->name }} · ID {{ $event->clock_user_id }} · {{ $event->occurred_local_date }} {{ $event->occurred_local_time }}
                        · {{ match ($event->reason) {
                            'sin_vinculo_con_trabajador_activo' => 'Sin trabajador activo vinculado',
                            'marcaje_repetido_en_un_minuto' => 'Marcaje repetido en un minuto',
                            'entrada_ya_registrada' => 'Ya existe una entrada para la jornada',
                            'jornada_ya_cerrada' => 'La jornada ya está cerrada',
                            'secuencia_de_marcaje_invalida' => 'Marcaje fuera de secuencia',
                            'estado_no_admitido' => 'Estado del reloj sin clasificar ('.str($event->event_type)->after('adms:').')',
                            default => 'Sin relación laboral vigente en el centro',
                        } }}
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
