@extends('admin.layout')

@section('title', 'Genres')
@section('subtitle', 'Categories writers pick for their stories')

@section('content')
<div class="row g-3">
    <div class="col-lg-4 order-lg-2">
        <section class="tl-panel">
            <div class="tl-panel-head"><h2>Add a genre</h2></div>
            <form method="POST" action="{{ route('admin.genres.store') }}">
                @csrf
                <div class="mb-3">
                    <label class="form-label small fw-semibold" for="g-name">Name (English)</label>
                    <input id="g-name" name="name" class="form-control" maxlength="50" required value="{{ old('name') }}">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold" for="g-name-si">Name (සිංහල)</label>
                    <input id="g-name-si" name="name_si" class="form-control" maxlength="80" lang="si" value="{{ old('name_si') }}">
                </div>
                <button class="btn btn-tl rounded-pill w-100"><i class="bi bi-plus-lg me-1"></i>Add genre</button>
            </form>
        </section>
    </div>
    <div class="col-lg-8 order-lg-1">
        <section class="tl-panel p-0">
            <table class="table tl-admin-table align-middle mb-0">
                <thead><tr><th>Genre</th><th class="text-center">Stories</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                @foreach($genres as $g)
                    <tr>
                        <td data-label="Genre">
                            <form method="POST" action="{{ route('admin.genres.update', $g) }}" class="tl-genre-edit" id="genre-{{ $g->id }}">
                                @csrf @method('PATCH')
                                <input name="name" value="{{ $g->name }}" class="form-control form-control-sm" maxlength="50" required aria-label="English name">
                                <input name="name_si" value="{{ $g->name_si }}" class="form-control form-control-sm" maxlength="80" lang="si" placeholder="සිංහල" aria-label="Sinhala name">
                                <input name="sort_order" value="{{ $g->sort_order }}" type="number" min="0" max="999" class="form-control form-control-sm tl-sort-input" aria-label="Sort order" title="Sort order">
                            </form>
                        </td>
                        <td data-label="Stories" class="text-md-center">{{ $g->stories_count }}</td>
                        <td data-label="Actions" class="text-md-end">
                            <div class="tl-actions">
                                <button form="genre-{{ $g->id }}" class="btn btn-sm btn-light border rounded-pill"><i class="bi bi-check2 me-1"></i>Save</button>
                                <form method="POST" action="{{ route('admin.genres.destroy', $g) }}" data-confirm="Delete the genre “{{ $g->name }}”?">
                                    @csrf @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger rounded-pill" @disabled($g->stories_count) title="{{ $g->stories_count ? 'Has stories' : 'Delete' }}" aria-label="Delete genre"><i class="bi bi-trash"></i></button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </section>
    </div>
</div>
@endsection
