<script>
    $(function() {
        function toggleAffiliateFields() {
            var isAffiliate = $('#discount_kind').val() === 'affiliate';
            $('.affiliate-only').toggle(isAffiliate);
            if (!isAffiliate) {
                $('#owner_user_id').val('');
                $('select[name="commission_type"]').val('');
                $('input[name="commission_value"]').val('');
            }
        }

        $('#discount_kind').on('change', toggleAffiliateFields);
        toggleAffiliateFields();
    });
</script>
