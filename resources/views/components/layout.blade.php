{{-- Envoltura de componente sobre el layout clásico: <x-layout title="..."> hereda layouts/app con @extends/@section. --}}
@props(['title' => 'Novena Studio'])
@extends('layouts.app')

@section('title', $title)

@section('content')
    {{ $slot }}
@endsection
