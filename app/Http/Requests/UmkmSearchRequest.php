<?php

namespace App\Http\Requests;

class UmkmSearchRequest extends DestinationSearchRequest
{
    protected $redirectRoute = 'umkm.index';

    protected string $categoryType = 'umkm';

    protected string $categoryLabel = 'UMKM';
}
