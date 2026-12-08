@extends('layouts.app')

@section('title', 'Edit Gambar')

@section('content')
<h3>Edit Gambar</h3>

<form action="{{ route('images.update', $image) }}" method="POST" enctype="multipart/form-data"
      class="card card-body col-md-8">
    @csrf
    @method('PUT')
    <div class="mb-3">
        <label class="form-label">Nama Gambar</label>
        <input type="text" name="name" class="form-control" value="{{ old('name', $image->name) }}">
    </div>
    <div class="mb-3">
        <label class="form-label">Deskripsi</label>
        <textarea name="description" class="form-control" rows="3">{{ old('description', $image->description) }}</textarea>
    </div>
    <div class="mb-3">
        <label class="form-label">Gambar Saat Ini</label><br>
        <img src="{{ asset('storage/' . $image->image_path) }}" width="200" class="rounded mb-2">
        <input type="file" name="image" class="form-control" accept="image/*">
        <small class="text-muted">Kosongkan jika tidak ingin mengganti gambar.</small>
    </div>
    <div>
        <button type="submit" class="btn btn-primary">Perbarui</button>
        <a href="{{ route('images.index') }}" class="btn btn-secondary">Kembali</a>
    </div>
</form>
@endsection