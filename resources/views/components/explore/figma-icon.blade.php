@props(['name', 'original' => false, 'detail' => false])

@if($detail)
    <img class="es-detail-icon" src="{{ asset('images/kategori/detail/'.$name.'.svg') }}" alt="" aria-hidden="true">
@elseif($original)
    @php
        $assetName = in_array($name, ['home', 'category', 'bino', 'about', 'partner'], true) ? 'nav-'.$name : $name;
    @endphp
    <img class="es-figma-original es-figma-original--{{ $name }} es-figma-icon--{{ $name }}" src="{{ asset('images/home/'.$assetName.'.svg') }}" alt="" aria-hidden="true">
@else
    <span class="es-figma-icon es-figma-icon--{{ $name }}" aria-hidden="true"></span>
@endif
