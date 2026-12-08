@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between mb-3">
    <h3>Daftar Produk</h3>
    <a href="{{ route('products.create') }}" class="btn btn-primary">+ Tambah Produk</a>
</div>

<table class="table table-bordered bg-white align-middle">
    <thead>
        <tr><th>No</th><th>Gambar</th><th>Nama</th><th>Deskripsi</th><th width="170">Aksi</th></tr>
    </thead>
    <tbody>
        @forelse ($products as $product)
        <tr>
            <td>{{ $products->firstItem() + $loop->index }}</td>
            <td><img src="{{ asset('storage/' . $product->image) }}" width="80" class="rounded"></td>
            <td>{{ $product->name }}</td>
            <td>{{ $product->description }}</td>
            <td>
                <a href="{{ route('products.edit', $product) }}" class="btn btn-sm btn-warning">Edit</a>
                <form action="{{ route('products.destroy', $product) }}" method="POST" class="d-inline"
                      onsubmit="return confirm('Hapus produk ini?')">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn-sm btn-danger">Hapus</button>
                </form>
            </td>
        </tr>
        @empty
        <tr><td colspan="5" class="text-center">Belum ada data.</td></tr>
        @endforelse
    </tbody>
</table>

{{ $products->links() }}
@endsection