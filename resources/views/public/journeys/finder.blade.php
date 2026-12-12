@extends('layouts.public')

@section('title', 'Journey Finder | Pearl Pulse Safaris')
@section('meta_description', 'Answer a few quick questions about where, when and how you want to travel, and we will match you with private East African safari journeys that fit.')

@section('content')
<livewire:journey-finder :start-travellers="request()->query('travellers') && is_scalar(request()->query('travellers')) ? (string) request()->query('travellers') : null" />
@endsection
