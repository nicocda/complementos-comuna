<x-filament-panels::page>
    {{-- Plain CSS: the panel ships precompiled styles, so new utility classes would not exist. --}}
    <style>
        .pb-board { display: flex; gap: 1rem; align-items: flex-start; overflow-x: auto; padding-bottom: 1rem; }
        .pb-column { flex: 0 0 17rem; display: flex; flex-direction: column; gap: .75rem; padding: .75rem; border-radius: .75rem; background: rgb(127 127 127 / .08); }
        .pb-heading { display: flex; justify-content: space-between; align-items: center; }
        .pb-card { display: flex; flex-direction: column; gap: .5rem; padding: .75rem; border-radius: .5rem; border: 1px solid rgb(127 127 127 / .25); background: #fff; font-size: .875rem; }
        .dark .pb-card { background: rgb(24 24 27); }
        .pb-card:hover { border-color: rgb(59 130 246); }
        .pb-title { font-weight: 600; overflow-wrap: anywhere; }
        .pb-meta { opacity: .7; font-size: .75rem; }
        .pb-row { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: .5rem; }
        .pb-late { color: rgb(220 38 38); opacity: 1; font-weight: 600; }
    </style>

    <div class="pb-board">
        @foreach ($this->getColumns() as $column)
            <section class="pb-column" aria-label="{{ $column['status']->getLabel() }}">
                <header class="pb-heading">
                    <x-filament::badge :color="$column['status']->getColor()">
                        {{ $column['status']->getLabel() }}
                    </x-filament::badge>
                    <span class="pb-meta">{{ $column['total'] }}</span>
                </header>

                @forelse ($column['proposals'] as $proposal)
                    <a class="pb-card" wire:key="proposal-{{ $proposal->id }}"
                        href="{{ \App\Filament\Resources\Proposals\ProposalResource::getUrl('view', ['record' => $proposal]) }}">
                        <span class="pb-meta">N° {{ $proposal->formattedNumber() }} · {{ $proposal->area->getLabel() }}</span>
                        <span class="pb-title">{{ $proposal->title }}</span>
                        <span class="pb-row">
                            <x-filament::badge :color="$proposal->priority->getColor()">
                                {{ $proposal->priority->getLabel() }}
                            </x-filament::badge>
                            @if ($proposal->progress() !== null)
                                <span class="pb-meta">{{ $proposal->getAttribute('done_actions_count') }}/{{ $proposal->getAttribute('actions_count') }} acciones</span>
                            @endif
                        </span>
                        <span class="pb-row pb-meta">
                            <span>{{ $proposal->responsible?->name ?? 'Sin asignar' }}</span>
                        </span>
                        @if ($proposal->target_date)
                            <span @class(['pb-meta', 'pb-late' => $proposal->isOverdue()])>
                                Fecha objetivo: {{ $proposal->target_date->format('d/m/Y') }}
                            </span>
                        @endif
                    </a>
                @empty
                    <span class="pb-meta">Sin propuestas</span>
                @endforelse

                @if ($column['total'] > $column['proposals']->count())
                    <a class="pb-meta" href="{{ \App\Filament\Resources\Proposals\ProposalResource::getUrl('index') }}">
                        Se muestran las últimas {{ $column['proposals']->count() }}. Ver todas en la lista.
                    </a>
                @endif
            </section>
        @endforeach
    </div>
</x-filament-panels::page>
