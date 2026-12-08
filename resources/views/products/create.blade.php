@extends('layouts.app')

@section('content')
<h3>Tambah Produk</h3>
<form action="{{ route('products.store') }}" method="POST" enctype="multipart/form-data">
    @csrf
    @include('products._form')
</form>
@endsection