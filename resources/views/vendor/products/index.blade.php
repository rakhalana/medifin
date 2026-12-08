@extends('layouts.portal')

@section('title', __('portal.titles.vendor_products'))

@section('content')
    @php use App\Support\Money; @endphp

    <div class="page-head">
        <div class="page-head__text">
            <h1>{{ __('portal.titles.vendor_products') }}</h1>
            <p class="t-muted">{{ __('portal.fields.unit_price_help', ['rate' => Money::formatRate($taxRate)]) }}</p>
        </div>
        <a href="{{ route('vendor.products.create') }}" class="btn btn--primary btn--sm">
            <x-ui.icon name="plus" :size="16" />
            <span>{{ __('portal.actions.add_product') }}</span>
        </a>
    </div>

    <form method="GET" action="{{ route('vendor.products.index') }}" class="filter-bar">
        <div class="form-field filter-bar__grow">
            <label for="vp_q" class="form-field__label">{{ __('app.nav.search_button') }}</label>
            <input id="vp_q" type="search" name="q" value="{{ $filters['q'] }}" class="form-field__input" placeholder="{{ __('portal.placeholders.search_products') }}">
        </div>
        <div class="form-field filter-bar__field">
            <label for="vp_cat" class="form-field__label">{{ __('portal.fields.category') }}</label>
            <select id="vp_cat" name="category_id" class="form-field__select">
                <option value="">{{ __('app.common.all') }}</option>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected($filters['category_id'] === $cat->id)>{{ $cat->name }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="btn btn--secondary">{{ __('portal.actions.filter') }}</button>
        @if ($filters['q'] !== '' || $filters['category_id'] !== null)
            <a href="{{ route('vendor.products.index') }}" class="btn btn--ghost">{{ __('portal.actions.reset') }}</a>
        @endif
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th scope="col">{{ __('portal.fields.product') }}</th>
                    <th scope="col">{{ __('portal.fields.category') }} / {{ __('portal.fields.brand') }}</th>
                    <th scope="col" class="t-right">{{ __('app.cart.unit_price') }}</th>
                    <th scope="col" class="t-center">{{ __('portal.fields.stock') }}</th>
                    <th scope="col">{{ __('portal.fields.status') }}</th>
                    <th scope="col" class="t-right">{{ __('portal.fields.actions') }}</th>
                </tr>
            </thead>
            <tbody class="t-num">
                @forelse ($products as $product)
                    <tr>
                        <td>
                            <div class="cell-product">
                                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="thumb-sm">
                                <div>
                                    <strong>{{ $product->name }}</strong>
                                    <div class="t-code t-caption">{{ $product->product_code }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <div>{{ $product->category->name }}</div>
                            <div class="t-caption">{{ $product->brand->name }} &middot; / {{ $product->unit->symbol }}</div>
                        </td>
                        <td class="t-right">{{ Money::idr($product->unit_price) }}</td>
                        <td class="t-center">
                            <span class="badge {{ $product->stock <= 0 ? 'badge--danger' : ($product->stock <= 5 ? 'badge--warning' : 'badge--neutral') }}">
                                {{ $product->stock }}
                            </span>
                        </td>
                        <td>
                            <span class="badge {{ $product->is_active ? 'badge--success' : 'badge--neutral' }}">
                                {{ $product->is_active ? __('portal.fields.active') : __('portal.fields.inactive') }}
                            </span>
                        </td>
                        <td class="t-right">
                            <div class="row-actions">
                                <a href="{{ route('vendor.products.edit', $product) }}" class="btn btn--secondary btn--sm">{{ __('portal.actions.edit') }}</a>
                                <form
                                    method="POST"
                                    action="{{ route('vendor.products.destroy', $product) }}"
                                    x-data
                                    @submit.prevent="$dispatch('open-confirm', { form: $el, title: @js(__('app.confirm.delete_title')), message: @js(__('app.confirm.delete_item_message', ['name' => $product->name])), confirmLabel: @js(__('portal.actions.delete')), variant: 'danger' })"
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn--danger-ghost btn--icon" aria-label="{{ __('portal.actions.delete') }} {{ $product->name }}">
                                        <x-ui.icon name="trash-2" :size="15" />
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="cell-empty">{{ __('portal.hints.no_data') }}</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{ $products->links() }}
@endsection
