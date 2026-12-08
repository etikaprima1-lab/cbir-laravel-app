@extends('layouts.app')

@section('title', 'Tambah Gambar')

@section('content')
<h3>Tambah Gambar</h3>

<form action="{{ route('images.store') }}" method="POST" enctype="multipart/form-data"
      class="card card-body col-md-8">
    @csrf
    <div class="mb-3">
        <label class="form-label">Nama Gambar</label>
        <input type="text" name="name" class="form-control" value="{{ old('name') }}">
    </div>
    <div class="mb-3">
        <label class="form-label">Deskripsi</label>
        <textarea name="description" class="form-control" rows="3">{{ old('description') }}</textarea>
    </div>
    <div class="mb-3">
        <label class="form-label">File Gambar (jpg, jpeg, png - maks. 2 MB)</label>
        <input type="file" name="image" class="form-control" accept="image/*">
    </div>
    <div>
        <button type="submit" class="btn btn-primary">Simpan</button>
        <a href="{{ route('images.index') }}" class="btn btn-secondary">Kembali</a>
    </div>
</form>
@endsection