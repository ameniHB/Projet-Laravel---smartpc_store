@extends('layouts.admin')
@section('title','Categories')
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
  <h1>Categories</h1>
  <a href="{{ route('admin.category.create') }}" class="btn btn-success">Add Category</a>

</div>
<div class="mb-3">

<table class="table table-striped">
  <thead>
    <tr>
      <th scope="col">Category name</th>
      <th scope="col">Actions</th>
    </tr>
  </thead>
  <tbody>
    @foreach ($categories as $category)
        <tr>
            <td>{{$category->name}}</td>
            <td>
                <a class="btn btn-sm btn-primary" href="{{route('admin.category.edit', $category)}}">Edit</a>
                <a class="btn btn-sm btn-warning" href="{{route('admin.category.show', $category)}}">Show</a>
<form class="d-inline" action="{{route('admin.category.destroy',$category)}}" method="post">
                   @csrf
                   @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                </form>
            </td>
        </tr>
    @endforeach



  </tbody>
</table>

{{$categories->links()}}

</div>
@endsection
