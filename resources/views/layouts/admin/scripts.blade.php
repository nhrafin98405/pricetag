<!-- Bootstrap JS -->
<script src="{{ asset('admin/assets/js/bootstrap.bundle.min.js') }}"></script>

<!-- Plugins -->
<script src="{{ asset('admin/assets/js/jquery.min.js') }}"></script>
<script src="{{ asset('admin/assets/plugins/simplebar/js/simplebar.min.js') }}"></script>
<script src="{{ asset('admin/assets/plugins/metismenu/js/metisMenu.min.js') }}"></script>
<script src="{{ asset('admin/assets/plugins/perfect-scrollbar/js/perfect-scrollbar.js') }}"></script>
<script src="{{ asset('admin/assets/plugins/chartjs/chart.min.js') }}"></script>
<script src="{{ asset('admin/assets/plugins/peity/jquery.peity.min.js') }}"></script>
<script src="{{ asset('admin/assets/plugins/datatable/js/jquery.dataTables.min.js') }}"></script>
<script src="{{ asset('admin/assets/plugins/datatable/js/dataTables.bootstrap5.min.js') }}"></script>

<script>
    $(document).ready(function() {
        if ($('#Transaction-History').length) {
            $('#Transaction-History').DataTable({
                lengthMenu: [
                    [6, 10, 20, -1],
                    [6, 10, 20, 'Todos']
                ]
            });
        }
    });
</script>

<script src="{{ asset('admin/assets/js/dashboard-eCommerce.js') }}"></script>

<!-- App JS -->
<script src="{{ asset('admin/assets/js/app.js') }}"></script>

<script>
    document.querySelectorAll('.product-list, .customers-list').forEach(function(element) {
        new PerfectScrollbar(element);
    });
</script>

{{-- Page Specific Scripts --}}
@stack('scripts')