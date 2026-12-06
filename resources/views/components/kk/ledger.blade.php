{{--
    Ledger: label on the left, amount on the right, one row per line (P&L).
    <x-kk.ledger>
        <x-kk.ledger-row label="Opening stock" note="By purchase price" :amount="1200" />
        <x-kk.ledger-row variant="grand" label="Net profit" :amount="-40" />
    </x-kk.ledger>
--}}
<dl {{ $attributes->class(['kk-c-ledger']) }}>{{ $slot }}</dl>
