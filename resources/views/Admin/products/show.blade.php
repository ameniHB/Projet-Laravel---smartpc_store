@extends('layouts.admin')
@section('title', 'Show Product')
@section('content')
<div class="card">
    <div class="card-header">
        <h1 class="h4 mb-0">{{ $product->name }}</h1>
    </div>
    <div class="card-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Description</dt>
            <dd class="col-sm-9">{{ $product->description }}</dd>

            <dt class="col-sm-3">Image</dt>
            <dd class="col-sm-9">{{ $product->image }}</dd>

            <dt class="col-sm-3">Price</dt>
            <dd class="col-sm-9">{{ $product->price }}</dd>

            <dt class="col-sm-3">Stock</dt>
            <dd class="col-sm-9">{{ $product->stock }}</dd>

            <dt class="col-sm-3">Category</dt>
            <dd class="col-sm-9">{{ $product->category->name }}</dd>
        </dl>
    </div>
    <div class="card-footer">
        <a class="btn btn-primary" href="{{ route('admin.product.edit', $product) }}">Edit</a>
        <a class="btn btn-secondary" href="{{ route('admin.product.index') }}">Back to Products</a>
    </div>
</div>

@endsection
