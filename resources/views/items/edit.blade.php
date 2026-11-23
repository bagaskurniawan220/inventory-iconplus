@extends('layouts.app')

@section('title', 'Ubah Barang')

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ route('items.update', $item) }}">
                @csrf
                @method('PUT')
                @include('items._form')
            </form>
        </div>
    </div>
@endsection
