@pushOnce('scripts', 'google-maps-api')
    <script
        src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google.maps_key') }}&libraries=places&language=ar&region=YE"
        defer></script>
@endPushOnce
