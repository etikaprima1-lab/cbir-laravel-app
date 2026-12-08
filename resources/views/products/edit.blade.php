@extends('layouts.app')

@section('content')
<h3>Edit Produk</h3>
<form action="{{ route('products.update', $product) }}" method="POST" enctype="multipart/form-data">
    @csrf
    @method('PUT')
    @include('products._form')
</form>
@endsection