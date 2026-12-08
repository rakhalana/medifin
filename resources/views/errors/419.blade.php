@extends('layouts.storefront')

@section('title', '419')

@section('content')
    <div class="empty-state">
        <div class="empty-state__icon">
            <x-ui.icon name="clock" :size="28" :stroke-width="1.6" />
        </div>
        <h1>{{ __('app.errors.session_expired_title') }}</h1>
        <p class="t-muted t-measure">{{ __('app.errors.session_expired_desc') }}</p>
        <a href="{{ url()->current() }}" class="btn btn--primary">{{ __('app.errors.retry') }}</a>
    </div>
@endsection
