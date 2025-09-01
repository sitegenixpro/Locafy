@extends("admin.template.layout")

@section('header')
    <style>

        /* Create a custom checkbox */
        .checkmark {
            position: absolute;
            top: 0;
            left: 30px;
            height: 25px;
            width: 25px;
            background-color: #eee;
        }

        /* On mouse-over, add a grey background color */
        .container:hover input ~ .checkmark {
            background-color: #ccc;
        }

        /* When the checkbox is checked, add a blue background */
        .container input:checked ~ .checkmark {
            background-color: #FFC087;
        }

        /* Create the checkmark/indicator (hidden when not checked) */
        .checkmark:after {
            content: "";
            position: absolute;
            display: none;
        }

        /* Show the checkmark when checked */
        .container input:checked ~ .checkmark:after {
            display: block;
        }

        /* Style the checkmark/indicator */
        .container .checkmark:after {
            left: 9px;
            top: 5px;
            width: 5px;
            height: 10px;
            border: solid #000;
            border-width: 0 2.5px 2.5px 0;
            -webkit-transform: rotate(45deg);
            -ms-transform: rotate(45deg);
            transform: rotate(45deg);
        }
    </style>

@stop


@section('content')

    <div class="card mb-5">

        <div class="card-body">

            <form method="post" action="{{ url('/admin/vendor_videos/upload/'.$vendor_id) }}" id="admin-form"
                  enctype="multipart/form-data" data-parsley-validate="true">
                @csrf
                <div class="row  d-flex justify-content-between align-items-center">

                    <div class="col-md-6 form-group">
                        <label>Title</label>
                        <input type="text" name="title" class="form-control jqv-input" value=""
                               data-parsley-required-message="Title is required">
                    </div>

                    <div class="col-md-6 form-group">
                        <label>Description</label>
                        <input type="text" name="description" class="form-control jqv-input" value="">
                    </div>

                    <div class="col-md-6 form-group">
                        <label>Upload Reel<b class="text-danger">*</b></label>
                        <div class="custom-file">
                            <input type="file" class="custom-file-input jqv-input"
                                   data-role="file-video" data-preview="video-preview" data-jqv-required="true"
                                   accept="video/mp4,video/x-m4v,video/*"
                                   name="video" id="video">
                            <label class="custom-file-label" for="customFile">Choose file</label>
                        </div>
                        <small class="text-muted">
                            Upload Reel
                        </small>
                    </div>


                    <div class="col-md-12 text-center mt-3">
                        <button type="submit" class="btn btn-primary">Submit</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
@stop

