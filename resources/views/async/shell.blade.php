@extends('layouts.app')

@section('title', $title)
@section('header', $header)

@section('content')
    <x-async-region :url="url()->full()" :variant="$variant" />
@endsection
