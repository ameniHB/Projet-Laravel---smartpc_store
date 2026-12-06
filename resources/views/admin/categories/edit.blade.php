@extends('layouts.admin')
@section('title','Create Category')
@section('content')
<form method="POST" action="{{route('admin.category.update', $category)}}">
    @csrf
    @method('PUT')
    <label for="name">Category Name</label>
    <input type="text" id="name" name="name" value="{{old('name',$category->name)}}">
    @error('name')
        <div class="text-danger">{{ $message }}</div>
    @enderror
    <input type="submit" value="Update Category">
</form>
@endsection