@section('script')
    <script>
        App.initFormView();
        $(document).ready(function () {
            $(".select2").select2();
        });
        $('body').off('submit', '#admin-form');
        $('body').on('submit', '#admin-form', function (e) {
            e.preventDefault();
            var $form = $(this);
            var formData = new FormData(this);

            App.loading(true);
            $form.find('button[type="submit"]')
                .text('Saving')
                .attr('disabled', true);

            $.ajax({
                type: "POST",
                enctype: 'multipart/form-data',
                url: $form.attr('action'),
                data: formData,
                processData: false,
                contentType: false,
                cache: false,
                dataType: 'json',
                timeout: 600000,
                success: function (res) {
                    App.loading(false);

                    if (res['status'] == 0) {
                        if (typeof res['errors'] !== 'undefined') {
                            var error_def = $.Deferred();
                            var error_index = 0;
                            jQuery.each(res['errors'], function (e_field, e_message) {
                                if (e_message != '') {
                                    $('[name="' + e_field + '"]').eq(0).addClass('is-invalid');
                                    $('<div class="invalid-feedback">' + e_message + '</div>')
                                        .insertAfter($('[name="' + e_field + '"]').eq(0));
                                    if (error_index == 0) {
                                        error_def.resolve();
                                    }
                                    error_index++;
                                }
                            });
                            error_def.done(function () {
                                var error = $form.find('.is-invalid').eq(0);
                                $('html, body').animate({
                                    scrollTop: (error.offset().top - 100),
                                }, 500);
                            });
                        } else {
                            var m = res['message'];
                            App.alert(m, 'Oops!');
                        }
                    } else {
                        App.alert(res['message']);
                        setTimeout(function () {
                            window.location.href = App.siteUrl('/admin/vendor_videos/'+{{$vendor_id}});
                        }, 1500);
                    }

                    $form.find('button[type="submit"]')
                        .text('Save')
                        .attr('disabled', false);
                },
                error: function (e) {
                    const readableErrors = [];

                    if(e.responseJSON?.errors) {


                        // Optional: Translation map
                        const translations = {
                            "validation.required": "This field is required."
                        };


                        for (const field in e.responseJSON.errors) {
                            const messages = e.responseJSON.errors[field];
                            messages.forEach(code => {
                                // Translate the code or fallback to the raw code
                                const translated = translations[code] || code;
                                const fieldName = field.charAt(0).toUpperCase() + field.slice(1);
                                readableErrors.push(`${fieldName}: ${translated}`);
                            });
                        }

                    }

                    console.log(readableErrors)
                    App.loading(false);
                    $form.find('button[type="submit"]')
                        .text('Save')
                        .attr('disabled', false);
                    App.alert(readableErrors.length ? readableErrors.join('</br>') : e.responseText, 'Oops!');
                }
            });
        });
        $(document).delegate("#applies_to", "change", function () {
            $(".applies_to_select").css("display", "none");
            var show = $('option:selected', this).attr('data-show');
            var ctid = $('#activity_change').val();
            if (ctid == 7) {
                $(show).css("display", "block");
            }
            if (show == "#browse_category") {
                $("#service_search").val("");
                $("#product_search").val("");
                $('#browse_product').hide();

            } else {
                $("#categoryselected").val("");

                var ctid = $('#storelist').val();
                if (ctid.length == 0) {
                    var ctid = 0;
                }
                $.ajax({
                    dataType: "json",
                    url: "{{url('admin/banner/get_product_by_store')}}/" + ctid,
                    success: function (data) {
                        $("#product_search").empty();
                        $("#product_search").append('<option value="">Select..</option>');
                        $.each(data, function (index) {
                            $("#product_search").append('<option value=' + data[index].id + ' >' + data[index].product_name + '</option>');
                        });
                    }
                })
            }
        });

        function show_service_div(ctid) {
            if (ctid == 4) {
                $("#service_div_4").show();
                $("#service_div_1").hide();
                $("#service_div_6").hide();
            } else if (ctid == 1) {
                $("#service_div_1").show();
                $("#service_div_4").hide();
                $("#service_div_6").hide();
            } else if (ctid == 6) {
                $("#service_div_6").show();
                $("#service_div_1").hide();
                $("#service_div_4").hide();
            }
        }

        $('body').off('change', '#activity_change');
        $('body').on('change', '#activity_change', function (e) {
            var ctid = $('#activity_change').val();
            if (ctid == 7) {
                $('#typeselection').show();
                $('#browse_services').hide();
                $('#browse_store').show();

                $("#service_search").val("");
            } else if (ctid == 6 || ctid == 4 || ctid == 1) {
                $('#typeselection').hide();
                $('#browse_services').show();
                $('#browse_store').hide();
                $('#browse_category').hide();
                $(".applies_to_select").css("display", "none");
                $('#browse_product').hide();

                $('#applies_to').val('');
                $("#categoryselected").val("");
                $('#browse_product').hide();
                show_service_div(ctid);
            } else {
                $('#browse_services').hide();
                $('#browse_category').hide();
                $('#typeselection').hide();
                $('#browse_store').show();
                $(".applies_to_select").css("display", "none");

                $("#service_search").val("");
            }
            $.ajax({
                dataType: "json",
                url: "{{url('admin/banner/get_store')}}/" + ctid,
                success: function (data) {
                    $("#storelist").empty();
                    $("#storelist").append('<option value="">Select..</option>');
                    $.each(data, function (index) {
                        $("#storelist").append('<option value=' + data[index].id + ' >' + data[index].name + '</option>');
                    });
                }
            })
        });
        $('body').off('change', '#storelist');
        $('body').on('change', '#storelist', function (e) {
            $("#applies_to").trigger("change");
        });
    </script>
@stop
