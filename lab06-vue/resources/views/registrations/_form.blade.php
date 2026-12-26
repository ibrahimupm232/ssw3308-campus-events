@php($options = \App\Models\Event::published()->orderBy('starts_at')->get(['id', 'title']))
<section aria-labelledby="register-heading">
    <h2 id="register-heading" class="h4">Register</h2>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert" tabindex="-1" id="error-summary" data-error-summary>
            <p class="fw-bold mb-1">Please fix the following:</p>
            <ul class="mb-0">
                @foreach ($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('registrations.store') }}" class="row g-3" data-registration-form>
        @csrf
        <div class="col-md-6">
            <label for="name" class="form-label">Full name</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" minlength="2" maxlength="100"
                   class="form-control @error('name') is-invalid @enderror" required autocomplete="name"
                   aria-describedby="name-count name-hint" data-char-counter="name-count" data-hint="name-hint">
            <div id="name-count" class="form-text" aria-live="polite"></div>
            <div id="name-hint" class="form-text text-danger"></div>
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label for="email" class="form-label">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" maxlength="255"
                   class="form-control @error('email') is-invalid @enderror" required autocomplete="email"
                   aria-describedby="email-hint" data-hint="email-hint">
            <div id="email-hint" class="form-text text-danger"></div>
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label for="event_id" class="form-label">Event</label>
            <select id="event_id" name="event_id" class="form-select @error('event_id') is-invalid @enderror" required aria-describedby="availability">
                <option value="">Choose…</option>
                @foreach ($options as $option)
                    <option value="{{ $option->id }}" @selected(old('event_id', $selected ?? null) == $option->id)>{{ $option->title }}</option>
                @endforeach
            </select>
            @error('event_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            <div id="availability" class="form-text" role="status" aria-live="polite" data-availability></div>
        </div>
        <fieldset class="col-md-6">
            <legend class="form-label fs-6">Attendance mode</legend>
            @foreach (['in_person' => 'In person', 'online' => 'Online'] as $value => $label)
                <div class="form-check form-check-inline">
                    <input class="form-check-input @error('attendance_mode') is-invalid @enderror" type="radio"
                           name="attendance_mode" id="mode_{{ $value }}" required value="{{ $value }}" @checked(old('attendance_mode') === $value)>
                    <label class="form-check-label" for="mode_{{ $value }}">{{ $label }}</label>
                </div>
            @endforeach
            @error('attendance_mode')<div class="text-danger small">{{ $message }}</div>@enderror
            <p class="form-text mb-0" data-attendance-detail="in_person" hidden>Arrive 10 minutes early and bring your student card.</p>
            <p class="form-text mb-0" data-attendance-detail="online" hidden>The joining link is emailed one day before the event.</p>
        </fieldset>
        <div class="col-12 form-check ms-2">
            <input class="form-check-input @error('terms') is-invalid @enderror" type="checkbox" name="terms" id="terms" value="1" required @checked(old('terms'))>
            <label class="form-check-label" for="terms">I accept the event terms</label>
            @error('terms')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12"><button type="submit" class="btn btn-primary">Register</button></div>
    </form>
</section>
