@extends('layouts.portal')

@section('title', $isEdit ? __('portal.titles.vendor_product_edit') : __('portal.titles.vendor_product_create'))

@section('content')
    @php use App\Support\Money; @endphp

    <a href="{{ route('admin.products.index') }}" class="breadcrumb-link">
        <x-ui.icon name="arrow-left" :size="16" />
        <span>{{ __('portal.titles.admin_products') }}</span>
    </a>

    <div class="card card--form">
        <h1 class="mb-5">
            {{ $isEdit ? __('portal.titles.vendor_product_edit') : __('portal.titles.vendor_product_create') }}
        </h1>

        <form method="POST" action="{{ $isEdit ? route('admin.products.update', $product) : route('admin.products.store') }}" enctype="multipart/form-data" class="form-section" x-data="{ submitting: false }" @submit="submitting = true">
            @csrf
            @if ($isEdit) @method('PATCH') @endif

            <div class="form-grid">
                <div class="form-field form-grid__full">
                    <label for="shop_id" class="form-field__label">{{ __('portal.fields.shop') }} *</label>
                    <select id="shop_id" name="shop_id" required class="form-field__select" aria-invalid="{{ $errors->has('shop_id') ? 'true' : 'false' }}" @if ($errors->has('shop_id')) aria-describedby="shop_id_err" @endif>
                        @foreach ($shops as $s)
                            <option value="{{ $s->id }}" @selected((int) old('shop_id', $product->shop_id) === $s->id)>{{ $s->name }} ({{ $s->city->name }})</option>
                        @endforeach
                    </select>
                    @error('shop_id')<span id="shop_id_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-field">
                    <label for="product_code" class="form-field__label">{{ __('portal.fields.product_code') }} *</label>
                    <input id="product_code" type="text" name="product_code" value="{{ old('product_code', $product->product_code) }}" required class="form-field__input t-code" aria-invalid="{{ $errors->has('product_code') ? 'true' : 'false' }}" @if ($errors->has('product_code')) aria-describedby="product_code_err" @endif>
                    @error('product_code')<span id="product_code_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-field">
                    <label for="name" class="form-field__label">{{ __('portal.fields.name') }} *</label>
                    <input id="name" type="text" name="name" value="{{ old('name', $product->name) }}" required class="form-field__input" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" @if ($errors->has('name')) aria-describedby="name_err" @endif>
                    @error('name')<span id="name_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-field">
                    <label for="category_id" class="form-field__label">{{ __('portal.fields.category') }} *</label>
                    <select id="category_id" name="category_id" required class="form-field__select" aria-invalid="{{ $errors->has('category_id') ? 'true' : 'false' }}" @if ($errors->has('category_id')) aria-describedby="category_id_err" @endif>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->id }}" @selected((int) old('category_id', $product->category_id) === $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    @error('category_id')<span id="category_id_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-field">
                    <label for="brand_id" class="form-field__label">{{ __('portal.fields.brand') }} *</label>
                    <select id="brand_id" name="brand_id" required class="form-field__select" aria-invalid="{{ $errors->has('brand_id') ? 'true' : 'false' }}" @if ($errors->has('brand_id')) aria-describedby="brand_id_err" @endif>
                        @foreach ($brands as $brand)
                            <option value="{{ $brand->id }}" @selected((int) old('brand_id', $product->brand_id) === $brand->id)>{{ $brand->name }}</option>
                        @endforeach
                    </select>
                    @error('brand_id')<span id="brand_id_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-field">
                    <label for="unit_id" class="form-field__label">{{ __('portal.fields.unit') }} *</label>
                    <select id="unit_id" name="unit_id" required class="form-field__select" aria-invalid="{{ $errors->has('unit_id') ? 'true' : 'false' }}" @if ($errors->has('unit_id')) aria-describedby="unit_id_err" @endif>
                        @foreach ($units as $unit)
                            <option value="{{ $unit->id }}" @selected((int) old('unit_id', $product->unit_id) === $unit->id)>{{ $unit->name }} ({{ $unit->symbol }})</option>
                        @endforeach
                    </select>
                    @error('unit_id')<span id="unit_id_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-field">
                    <label for="stock" class="form-field__label">{{ __('portal.fields.stock') }} *</label>
                    <input id="stock" type="number" name="stock" min="0" value="{{ old('stock', $product->stock) }}" required class="form-field__input t-num" aria-invalid="{{ $errors->has('stock') ? 'true' : 'false' }}" @if ($errors->has('stock')) aria-describedby="stock_err" @endif>
                    @error('stock')<span id="stock_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-field form-grid__full">
                    <label for="unit_price" class="form-field__label">{{ __('portal.fields.unit_price_pretax') }} *</label>
                    <input id="unit_price" type="number" name="unit_price" min="100" step="1" value="{{ old('unit_price', $product->unit_price) }}" required class="form-field__input t-num" aria-invalid="{{ $errors->has('unit_price') ? 'true' : 'false' }}" aria-describedby="unit_price_help{{ $errors->has('unit_price') ? ' unit_price_err' : '' }}">
                    <span id="unit_price_help" class="form-field__help">{{ __('portal.fields.unit_price_help', ['rate' => Money::formatRate($taxRate)]) }}</span>
                    @error('unit_price')<span id="unit_price_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-field form-grid__full">
                    <label for="description" class="form-field__label">{{ __('portal.fields.description') }}</label>
                    <textarea id="description" name="description" class="form-field__textarea" aria-invalid="{{ $errors->has('description') ? 'true' : 'false' }}" @if ($errors->has('description')) aria-describedby="description_err" @endif>{{ old('description', $product->description) }}</textarea>
                    @error('description')<span id="description_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <div class="form-field form-grid__full">
                    <label for="image" class="form-field__label">{{ __('portal.fields.image') }}</label>
                    <input id="image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" class="form-field__input" aria-invalid="{{ $errors->has('image') ? 'true' : 'false' }}" @if ($errors->has('image')) aria-describedby="image_err" @endif>
                    @if ($isEdit && $product->image_path)
                        <div class="image-preview-row">
                            <img src="{{ $product->image_url }}" alt="{{ $product->name }}" class="thumb-sm">
                            <span class="form-field__help">{{ __('portal.fields.image_keep_help') }}</span>
                        </div>
                    @endif
                    @error('image')<span id="image_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>
            </div>

            <label class="checkbox-inline">
                <input type="checkbox" name="is_active" value="1" @checked((bool) old('is_active', $product->is_active))>
                <span>{{ __('portal.fields.active') }}</span>
            </label>

            <div class="form-actions">
                <button type="submit" class="btn btn--primary" :disabled="submitting">
                    <span x-show="!submitting">{{ $isEdit ? __('portal.actions.update') : __('portal.actions.save') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('app.common.processing') }}</span>
                </button>
                <a href="{{ route('admin.products.index') }}" class="btn btn--secondary">{{ __('app.common.cancel') }}</a>
            </div>
        </form>
    </div>
@endsection
