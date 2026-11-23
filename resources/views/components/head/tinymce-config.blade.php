{{-- Usar CDN de jsDelivr para TinyMCE --}}
<script src="https://cdn.jsdelivr.net/npm/tinymce@8.10.1/tinymce.min.js" referrerpolicy="origin" crossorigin="anonymous">
</script>
<script>
    if (typeof tinymce !== 'undefined') {
        // Configurar baseURL desde CDN
        tinymce.baseURL = 'https://cdn.jsdelivr.net/npm/tinymce@8.10.1';

        tinymce.init({
            selector: 'textarea.tinymce, textarea#product_description',
            license_key: 'gpl',
            height: 300,
            menubar: false,
            plugins: [
                "advlist", "autolink", "lists", "link", "image", "charmap", "preview",
                "anchor", "searchreplace", "visualblocks", "code", "fullscreen",
                "insertdatetime", "media", "table", "help", "wordcount"
            ],
            toolbar: "undo redo | blocks | " +
                "bold italic forecolor | alignleft aligncenter " +
                "alignright alignjustify | bullist numlist outdent indent | " +
                "removeformat | help",
            content_style: "body { font-family: -apple-system, BlinkMacSystemFont, San Francisco, Segoe UI, Roboto, Helvetica Neue, sans-serif; font-size: 14px; line-height: 1.6; }",
            branding: false,
            promotion: false,
            external_plugins: {},
            setup: function(editor) {
                editor.on("change", function() {
                    editor.save();
                });
            },
        });
    }
</script>
