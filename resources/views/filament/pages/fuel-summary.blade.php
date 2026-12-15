<x-filament-panels::page>
    {{-- Plain CSS: the panel ships precompiled styles, so new utility classes would not exist. --}}
    <style>
        .fuel-table { width: 100%; border-collapse: collapse; font-size: .875rem; }
        .fuel-table th, .fuel-table td { padding: .5rem .75rem; border-bottom: 1px solid rgb(127 127 127 / .25); text-align: end; white-space: nowrap; }
        .fuel-table th:first-child, .fuel-table td:first-child { text-align: start; white-space: normal; }
        .fuel-table thead th { font-weight: 600; }
        .fuel-table tfoot td { font-weight: 600; }
        .fuel-scroll { overflow-x: auto; }
        .fuel-note { opacity: .7; font-size: .8rem; margin-top: .5rem; }
    </style>

    @php
        $summary = $this->getSummary();
        $products = $summary['products'];
        $fmt = fn (float $liters): string => $liters == 0.0 ? '—' : number_format($liters, 1, ',', '.');
    @endphp

    <div style="max-width: 16rem;">
        <x-filament::input.wrapper>
            <x-filament::input.select wire:model.live="month" aria-label="Mes">
                @foreach ($this->getMonths() as $option)
                    <option value="{{ $option->format('Y-m') }}">{{ ucfirst($option->translatedFormat('F Y')) }}</option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
    </div>

    @if ($products === [])
        <x-filament::section>
            <p>No hay cargas registradas en este mes.</p>
        </x-filament::section>
    @else
        <x-filament::section heading="Totales del mes (litros)">
            <div class="fuel-scroll">
                <table class="fuel-table">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Comprado en estación</th>
                            <th>Entregado desde tanque</th>
                            <th>Consumo de unidades</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            @php($row = $summary['totals'][$product->value])
                            <tr>
                                <td>{{ $product->getLabel() }}</td>
                                <td>{{ $fmt($row['purchased']) }}</td>
                                <td>{{ $fmt($row['from_tank']) }}</td>
                                <td>{{ $fmt($row['consumed']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="fuel-note">
                Lo que salió de un tanque ya se contó al cargarlo, por eso va aparte de lo comprado.
                El consumo no incluye las cargas de los tanques.
            </p>
        </x-filament::section>

        <x-filament::section heading="Por unidad (litros)">
            <div class="fuel-scroll">
                <table class="fuel-table">
                    <thead>
                        <tr>
                            <th>Unidad / concepto</th>
                            @foreach ($products as $product)
                                <th>{{ $product->getLabel() }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($summary['rows'] as $row)
                            <tr>
                                <td>{{ $row['label'] }}</td>
                                @foreach ($products as $product)
                                    <td>{{ $fmt($row['liters'][$product->value] ?? 0.0) }}</td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
