jQuery(document).ready(function() {
    oTable = {};
    initiateDataTable();
});

function initiateDataTable() {
    oTable = $('#tableList').DataTable({
        "processing": true,
        "serverSide": true,
        // The server neither searches nor sorts these lists, so those controls are not shown.
        "searching": false,
        "ordering": false,
        "lengthChange": false,
        "dom": "r<'vx-table-wrap't><'vx-dt-foot'ip>",
        "language": {"emptyTable": "No team member yet", "zeroRecords": "No team member yet", "info": "_START_–_END_ of _TOTAL_", "infoEmpty": ""},
        "ajax": {
            "url": BASEPATH + "/get-downline-report",
            "data": function(d) {
                d.paidsearch = $("#paidsearch").val();
                d.level = $("#level").val();
            }
        },
        "columns": [
            {
                data: 'id',
                name: 'id',
                render: function(data, type, full, meta) {
                    return meta.row + meta.settings._iDisplayStart + 1;
                },
                searchable: false
            },
        
            {
                data: 'name',
                name: 'name',
                render: function(data, type, full, meta) {
                    return data;
                },
                searchable: true
            },
            
            {
                data: 'sponsor',
                name: 'sponsor'
            },

            {
                data: 'activation_date',
                name: 'activation_date',
                render: function(data, type, full, meta) {
                    return data ? data : '—';
                },
                searchable: true
            },

            {
                data: 'self_investment',
                name: 'self_investment',
                render: function(data, type, full, meta) {
                    return '$' + Number(data || 0).toLocaleString('en-US', {maximumFractionDigits: 2});
                },
                searchable: true
            },
            
            {
                data: 'isactive',
                name: 'isactive',
                render: function(data, type, full, meta) {
                    return data ? '<span class="vx-badge vx-badge-direct">Active</span>' : '<span class="vx-badge vx-badge-off">Inactive</span>';
                },
                searchable: false
            },

            {
                data: 'created_at',
                name: 'created_at',
                render: function(data, type, full, meta) {
                    return data;
                },
                searchable: true
            },

        ]
    });
}