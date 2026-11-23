@extends('layouts.app')

@section('title', 'Tambah Barang')

@section('content')
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <form method="POST" action="{{ route('items.store') }}">
                @csrf
                @include('items._form')
            </form>
        </div>
    </div>
@endsection
