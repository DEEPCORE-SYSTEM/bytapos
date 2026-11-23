<script type="text/javascript">
    $('#task_modal').on('shown.bs.modal', function() {
        $('form#task_form .datepicker').datetimepicker({
            format: moment_date_format + ' ' + moment_time_format,
            ignoreReadonly: true,
        });
        $('form#task_form .select2').select2({
            dropdownParent: $(this)
        });

        // Inicializar TinyMCE solo si está disponible
        if (typeof tinymce !== 'undefined') {
            var tinymceConfig = {
                selector: 'textarea#to_do_description',
                license_key: 'gpl',
            };
            // Usar baseURL global si está configurado (CDN o local)
            if (tinymce.baseURL) {
                tinymceConfig.base_url = tinymce.baseURL;
            } else {
                // Fallback a CDN si no está configurado
                tinymceConfig.base_url = 'https://cdn.jsdelivr.net/npm/tinymce@8.10.1';
            }
            tinymce.init(tinymceConfig);
        }

        if ($('#media_upload').length) {
            window.ensureDropzoneAssets().then(function() {
                $('#task_modal').find("div#media_upload").dropzone({
                    url: $('#media_upload_url').val(),
                    paramName: 'file',
                    uploadMultiple: true,
                    autoProcessQueue: false,
                    addRemoveLinks: true,
                    params: {
                        'model_id': $('#model_id').val(),
                        'model_type': $('#model_type').val(),
                        'model_media_type': $('#model_media_type').val()
                    },
                    headers: {
                        'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                    },
                    success: function(file, response) {
                        if (response.success) {
                            toastr.success(response.msg);
                        } else {
                            toastr.error(response.msg);
                        }
                    },
                });
            }).catch(function(error) {
                console.error('Unable to initialize task dropzone', error);
            });
        }

        //form validation
        $("form#task_form").validate();
    });

    $('#task_modal').on('hide.bs.modal', function() {
        tinymce.remove("textarea#to_do_description");
    });

    //form submit
    $(document).on('submit', 'form#task_form', function(e) {
        e.preventDefault();
        var url = $(this).attr("action");
        var method = $(this).attr("method");
        var data = $("form#task_form").serialize();
        var ladda = null;
        var laddaButton = document.querySelector(".ladda-button");
        // Verificar si Ladda está disponible antes de usarlo
        if (typeof Ladda !== "undefined" && laddaButton) {
            ladda = Ladda.create(laddaButton);
            ladda.start();
        }
        $.ajax({
            method: method,
            url: url,
            data: data,
            dataType: "json",
            success: function(result) {
                if (ladda) {
                    ladda.stop();
                }
                if (result.success == true) {
                    var hasFilesToUpload = false;

                    // Verificar si Dropzone está disponible y tiene archivos en cola
                    if (typeof Dropzone !== 'undefined' && $('#media_upload').length) {
                        try {
                            var myDropzone = Dropzone.forElement("#media_upload");
                            if (myDropzone && typeof result.todo_id !== 'undefined') {
                                myDropzone.options.params.model_id = result.todo_id;
                            }

                            // Verificar si hay archivos en la cola
                            if (myDropzone && myDropzone.getQueuedFiles().length > 0) {
                                hasFilesToUpload = true;

                                // Configurar callback para cerrar el modal cuando todas las subidas se completen
                                // Remover listeners anteriores para evitar múltiples ejecuciones
                                myDropzone.off("queuecomplete").on("queuecomplete", function() {
                                    // Cerrar el modal (TinyMCE se eliminará automáticamente en hide.bs.modal)
                                    window.hideBootstrapModal($("#task_modal"));

                                    // Limpiar el formulario y Dropzone después de cerrar el modal
                                    setTimeout(function() {
                                        $("form#task_form")[0].reset();
                                        // Limpiar archivos de Dropzone
                                        if (myDropzone) {
                                            myDropzone.removeAllFiles(true);
                                        }
                                    }, 300);
                                });

                                // Procesar la cola de archivos
                                myDropzone.processQueue();
                            }
                        } catch (e) {
                            console.warn('Error al procesar Dropzone:', e);
                        }
                    }

                    // Si no hay archivos para subir, cerrar el modal inmediatamente
                    if (!hasFilesToUpload) {
                        // Cerrar el modal (TinyMCE se eliminará automáticamente en hide.bs.modal)
                        window.hideBootstrapModal($("#task_modal"));

                        // Limpiar el formulario y Dropzone después de cerrar el modal
                        setTimeout(function() {
                            $("form#task_form")[0].reset();
                            // Limpiar Dropzone si existe
                            if (typeof Dropzone !== 'undefined' && $('#media_upload')
                                .length) {
                                try {
                                    var myDropzone = Dropzone.forElement("#media_upload");
                                    if (myDropzone) {
                                        myDropzone.removeAllFiles(true);
                                    }
                                } catch (e) {
                                    // Ignorar errores al limpiar Dropzone
                                }
                            }
                        }, 300);
                    }

                    // Recargar la tabla de tareas
                    if (typeof task_table !== 'undefined') {
                        task_table.ajax.reload();
                    }

                    // Actualizar el calendario si existe
                    if ($('#calendar').length) {
                        $('#calendar').fullCalendar('refetchEvents');
                    }

                    toastr.success(result.msg || 'Tarea guardada exitosamente');
                } else {
                    toastr.error(result.msg);
                }
            },
            error: function(xhr, status, error) {
                if (ladda) {
                    ladda.stop();
                }
                toastr.error("Error al guardar la tarea");
            }
        });
    });
</script>
