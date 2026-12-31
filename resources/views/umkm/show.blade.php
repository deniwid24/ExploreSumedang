@extends('layouts.public-v2')

@php
    $tourism = $business->category->slug === 'jasa-wisata';
    $categoryUrl = route($tourism ? 'wisata.index' : 'umkm.index', ['category' => $business->category->slug]);
@endphp
@section('back-url', $categoryUrl)
@section('back-label', $tourism ? 'Kembali ke Wisata' : 'Kembali ke katalog usaha')
@section('detail-header', 'detail')
@php($pageTitle = $business->name)

@section('content')
    <x-explore.detail-page :record="$business" :category-url="$categoryUrl" :$products
        :details="$detailData ?? []" />
@endsection
