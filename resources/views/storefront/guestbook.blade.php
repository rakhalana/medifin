@extends('layouts.storefront')

@section('title', __('app.guestbook.title'))

@section('content')
    <div class="page-head">
        <div class="page-head__text">
            <h1>{{ __('app.guestbook.title') }}</h1>
            <p class="t-muted">{{ __('app.guestbook.subtitle') }}</p>
        </div>
    </div>

    <div class="two-col-grid">
        <section>
            <nav class="filter-pills" aria-label="{{ __('app.guestbook.type_filters') }}">
                <a href="{{ route('guestbook.index') }}" class="filter-pills__item {{ $activeType === '' ? 'is-active' : '' }}" @if ($activeType === '') aria-current="true" @endif>
                    {{ __('app.common.all') }}
                </a>
                <a href="{{ route('guestbook.index', ['type' => 'guestbook']) }}" class="filter-pills__item {{ $activeType === 'guestbook' ? 'is-active' : '' }}" @if ($activeType === 'guestbook') aria-current="true" @endif>
                    {{ __('app.guestbook.type_guestbook') }}
                </a>
                <a href="{{ route('guestbook.index', ['type' => 'feedback']) }}" class="filter-pills__item {{ $activeType === 'feedback' ? 'is-active' : '' }}" @if ($activeType === 'feedback') aria-current="true" @endif>
                    {{ __('app.guestbook.type_feedback') }}
                </a>
            </nav>

            @if ($entries->isEmpty())
                <div class="empty-state">
                    <div class="empty-state__icon">
                        <x-ui.icon name="message-square" :size="26" :stroke-width="1.6" />
                    </div>
                    <p class="t-muted">{{ __('app.guestbook.empty_title') }}</p>
                </div>
            @else
                <div class="order-list">
                    @foreach ($entries as $entry)
                        <article class="feedback-card">
                            <div class="feedback-card__head">
                                <div class="order-card__meta">
                                    <strong>{{ $entry->author_name }}</strong>
                                    <span class="badge {{ $entry->type === 'feedback' ? 'badge--brand' : 'badge--neutral' }}">
                                        {{ $entry->type === 'feedback' ? __('app.guestbook.type_feedback') : __('app.guestbook.type_guestbook') }}
                                    </span>
                                    @if ($entry->rating !== null)
                                        <span class="feedback-card__stars" aria-label="Rating {{ $entry->rating }}/5">
                                            <x-ui.icon name="star" :size="13" />
                                            <span class="t-num">{{ $entry->rating }}/5</span>
                                        </span>
                                    @endif
                                </div>
                                <span class="t-caption">{{ $entry->created_at->format('d M Y, H:i') }}</span>
                            </div>
                            <p class="t-secondary t-measure">{{ $entry->message }}</p>
                        </article>
                    @endforeach
                </div>

                {{ $entries->links() }}
            @endif
        </section>

        <aside class="card">
            <h2 class="mb-4">
                {{ auth()->check() ? __('app.guestbook.form_feedback_title') : __('app.guestbook.form_guestbook_title') }}
            </h2>

            <form method="POST" action="{{ route('guestbook.store') }}" class="form-section" x-data="{ submitting: false }" @submit="submitting = true">
                @csrf

                @guest
                    <div class="form-field">
                        <label for="gb_name" class="form-field__label">{{ __('app.guestbook.your_name') }} *</label>
                        <input
                            id="gb_name"
                            type="text"
                            name="author_name"
                            value="{{ old('author_name') }}"
                            required
                            class="form-field__input"
                            aria-invalid="{{ $errors->has('author_name') ? 'true' : 'false' }}"
                            @if ($errors->has('author_name')) aria-describedby="gb_name_err" @endif
                        >
                        @error('author_name')<span id="gb_name_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                    </div>

                    <div class="form-field">
                        <label for="gb_email" class="form-field__label">{{ __('app.guestbook.your_email') }}</label>
                        <input
                            id="gb_email"
                            type="email"
                            name="author_email"
                            value="{{ old('author_email') }}"
                            class="form-field__input"
                            aria-invalid="{{ $errors->has('author_email') ? 'true' : 'false' }}"
                            @if ($errors->has('author_email')) aria-describedby="gb_email_err" @endif
                        >
                        @error('author_email')<span id="gb_email_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                    </div>
                @else
                    <div class="form-field">
                        <label for="gb_auth_name" class="form-field__label">{{ __('app.guestbook.your_name') }}</label>
                        <input id="gb_auth_name" type="text" value="{{ auth()->user()->name }}" disabled class="form-field__input">
                    </div>

                    <div class="form-field">
                        <label for="gb_rating" class="form-field__label">{{ __('app.guestbook.rating') }}</label>
                        <select id="gb_rating" name="rating" class="form-field__select">
                            <option value="">{{ __('app.guestbook.no_rating') }}</option>
                            @for ($r = 5; $r >= 1; $r--)
                                <option value="{{ $r }}" @selected((int) old('rating') === $r)>{{ $r }} / 5</option>
                            @endfor
                        </select>
                        @error('rating')<span class="form-field__error" role="alert">{{ $message }}</span>@enderror
                    </div>
                @endguest

                <div class="form-field">
                    <label for="gb_message" class="form-field__label">{{ __('app.guestbook.message') }} *</label>
                    <textarea
                        id="gb_message"
                        name="message"
                        required
                        minlength="5"
                        maxlength="1000"
                        class="form-field__textarea"
                        placeholder="{{ __('app.guestbook.message_placeholder') }}"
                        aria-invalid="{{ $errors->has('message') ? 'true' : 'false' }}"
                        @if ($errors->has('message')) aria-describedby="gb_message_err" @endif
                    >{{ old('message') }}</textarea>
                    @error('message')<span id="gb_message_err" class="form-field__error" role="alert">{{ $message }}</span>@enderror
                </div>

                <button type="submit" class="btn btn--primary btn--block" :disabled="submitting">
                    <span x-show="!submitting">{{ __('app.guestbook.submit') }}</span>
                    <span x-show="submitting" x-cloak>{{ __('app.common.processing') }}</span>
                </button>
            </form>
        </aside>
    </div>
@endsection
