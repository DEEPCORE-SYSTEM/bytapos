{{-- Mantener los controles de DataTables fuera del área desplazable. --}}
autoWidth: false,
fixedHeader: false,
dom: $.fn.dataTable.defaults.dom.replace('>t<', '><"native-table-scroll"t><'),
