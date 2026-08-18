<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
<script src="{{ url('/js/dashboard.js') }}"></script>

<script>
// Custom validation message untuk HTML5 required fields (Bahasa Indonesia)
document.addEventListener('DOMContentLoaded', function() {
    // Set custom validation message untuk semua required fields
    var requiredFields = document.querySelectorAll('input[required], select[required], textarea[required]');
    
    requiredFields.forEach(function(field) {
        // Set custom message
        field.addEventListener('invalid', function(e) {
            e.preventDefault();
            
            var fieldName = this.getAttribute('name') || this.getAttribute('id') || 'field ini';
            var customMessage = this.getAttribute('data-validation-message');
            
            if (customMessage) {
                this.setCustomValidity(customMessage);
            } else {
                // Default message berdasarkan tipe field
                if (this.type === 'email') {
                    this.setCustomValidity('Harap masukkan alamat email yang valid');
                } else if (this.type === 'password') {
                    this.setCustomValidity('Harap masukkan password');
                } else if (this.tagName === 'SELECT') {
                    this.setCustomValidity('Harap pilih salah satu opsi');
                } else if (this.type === 'file') {
                    this.setCustomValidity('Harap pilih file');
                } else {
                    this.setCustomValidity('Harap isi field ini');
                }
            }
            
            // Tampilkan pesan error
            if (!this.reportValidity) {
                // Fallback untuk browser lama
                alert(this.validationMessage);
            }
        });
        
        // Reset custom message saat user mulai mengetik
        field.addEventListener('input', function() {
            this.setCustomValidity('');
        });
        
        // Reset custom message saat field berubah (untuk select)
        field.addEventListener('change', function() {
            this.setCustomValidity('');
        });
    });
});
</script>

@stack('scripts')

