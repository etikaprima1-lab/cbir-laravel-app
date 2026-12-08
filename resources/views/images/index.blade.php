@extends('layouts.app')

@section('title', 'Daftar Gambar')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3>Daftar Gambar</h3>
        <div>
            <form action="{{ route('images.reindex') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-secondary">Reindex Fitur</button>
            </form>
            <a href="{{ route('images.create') }}" class="btn btn-primary">+ Tambah Gambar</a>
        </div>
    </div>

    <table class="table table-bordered table-striped bg-white align-middle">
        <thead class="table-primary">
            <tr><th>No</th><th>Gambar</th><th>Nama</th><th>Deskripsi</th><th>Status Fitur</th><th>Aksi</th></tr>
        </thead>
        <tbody>
            @forelse ($images as $image)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td><img src="{{ asset('storage/' . $image->image_path) }}" width="100" class="rounded"></td>
                    <td>{{ $image->name }}</td>
                    <td>{{ $image->description }}</td>
                    <td>
                        @if ($image->features)
                            <span class="badge bg-success">{{ count($image->features) }} fitur</span>
                        @else
                            <span class="badge bg-secondary">Belum ada</span>
                        @endif
                    </td>
                    <td>
                        <a href="{{ route('images.show', $image) }}" class="btn btn-info btn-sm">Detail</a>
                        <a href="{{ route('images.edit', $image) }}" class="btn btn-warning btn-sm">Edit</a>
                        <form action="{{ route('images.destroy', $image) }}" method="POST" class="d-inline"
                              onsubmit="return confirm('Yakin ingin menghapus gambar ini?')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn btn-danger btn-sm">Hapus</button>
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center">Belum ada gambar.</td></tr>
            @endforelse
        </tbody>
    </table>
@endsection