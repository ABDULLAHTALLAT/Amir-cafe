@php
    $groups = auth()->user()->isAdmin() ? [
        'Sales' => [['dashboard', '📊', 'Dashboard'], ['pos', '🧾', 'Cashier'], ['invoices.index', '📁', 'Invoices'], ['shifts.index', '🕒', 'Shifts']],
        'Menu & stock' => [['products.index', '☕', 'Products'], ['ingredients.index', '🫘', 'Ingredients'], ['batches.index', '🛍️', 'Bean bags'], ['yield', '📐', 'Coffee yield'], ['ledger', '⚖️', 'Actual stock count'], ['inventory', '📦', 'Inventory']],
        'Money' => [['purchases.index', '🚚', 'Purchases'], ['suppliers.index', '🤝', 'Suppliers'], ['expenses.index', '💸', 'Expenses'], ['reports', '📈', 'Reports']],
        'System' => [['qr', '📱', 'Phone menu & QR'], ['users.index', '👥', 'Users'], ['settings', '⚙️', 'Settings']],
    ] : ['Sales' => [['pos', '🧾', 'Cashier'], ['invoices.index', '📁', 'Invoices'], ['shifts.index', '🕒', 'Shifts']]];
@endphp
@foreach($groups as $group => $links)
    <span class="group">{{ __($group) }}</span>
    @foreach($links as [$route, $icon, $label])
        <a href="{{ route($route) }}" @class(['on' => request()->routeIs(Str::before($route, '.').'*')])><span aria-hidden="true">{{ $icon }}</span>{{ __($label) }}</a>
    @endforeach
@endforeach
