@props(['application'])

@php
    $status = $application->status;
@endphp
<x-explore.admin-badge :status="$status" :label="match ($status) {
    'pending' => 'Menunggu',
    'approved' => 'Disetujui',
    'rejected' => 'Ditolak',
    default => 'Status lain',
}" />
