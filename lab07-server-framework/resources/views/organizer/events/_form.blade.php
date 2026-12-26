@if ($errors->any())
    <div class="alert alert-danger" role="alert" tabindex="-1" id="error-summary" data-error-summary>
        <p class="fw-bold mb-1">Please fix the following:</p>
        <ul class="mb-0">@foreach ($errors->all() as $message)<li>{{ $message }}</li>@endforeach</ul>
    </div>
@endif
<div class="row g-3">
    <div class="col-md-8">
        <label for="title" class="form-label">Title</label>
        <input id="title" name="title" maxlength="150" required class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $event->title) }}">
        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label for="category" class="form-label">Category</label>
        <select id="category" name="category" required class="form-select @error('category') is-invalid @enderror">
            <option value="">Choose…</option>
            @foreach (\App\Models\Event::CATEGORIES as $category)
                <option value="{{ $category }}" @selected(old('category', $event->category) === $category)>{{ ucfirst($category) }}</option>
            @endforeach
        </select>
        @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-12">
        <label for="description" class="form-label">Description</label>
        <textarea id="description" name="description" rows="4" maxlength="2000" required class="form-control @error('description') is-invalid @enderror">{{ old('description', $event->description) }}</textarea>
        @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label for="starts_at" class="form-label">Starts at</label>
        <input id="starts_at" name="starts_at" type="datetime-local" required class="form-control @error('starts_at') is-invalid @enderror" value="{{ old('starts_at', $event->starts_at?->format('Y-m-d\TH:i')) }}">
        @error('starts_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-4">
        <label for="venue" class="form-label">Venue</label>
        <input id="venue" name="venue" maxlength="120" required class="form-control @error('venue') is-invalid @enderror" value="{{ old('venue', $event->venue) }}">
        @error('venue')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-2">
        <label for="capacity" class="form-label">Capacity</label>
        <input id="capacity" name="capacity" type="number" min="1" max="5000" required class="form-control @error('capacity') is-invalid @enderror" value="{{ old('capacity', $event->capacity) }}">
        @error('capacity')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-md-2">
        <label for="status" class="form-label">Status</label>
        <select id="status" name="status" required class="form-select @error('status') is-invalid @enderror">
            @foreach (\App\Models\Event::STATUSES as $status)
                <option value="{{ $status }}" @selected(old('status', $event->status) === $status)>{{ ucfirst($status) }}</option>
            @endforeach
        </select>
        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
