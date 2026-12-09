<div>
    <atom:table :paginate="$this->items">
        <x-slot:columns>
            <atom:table.column sort="raw:amount * -1">Amount</atom:table.column>
            <atom:table.column sort="raw:name">Name</atom:table.column>
        </x-slot:columns>
        <x-slot:rows>
            @foreach ($this->items as $item)
                <atom:table.row>
                    <atom:table.cell>{{ $item->amount }}</atom:table.cell>
                    <atom:table.cell>{{ $item->name }}</atom:table.cell>
                </atom:table.row>
            @endforeach
        </x-slot:rows>
    </atom:table>
</div>
