$(function () {
    $(".Confirm").click(function () {
        $("#kt_modal_1").modal("show");
        $("#kt_modal_1 .btn-danger").attr("href", $(this).attr("href"));
        return false;
    });

    $('form').submit(function () {

        $(this).find(':submit.btn-primary').attr('disabled', 'disabled');
        var wating = '<span id="wating" class="" >&nbsp;&nbsp;\n' +
            '                               <i class="fas fa-spinner fa-spin"></i>\n' +
            '                                </span>';
        $(this).find(':submit.btn-primary').append(wating);
    });


    $(document).on('click', '.filter-cancel,.filter-submit', function (event) {
        var wating = '<span id="wating" class="" >&nbsp;&nbsp;\n' +
            '                               <i class="fas fa-spinner fa-spin"></i>\n' +
            '                                </span>';
        $(this).append(wating);
    });
});
$(document).on('click', '.delete-img', function (event) {

    var _this = $(this);
    var action = _this.attr('href');
    event.preventDefault();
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
                        data: { '_method': 'delete', _token: csrf_token },
                        success: function (data) {
                            if (data.status) {
                                toastr['success'](data.message, '');
                                window.location.href = baseURL + '/';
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


var KTBootstrapSwitch = function () {

    // Private functions
    var demos = function () {
        // minimum setup
        $('[data-switch=true]').bootstrapSwitch();
    };

    return {
        // public functions
        init: function () {
            demos();
        },
    };
}();

function afterDatatable() {
    $("img").each(function () {
        if ($(this).attr('src') == '#')
            $(this).attr('src', 'https://mantenimientocode.xyz/images/not-found.jpg');
    });
    KTBootstrapSwitch.init();
    $('.form-select2').select2({});
    $('#wating').remove();
    $(".numbers").bind('keypress', numbersInput);
    $(".rate").bind('keypress', rateInput);
    $(".integers").bind('keypress', integersInput);
    // $(".arabic").bind('keypress', arabicInput);
    // $(".english").bind('keypress', englishInput);
    // $(".arabic").next().bind('keypress', arabicInput);
    // $(".english").next().bind('keypress', englishInput);
    $('.form-select2').select2({});
    $('.time').timepicker();
    KTBootstrapSwitch.init();
    for (i = 0; i < document.querySelectorAll('.tagify').length; i++) {
        var input = document.getElementById(document.querySelectorAll('.tagify')[i].getAttribute("id")),
            tagify = new Tagify(input);
    }

};

function afterSubmit() {
    $(':submit').removeAttr('disabled');
    $('#wating').remove();
}

function numbersInput(event) {
    var value = String.fromCharCode(event.which);
    var pattern = new RegExp(/^\+?\d*\.?\d*$/i);
    return pattern.test(value);
}

function rateInput(event) {
    var value = String.fromCharCode(event.which);
    var pattern = new RegExp(/^\+?\d*\.?\d*$/i);
    return pattern.test(value) && (value <= 5);
}

function integersInput(event) {
    var value = String.fromCharCode(event.which);
    var pattern = new RegExp(/^\d+$/i);
    return pattern.test(value);
}

function arabicInput(event) {
    var value = String.fromCharCode(event.which);
    var pattern = new RegExp(/^[\u0621-\u064A\u0660-\u0669 ]+$/i);
    return pattern.test(value);
}

function englishInput(event) {
    var value = String.fromCharCode(event.which);
    var pattern = new RegExp(/[a-zåäöığüşöçĞÜŞÖÇİ ]/i);
    return pattern.test(value);
}


$(document).ready(function () {

    $('.form-select2').select2({});
    $(".numbers").bind('keypress', numbersInput);
    $(".integers").bind('keypress', integersInput);
    $(".rate").bind('keypress', rateInput);
    // $(".arabic").bind('keypress', arabicInput);
    // $(".english").bind('keypress', englishInput);
    // Class definition

    KTBootstrapSwitch.init();


    $('.form-select2').select2({});
});



// Stepper lement
var element = document.querySelector("#kt_stepper_example_clickable");

if(element){
    // Initialize Stepper
    var stepper = new KTStepper(element);

    // Handle navigation click
    stepper.on("kt.stepper.click", function(stepper) {
        stepper.goTo(stepper.getClickedStepIndex()); // go to clicked step
    });

    // Handle next step
    stepper.on("kt.stepper.next", function(stepper) {
        stepper.goNext(); // go next step
    });

    // Handle previous step
    stepper.on("kt.stepper.previous", function(stepper) {
        stepper.goPrevious(); // go previous step
    });

}
function refreshPage() {
    location.reload()
}
