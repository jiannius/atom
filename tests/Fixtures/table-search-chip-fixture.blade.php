<div>
    <button type="button" wire:click="resetSearch" data-reset-search>Reset from server</button>

    <atom:table :empty="false">
        <x-slot:header>
            <atom:table.filters :chips="$mode === 'inline' ? 'inline' : 'below'">
                @if ($live)
                    <atom:table.search wire:model.live.debounce.250ms="search" placeholder="Search fruit..." data-search />
                @elseif ($mode === 'lazy')
                    <atom:table.search wire:model.lazy="search" placeholder="Search fruit..." data-search />
                @elseif ($mode === 'blur')
                    <atom:table.search wire:model.blur="search" placeholder="Search fruit..." data-search />
                @elseif ($mode === 'enter')
                    <atom:table.search wire:model.enter="search" placeholder="Search fruit..." data-search />
                @elseif ($mode === 'live-enter')
                    <atom:table.search wire:model.live.enter="search" placeholder="Search fruit..." data-search />
                @elseif ($mode === 'trim')
                    <atom:table.search wire:model.trim="search" placeholder="Search fruit..." data-search />
                @elseif ($mode === 'unbound')
                    <atom:table.search placeholder="Search fruit..." data-search />
                @else
                    <atom:table.search wire:model="search" placeholder="Search fruit..." :clearable="$mode === 'clearable'" data-search />
                @endif

                <atom:select variant="filter" wire:model.live="status" label="Status" :options="[
                    ['value' => 'fresh', 'label' => 'Fresh'],
                    ['value' => 'dried', 'label' => 'Dried'],
                ]" />
            </atom:table.filters>
        </x-slot:header>

        <x-slot:columns>
            <atom:table.column>Name</atom:table.column>
            <atom:table.column>Status</atom:table.column>
        </x-slot:columns>

        <x-slot:rows>
            @foreach ($this->rows as $row)
                <atom:table.row wire:key="row-{{ $row['name'] }}">
                    <atom:table.cell data-name="{{ $row['name'] }}">{{ $row['name'] }}</atom:table.cell>
                    <atom:table.cell>{{ $row['status'] }}</atom:table.cell>
                </atom:table.row>
            @endforeach
        </x-slot:rows>
    </atom:table>
</div>
