<script>
(function ($) {
    // Live image preview
    $('#image').on('change', function () {
        var file = this.files && this.files[0];
        var $preview = $('#image-preview');
        if (!file) return;
        var reader = new FileReader();
        reader.onload = function (e) { $preview.attr('src', e.target.result).removeClass('d-none'); };
        reader.readAsDataURL(file);
    });

    // Active / inactive switch (status: 0 = active, 1 = inactive)
    $(document).on('change', '.bms-status-toggle', function () {
        var $input = $(this);
        var $label = $input.siblings('.bms-status-label');
        $input.prop('disabled', true);
        $.post(@json($statusUrl), { id: $input.data('id') })
            .done(function (res) {
                var r = res && res.result ? res.result : {};
                if (r.key !== 200) {
                    $input.prop('checked', !$input.prop('checked'));
                    toastr.error(r.val || 'Could not update status');
                    return;
                }
                var active = Number(r.status) === 0;
                $input.prop('checked', active);
                $label.text(active ? 'Active' : 'Inactive')
                      .toggleClass('text-success', active)
                      .toggleClass('text-danger', !active);
                toastr.success(r.val);
            })
            .fail(function () {
                $input.prop('checked', !$input.prop('checked'));
                toastr.error('Server error. Please try again.');
            })
            .always(function () { $input.prop('disabled', false); });
    });

    // Delete confirmation
    $(document).on('submit', '.bms-delete-form', function (e) {
        var name = $(this).data('name') || 'this item';
        if (!confirm('Delete "' + name + '"? This cannot be undone.')) {
            e.preventDefault();
        }
    });
})(jQuery);
</script>
