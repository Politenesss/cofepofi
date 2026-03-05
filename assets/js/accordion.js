document.addEventListener('DOMContentLoaded', function() {
    const accordionHeaders = document.querySelectorAll('.accordion-header');
    
    accordionHeaders.forEach(header => {
        header.addEventListener('click', function() {
            const content = this.nextElementSibling;
            const isActive = this.classList.contains('active');
            
            document.querySelectorAll('.accordion-header').forEach(item => {
                if (item !== header) {
                    item.classList.remove('active');
                    item.nextElementSibling.classList.remove('open');
                }
            });
            
            this.classList.toggle('active');
            content.classList.toggle('open');
        });
    });
});