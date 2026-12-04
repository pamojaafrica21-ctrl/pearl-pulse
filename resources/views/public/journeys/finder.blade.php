@extends('layouts.public')

@section('title', 'Journey Finder | Pearl Pulse Safaris')
@section('meta_description', 'Find the Pearl Pulse journey that fits the way you want to experience Africa.')

@section('content')
<livewire:journey-finder :start-travellers="request()->query('travellers') && is_scalar(request()->query('travellers')) ? (string) request()->query('travellers') : null" />
@endsection
