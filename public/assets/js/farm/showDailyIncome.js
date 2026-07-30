$(document).ready(function () {
    var the_url = baseURL + "/cattles/dailyIncome/dailyIncome-data/" + cattleId;

    if ($("#dailyIncome_show_tbl").length) {
        var dailyIncome_show_tbl = $("#dailyIncome_show_tbl");
        dailyIncome_show_tbl.on('preXhr.dt', function (e, dailyIncomes, data) {
            data.name = $('#name').val();
        }).dataTable({
            responsive: true,
            processing: true,
            serverSide: true,
            "ajax": {
                url: the_url
                , "dataSrc": function (json) {
                    if (json.status != undefined && !json.status) {
                        $('#dailyIncome_show_tbl_processing').hide();
                        location.reload();
                    } else
                        return json.data;
                }
            },
            columns: [
                {data: 'DT_RowIndex', name: 'DT_RowIndex'},
                {data: 'income_date', name: 'income_date'},
                {data: 'income_type', name: 'income_type'},
                {data: 'quantity', name: 'quantity'},
                {data: 'unit_price', name: 'unit_price'},
                {data: 'total', name: 'total'},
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
                function (dailyIncomes, json) {
                    afterDatatable();
                }
        });
    }

    $(document).on("click", ".filter-submit", function () {
        $(this).addClass('disabled');
        dailyIncome_show_tbl.api().ajax.reload(function (json) {
            $('.form-select2').select2({});
            $('#wating').remove();
            $('.filter-submit').removeClass('disabled');
        });
    });

    $(document).on('click', '.filter-cancel', function () {
        $(this).addClass('disabled');
        $(".form-select2:not([static=static])").val('').trigger('change');
        $(this).closest('.the_form').find('input:not([type=hidden]),select').val('');
        dailyIncome_show_tbl.api().ajax.reload(function (json) {
            $('.form-select2').select2({});
            $('#wating').remove();
            $('.filter-cancel').removeClass('disabled');
        });
    });

    // Set default date to today
    const today = new Date().toISOString().split('T')[0];
    document.getElementById('incomeDate').value = today;

    // Get form elements
    const quantityInput = document.getElementById('quantity');
    const unitPriceInput = document.getElementById('unitPrice');
    const previewAmount = document.getElementById('previewAmount');
    const previewTotal = document.getElementById('previewTotal');

    // Update calculation preview when quantity changes
    quantityInput.addEventListener('input', updateCalculation);

    function updateCalculation() {
        const quantity = parseFloat(quantityInput.value) || 0;
        const unitPrice = parseFloat(unitPriceInput.value) || 0;
        const amount = quantity * unitPrice;

        previewAmount.textContent = `${amount.toFixed(2)}`;
        previewTotal.textContent = `${amount.toFixed(2)}`;
    }

    $(document).on('submit', '#incomeForm', function (event) {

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

                    setTimeout(() => {
                        successMessage.style.display = 'flex';
                        errorMessage.style.display = 'none';

                        // Reset form after success
                        quantityInput.value = '';
                        updateCalculation();

                        // Hide success message after 3 seconds
                        setTimeout(() => {
                            successMessage.style.display = 'none';
                            window.location.href = baseURL + '/cattles';
                        }, 1000);
                    }, 1000);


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

    // Initialize calculation
    updateCalculation();
});
