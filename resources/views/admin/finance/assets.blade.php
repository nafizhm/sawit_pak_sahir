@push('styles')
    <link rel="stylesheet" href="{{ asset('templates/plugins/sweetalert2-theme-bootstrap-4/bootstrap-4.min.css') }}">
    @if($usesDataTable)<link rel="stylesheet" href="{{ asset('templates/plugins/datatables-bs4/css/dataTables.bootstrap4.min.css') }}">@endif
@endpush
@push('scripts')
    <script src="{{ asset('templates/plugins/sweetalert2/sweetalert2.min.js') }}"></script>
    @if($usesDataTable)
        <script src="{{ asset('templates/plugins/datatables/jquery.dataTables.min.js') }}"></script>
        <script src="{{ asset('templates/plugins/datatables-bs4/js/dataTables.bootstrap4.min.js') }}"></script>
    @endif
    <script src="{{ asset('finance.js') }}?v=20261217-2"></script>
@endpush
