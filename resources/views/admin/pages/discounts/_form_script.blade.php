<script>
    $(function() {
        function toggleAffiliateFields() {
            var isAffiliate = $('#discount_kind').val() === 'affiliate';
            $('.affiliate-only').toggle(isAffiliate);
            // Do not clear owner/commission on toggle — hiding is enough.
            // Clearing caused failed saves when switching promo → affiliate
            // (required fields looked empty after an accidental re-toggle).
            $('#owner_user_id').prop('required', isAffiliate);
            $('select[name="commission_type"]').prop('required', isAffiliate);
            $('input[name="commission_value"]').prop('required', isAffiliate);
        }

        $('#discount_kind').on('change', toggleAffiliateFields);
        toggleAffiliateFields();
    });
</script>
