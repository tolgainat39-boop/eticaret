<nav aria-label="Yönetim menüsü" class="mb-8 flex flex-wrap gap-x-5 gap-y-3 border-b border-stone-200 pb-4 text-sm font-semibold text-teal-900">
    <a href="{{ route('admin.home') }}" @if(request()->routeIs('admin.home')) aria-current="page" @endif>Yönetim</a>
    @can('view-store-settings')
        <a href="{{ route('admin.settings') }}" @if(request()->routeIs('admin.settings')) aria-current="page" @endif>Mağaza ayarları</a>
    @endcan
    @can('view-orders')
        <a href="{{ route('admin.orders') }}" @if(request()->routeIs('admin.orders*')) aria-current="page" @endif>Siparişler</a>
    @endcan
    @can('update-store-settings')
        <a href="{{ route('admin.checkout') }}" @if(request()->routeIs('admin.checkout*')) aria-current="page" @endif>Sipariş ayarları</a>
    @endcan
    @can('manage-customer-groups')
        <a href="{{ route('admin.customer-groups') }}" @if(request()->routeIs('admin.customer-groups*')) aria-current="page" @endif>Müşteri grupları</a>
    @endcan
    @can('manage-coupons')
        <a href="{{ route('admin.coupons') }}" @if(request()->routeIs('admin.coupons*')) aria-current="page" @endif>Kuponlar</a>
    @endcan
    @can('view-catalog')
        <a href="{{ route('admin.catalog') }}" @if(request()->routeIs('admin.catalog*')) aria-current="page" @endif>Katalog</a>
    @endcan
    @can('manage-team')
        <a href="{{ route('admin.team') }}" @if(request()->routeIs('admin.team')) aria-current="page" @endif>Ekip erişimi</a>
    @endcan
</nav>
