<?php

namespace App\Http\Controllers;

use App\Http\AdminCatalogImages;
use App\Http\PublicCatalog;
use App\Models\DestinationImage;
use App\Models\UmkmImage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CatalogImageController extends Controller
{
    public function show(string $collection, string $image, PublicCatalog $catalog, AdminCatalogImages $images): StreamedResponse
    {
        $query = $collection === 'wisata'
            ? DestinationImage::query()->whereIn('destination_id', $catalog->destinations(includeLodging: true)->select('id'))
            : UmkmImage::query()->whereIn('umkm_id', $catalog->businesses(includeLodging: true)->select('id'));

        return $images->response($query->findOrFail($image));
    }
}
