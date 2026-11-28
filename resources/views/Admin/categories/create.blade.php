@extends('layouts.admin')
@section('title','Create Category')
@section('content')
<form method="POST" action="{{route('admin.category.store')}}">
    @csrf
    <label for="name">Category Name</label>
    <input type="text" id="name" name="name" value="{{old('name')}}">
    @error('name')
        <div class="text-danger">{{ $message }}</div>
    @enderror
    <input type="submit" value="Create Category">
</form>
@endsection
