$(document).ready(function () {
    var the_url = baseURL + "/cattles/cattle-data";

    if ($("#cattle_tbl").length) {
        var cattle_tbl = $("#cattle_tbl");
        cattle_tbl.on('preXhr.dt', function (e, cattles, data) {
            data.name = $('#name').val();
            data.farm_id = $('#farm_id').val();
            data.specie_id = $('#specie_id').val();
            data.category_id = $('#category_id').val();
            data.health_status = $('#health_status').val();
        }).dataTable({
            responsive: true,
            processing: true,
            serverSide: true,
            "ajax": {
                url: the_url
                , "dataSrc": function (json) {
                    if (json.status != undefined && !json.status) {
                        $('#cattle_tbl_processing').hide();
                        location.reload();
                    } else
                        return json.data;
                }
            },
            columns: [
                {data: 'DT_RowIndex', name: 'DT_RowIndex'},
                {data: 'main_image', name: 'main_image'},
                {data: 'number', name: 'number'},
                {data: 'name', name: 'name'},
                {data: 'weight', name: 'weight'},
                {data: 'health_status', name: 'health_status'},
                {data: 'is_on_market', name: 'is_on_market'},
                {data: 'action', name: 'action'},
            ],
            language: {
                // "url": "//cdn.datatables.net/plug-ins/1.10.19/i18n/" + ($('html').attr('direction') == 'rtl' ? "Arabic" : "English") + ".json",
                // "sProcessing": '<div class="loading-spinner"><i class="fa fa-spinner fa-spin"></i> Loading...</div>',
            },
            fnDrawCallback: function () {
                KTBootstrapSwitch.init();
            },
            searching: false,
            ordering: false,
            bStateSave: !0,
            lengthMenu: [[5, 10, 15, 20, -1], [5, 10, 15, 20, "All"]],
            pageLength: 10,
            columnDefs: [{orderable: !1, targets: [0]}, {searchable: !1, targets: [0]}, {className: "dt-right"}],
            order: [[2, "asc"]],
            "initComplete":
                function (cattles, json) {
                    afterDatatable();
                }
        });
        $('#cattle_tbl').on('change', '.make-switch', function (event, state) {
            var cattle_id = $(this).data('id');
            var isChecked = $(this).is(':checked'); // Get the checked state of the checkbox

            $.ajax({
                url: baseURL + '/cattles/' + cattle_id + '/is-on-market',
                type: 'PUT',
                dataType: 'json',
                data: {
                    '_token': csrf_token,
                    'status': isChecked
                },
                success: function (data) {
                    if (data.status) {
                        toastr['success'](data.message, '');
                    } else {
                        toastr['error'](data.message);
                    }

                }
            });

        });
    }

    $(document).on("click", ".filter-submit", function () {
        $(this).addClass('disabled');
        cattle_tbl.api().ajax.reload(function (json) {
            $('.form-select2').select2({});
            $('#wating').remove();
            $('.filter-submit').removeClass('disabled');
        });
    });

    $(document).on('click', '.filter-cancel', function () {
        $(this).addClass('disabled');
        $(".form-select2:not([static=static])").val('').trigger('change');
        $(this).closest('.the_form').find('input:not([type=hidden]),select').val('');
        cattle_tbl.api().ajax.reload(function (json) {
            $('.form-select2').select2({});
            $('#wating').remove();
            $('.filter-cancel').removeClass('disabled');
        });
    });

    $(document).on('click', '.delete', function (event) {
        var _this = $(this);
        var action = _this.attr('href');
        event.preventDefault();
        var cattle_name = _this.closest('tr').find("td:eq(2)").text();
        bootbox.dialog({
            message: ($('html').attr('direction') == 'rtl' ? "هل أنت متأكد من حذف العنصر؟" : 'Do you want for deleting?') + "<span class=' label-danger'> " + ($('html').attr('direction') == 'rtl' ? "لا يمكن إعادة العنصر بعد الحذف" : 'can\'t return back!') + "</span>",
            title: $('html').attr('direction') == 'rtl' ? "تأكيد الحذف" : 'Deletion Confirm!',
            buttons: {
                main: {
                    label: '<i class="fa fa-check"></i>' + ($('html').attr('direction') == 'rtl' ? "نعم" : 'Yes'),
                    className: "btn-primary",
                    callback: function () {
                        $.ajax({
                            url: action,
                            type: 'POST',
                            dataType: 'json',
                            data: {'_method': 'delete', _token: csrf_token},
                            success: function (data) {
                                if (data.status) {
                                    toastr['success'](data.message, '');
                                    cattle_tbl.api().ajax.reload();
                                } else {
                                    toastr['error'](data.message);
                                }
                            },
                            error: function (xhr, status, error) {
                                var err = eval("(" + xhr.responseText + ")");
                                toastr['error'](err.message);
                            }
                        });
                    }
                }, danger: {
                    label: ($('html').attr('direction') == 'rtl' ? "إغلاق " : 'Close') + '<i class="fa fa-times"></i>',
                    className: "btn-danger",
                    callback: function () {
                        bootbox.hideAll()
                    }
                }
            }
        });
    });

    $(document).on('submit', '#formAdd,#formEdit', function (event) {

        var _this = $(this);
        // var loader = '<i class="fa fa-spinner fa-spin"></i>';
        _this.find('.btn.save i').addClass('fa-spinner fa-spin');
        event.preventDefault(); // Totally stop stuff happening
        // START A LOADING SPINNER HERE
        // Create a formdata object and add the files

        var formData = new FormData($(this)[0]);

        var action = $(this).attr('action');
        var method = $(this).attr('method');

        $.ajax({
            url: action,
            type: method,
            data: formData,
            dataType: 'json',
            contentType: false,
            processData: false,
            success: function (data) {

                if (data.status) {

                    $('.alert').hide();
                    toastr['success'](data.message, '');

                    if (cattle_tbl != null && cattle_tbl != undefined)
                        cattle_tbl.api().ajax.reload();

                    $('#add-cattle').modal('hide');
                    $('#edit-cattle').modal('hide');

                    window.location.href = baseURL + '/cattles';


                } else {
                    var $errors = '<strong>' + data.message + '</strong>';
                    $errors += '<ul>';
                    $.each(data.items, function (i, v) {
                        $errors += '<li>' + v.message + '</li>';
                    });
                    $errors += '</ul>';
                    $('.alert').show();
                    $('.alert').html($errors);
                    toastr['error']($errors);
                }
                _this.find('.btn.save i').removeClass('fa-spinner fa-spin');
                // _this.find('.fa-spin').hide();

            },
            error:
                function (xhr, status, error) {
                    var err = eval("(" + xhr.responseText + ")");
                    $('.alert').show();
                    $('.alert').html(err.message);
                    toastr['error'](err.message);
                },
            complete: function (data) {
                afterSubmit();
            },

        });
    });
});
