@extends('layouts.public-v2')

@section('back-url', route('wisata.index'))
@section('back-label', 'Kembali ke katalog wisata')
@section('detail-header', 'detail')
@php($pageTitle = $destination->name)

@section('content')
    <x-explore.detail-page :record="$destination" :category-url="route('wisata.index', ['category' => $destination->category->slug])"
        :details="$detailData ?? []" />
@endsection
