$(document).ready(function () {
    $(document).on('submit', '#form', function (event) {
        var _this = $(this);
        // var loader = '<i class="fa fa-spinner fa-spin"></i>';
        event.preventDefault(); // Totally stop stuff happening
        // START A LOADING SPINNER HERE
        // Create a formdata object and add the files

        var formData = new FormData($(this)[0]);

        var action = $(this).attr('action');
        var method = $(this).attr('method');
        var driverId = 1;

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

                    if (driverId === null || driverId === undefined) {
                        $('form').find('input, textarea, select').val('');
                        $('form').find('select').val('').change();
                    } else {
                        setTimeout(() => {
                            location.href = baseURL + '/notifications/create';
                        }, 1000);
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
                if(data.items.is_refresh){
                    afterSubmit(data.items.is_refresh);
                }else{
                    afterSubmit();
                }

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
                if(data.items.is_refresh){
                    afterSubmit(data.items.is_refresh);
                }else{
                    afterSubmit();
                }
            },
        });
    });
});
