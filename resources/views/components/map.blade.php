{{-- Mapa de Leaflet + OpenStreetMap (gratis, sin API key). Con `editable` el marcador se mueve y llena
     los campos latitude/longitude del formulario que lo contiene. --}}
@props(['lat', 'lng', 'zoom' => 16, 'editable' => false])

@once
    @push('styles')
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"/>
    @endpush
    @push('scripts')
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    @endpush
@endonce

<div {{ $attributes->class('map rounded-4') }} data-map data-lat="{{ $lat }}" data-lng="{{ $lng }}" data-zoom="{{ $zoom }}"
     @if ($editable) data-editable @endif role="region" aria-label="Mapa"></div>
