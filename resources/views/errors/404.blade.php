@extends('layouts.storefront')

@section('title', '404')

@section('content')
    <div class="empty-state">
        <div class="empty-state__icon">
            <x-ui.icon name="alert-triangle" :size="28" :stroke-width="1.6" />
        </div>
        <h1>{{ __('app.errors.not_found_title') }}</h1>
        <p class="t-muted t-measure">{{ __('app.errors.not_found_desc') }}</p>
        <a href="{{ route('catalog.index') }}" class="btn btn--primary">{{ __('app.errors.back_home') }}</a>
    </div>
@endsection
