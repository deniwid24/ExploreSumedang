@extends('layouts.public-v2')

@section('back-url', route('umkm.index', ['category' => $business->category->slug]))
@section('back-label', 'Kembali ke katalog usaha')
@section('detail-header', 'detail')
@php($pageTitle = $business->name)

@section('content')
    <x-explore.detail-page :record="$business" :category-url="route('umkm.index', ['category' => $business->category->slug])" :$products
        :details="$detailData ?? []" />
@endsection
