{{-- 線のアイコン。色は文字の色に合わせる --}}
<svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
@switch($name)
    @case('search')<circle cx="11" cy="11" r="6.5"/><path d="M16 16l4.5 4.5"/>@break
    @case('home')<path d="M4 11l8-7 8 7v9h-5.5v-6h-5v6H4z"/>@break
    @case('star')<path d="M12 3.6l2.6 5.3 5.8.8-4.2 4.1 1 5.8-5.2-2.7-5.2 2.7 1-5.8L3.6 9.7l5.8-.8z"/>@break
    @case('user')<circle cx="12" cy="8.2" r="3.8"/><path d="M4.5 20c.8-4 3.8-6 7.500-6s6.700 2 7.500 6"/>@break
    @case('plus')<path d="M12 5v14M5 12h14"/>@break
    @case('login')<path d="M10 4h9v16h-9M4 12h10M10.500 8l4 4-4 4"/>@break
    @case('logout')<path d="M14 4H5v16h9M10 12h10M16.500 8l4 4-4 4"/>@break
@endswitch
</svg>
