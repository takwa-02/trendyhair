$(document).ready(function () {
    var the_url = baseURL + "/users/user-data";
    var table = $("#user_tbl");

    if ($("#user_tbl").length) {
        table.on('preXhr.dt', function (e, languages, data) {
            data.name = $('#name').val();
            data.phone = $('#phone').val();
            data.email = $('#email').val();
        }).dataTable({
            responsive: true,
            processing: true,
            serverSide: true,
            "ajax": {
                url: the_url,
                "dataSrc": function (json) {
                    if (json.status != undefined && !json.status) {
                        $('#user_tbl_processing').hide();
                        location.reload();
                    } else {
                        return json.data;
                    }
                }
            },
            columns: [
                {data: 'DT_RowIndex', name: 'DT_RowIndex'},
                {data: 'photo', name: 'photo'},
                {data: 'name', name: 'name'},
                {data: 'phone', name: 'phone'},
                {data: 'email', name: 'email'},
                {data: 'wallet', name: 'wallet'},
                {data: 'is_active', name: 'is_active'},
                {data: 'created_at', name: 'created_at'},
                {data: 'action', name: 'action'}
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
            "initComplete": function (languages, json) {
            }
        });

        $('#user_tbl').on('change', '.make-switch', function (event, state) {
            var user_id = $(this).data('id');
            var isChecked = $(this).is(':checked'); // Get the checked state of the checkbox

            $.ajax({
                url: baseURL + '/users/' + user_id + '/active',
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
        table.api().ajax.reload(function (json) {
            $('.select2').select2({});
            $('#wating').remove();
            $('.filter-submit').removeClass('disabled');
        });
    });

    $(document).on('click', '.filter-cancel', function () {
        $(this).addClass('disabled');
        $(".select2:not([static=static])").val('').trigger('change');
        $(this).closest('.the_form').find('input:not([type=hidden]),select').val('');
        table.api().ajax.reload(function (json) {
            $('.select2').select2({});
            $('#wating').remove();
            $('.filter-cancel').removeClass('disabled');
        });
    });

    $(document).on('click', '.delete', function (event) {

        var _this = $(this);
        var action = _this.attr('href');
        event.preventDefault();
        var language_name = _this.closest('tr').find("td:eq(1)").text();
        bootbox.dialog({
            // message: ($('html').attr('direction') == 'rtl' ? "هل أنت متأكد من حذف العنصر (" + admin_name + ") ؟" : 'Do you want for deleting ("' + admin_name + '")?') + "<span class=' label-danger'> " + ($('html').attr('direction') == 'rtl' ? "لا يمكن إعادة العنصر بعد الحذف" : 'can\'t return back!') + "</span>",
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
                                    table.api().ajax.reload();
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
    $(document).on('submit', '#form', function (event) {

        var _this = $(this);
        // var loader = '<i class="fa fa-spinner fa-spin"></i>';
        event.preventDefault(); // Totally stop stuff happening
        // START A LOADING SPINNER HERE
        // Create a formdata object and add the files

        var formData = new FormData($(this)[0]);

        var action = $(this).attr('action');
        var method = $(this).attr('method');
        var userId = $('#user_id').val();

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
                    // if (table != null && table != undefined)
                    //     table.api().ajax.reload();

                    if (userId === null || userId === undefined) {
                        $('form').find('input, textarea, select').val('');
                        $('form').find('select').val('').change();
                    } else {
                        location.href = baseURL + '/users';
                    }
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
                afterSubmit();

            },
            error:
                function (xhr, status, error) {
                    var err = eval("(" + xhr.responseText + ")");
                    $('.alert').show();
                    var $errors = '<strong>' + err.message + '</strong>';
                    $errors += '<ul>';
                    $.each(err.errors, function (i, v) {
                        $errors += '<li>' + v + '</li>';
                    });
                    $errors += '</ul>';
                    $('.alert').html($errors);
                    toastr['error']($errors);
                },
            complete: function (data) {
                afterSubmit();
            },
        });
    });


    $(document).on('click', '#checkbox_is_active', function (event) {
        var _this = $(this);
        var action = _this.data('url');
        event.preventDefault();
        var language_name = _this.closest('tr').find("td:eq(1)").text();
        bootbox.dialog({
            message: ($('html').attr('direction') == 'rtl' ? "هل أنت متأكد من تغير حالة تفعيل الراكب؟" : 'Are you sure you want to change the rider activation?'),
            title: $('html').attr('direction') == 'rtl' ? "تأكيد التعديل" : 'Confirm modification!',
            buttons: {
                main: {
                    label: '<i class="fa fa-check"></i>' + ($('html').attr('direction') == 'rtl' ? "نعم" : 'Yes'),
                    className: "btn-primary",
                    callback: function () {
                        $.ajax({
                            url: action,
                            type: 'POST',
                            dataType: 'json',
                            data: {_token: csrf_token},
                            success: function (data) {
                                if (data.status) {
                                    toastr['success'](data.message, '');
                                    table.api().ajax.reload();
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
});
