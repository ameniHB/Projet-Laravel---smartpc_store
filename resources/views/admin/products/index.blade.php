@extends('layouts.admin')
@section('title', 'Products')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1>Products</h1>
    <a href="{{ route('admin.product.create') }}" class="btn btn-success">Add Product</a>
</div>

<table class="table table-striped">
    <thead>
        <tr>
            <th scope="col">Product name</th>
            <th scope="col">Description</th>
            <th scope="col">Image</th>
            <th scope="col">Price</th>
            <th scope="col">Stock</th>
            <th scope="col">Category</th>
            <th scope="col">Actions</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($products as $product)
            <tr>
                <td>{{ $product->name }}</td>
                <td>{{ $product->description }}</td>
                <td>
                    @if($product->image)
                        <img src="{{asset('storage/'.$product->image)}}" alt="{{ $product->name }}" class="img-thumbnail" style="max-width: 100px; max-height: 100px;">
                    @endif
                </td>
                <td>{{ $product->price }}</td>
                <td>{{ $product->stock }}</td>
                <td>{{ $product->category->name }}</td>
                <td>
                    <a class="btn btn-sm btn-primary" href="{{ route('admin.product.edit', $product) }}">Edit</a>
                    <a class="btn btn-sm btn-warning" href="{{ route('admin.product.show', $product) }}">Show</a>
                    <form class="d-inline" action="{{ route('admin.product.destroy', $product) }}" method="POST">
                        @csrf
                        @method('DELETE')
                        <button onclick="return confirm('Are you sure you want to delete this product?'))" type="submit" class="btn btn-sm btn-danger">Delete</button>
                    </form>
                </td>
            </tr>
        @endforeach
    </tbody>
</table>

{{ $products->links() }}
@endsection
