<form method="GET" action="{{ route('admin.sponsor-surveys.index') }}" class="form-inline mb-3" style="gap:8px">
    <label class="sr-only" for="survey-search">Search name, company, or email</label>
    <input id="survey-search" name="search" value="{{ $search }}" class="form-control form-control-sm" placeholder="Search name, company, or email" style="min-width:240px" maxlength="255">
    <label class="sr-only" for="survey-year">Submission year</label>
    <input id="survey-year" type="number" name="year" value="{{ $year }}" min="2000" max="2100" class="form-control form-control-sm" placeholder="Submission year" style="width:145px">
    @if ($tracking)
        <label class="sr-only" for="survey-status">Status</label>
        <select id="survey-status" name="status" class="form-control form-control-sm">
            <option value="">All statuses</option>
            <option value="completed" @if ($status === 'completed') selected @endif>Completed ({{ number_format($statusCounts['completed'] ?? 0) }})</option>
            <option value="in_progress" @if ($status === 'in_progress') selected @endif>In progress ({{ number_format($statusCounts['in_progress'] ?? 0) }})</option>
        </select>
    @endif
    <button class="btn btn-primary btn-sm" type="submit"><i class="fas fa-search mr-1"></i>Filter</button>
    @if ($search || $year || $status)
        <a class="btn btn-light btn-sm" href="{{ route('admin.sponsor-surveys.index') }}">Reset</a>
    @endif
</form>
