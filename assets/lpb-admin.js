jQuery(function($){
    // Upload button
    $(document).on('click', '.lpb-upload-btn', function(e){
        e.preventDefault();
        var pack = $(this).data('pack');
        var btn  = $(this);
        var frame = wp.media({
            title: 'Choisir l\'image du pack',
            button: { text: 'Utiliser cette image' },
            multiple: false
        });
        frame.on('select', function(){
            var attachment = frame.state().get('selection').first().toJSON();
            $('.lpb-img-url-' + pack).val(attachment.url);
            var preview = $('.lpb-img-preview-' + pack);
            preview.attr('src', attachment.url).show();
            btn.text('Changer l\'image');
            // Show remove button if not present
            if (!btn.next('.lpb-remove-btn').length) {
                btn.after('<button type="button" class="button lpb-remove-btn" data-pack="' + pack + '" style="margin-left:4px;color:#a00;">Supprimer</button>');
            }
        });
        frame.open();
    });

    // Remove button
    $(document).on('click', '.lpb-remove-btn', function(e){
        e.preventDefault();
        var pack = $(this).data('pack');
        $('.lpb-img-url-' + pack).val('');
        $('.lpb-img-preview-' + pack).attr('src','').hide();
        $('.lpb-upload-btn[data-pack="' + pack + '"]').text('Uploader une image');
        $(this).remove();
    });
});