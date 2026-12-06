@push('styles')
<script type="importmap">
{ "imports": {
    "three": "https://cdn.jsdelivr.net/npm/three@0.187.0/build/three.module.js",
    "three/addons/": "https://cdn.jsdelivr.net/npm/three@0.187.0/examples/jsm/",
    "sarpras3d": "{{ asset('js/sarpras3d.js') }}?v={{ filemtime(public_path('js/sarpras3d.js')) }}",
    "gedung3d": "{{ asset('js/gedung3d.js') }}?v={{ filemtime(public_path('js/gedung3d.js')) }}"
} }
</script>
<style>
    .panggung { position: relative; height: calc(100vh - 170px); min-height: 440px; border-radius: 12px; overflow: hidden; background: #dfe7ee; touch-action: none; }
    @media (max-width: 991.98px) { .panggung { height: 62vh; min-height: 320px; } }
    .panggung canvas { display: block; position: absolute; inset: 0; }
    .panggung .melayang { position: absolute; z-index: 2; }
</style>
@endpush
