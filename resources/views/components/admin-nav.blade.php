<nav aria-label="Yönetim menüsü" class="mb-8 flex flex-wrap gap-x-5 gap-y-3 border-b border-stone-200 pb-4 text-sm font-semibold text-teal-900">
    <a href="{{ route('admin.home') }}" @if(request()->routeIs('admin.home')) aria-current="page" @endif>Yönetim</a>
    @can('view-store-settings')
        <a href="{{ route('admin.settings') }}" @if(request()->routeIs('admin.settings')) aria-current="page" @endif>Mağaza ayarları</a>
    @endcan
    @can('view-catalog')
        <a href="{{ route('admin.catalog') }}" @if(request()->routeIs('admin.catalog*')) aria-current="page" @endif>Katalog</a>
    @endcan
    @can('manage-team')
        <a href="{{ route('admin.team') }}" @if(request()->routeIs('admin.team')) aria-current="page" @endif>Ekip erişimi</a>
    @endcan
</nav>
