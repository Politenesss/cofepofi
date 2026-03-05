document.addEventListener('DOMContentLoaded', function() {
    const burgerMenu = document.querySelector('.burger-menu');
    const nav = document.querySelector('.nav_pages');
    const headerButtons = document.querySelector('.header_buttons');

    if (!burgerMenu || !nav) return;

    let mobileButtons = null;
    function createMobileButtons() {
        if (window.innerWidth > 649) {
            return null;
        }
        
        if (headerButtons) {
            const container = document.createElement('div');
            container.classList.add('mobile-buttons');
            
            const allButtons = headerButtons.querySelectorAll('.btn');
            allButtons.forEach(button => {
                const textLink = document.createElement('a');
                textLink.className = button.className;
                textLink.href = button.href || '#';
                
                if (button.hasAttribute('aria-label')) {
                    textLink.setAttribute('aria-label', button.getAttribute('aria-label'));
                }
                
                if (button.hasAttribute('style')) {
                    textLink.setAttribute('style', button.getAttribute('style'));
                }
                
                if (button.hasAttribute('aria-label')) {
                    textLink.textContent = button.getAttribute('aria-label');
                } else {
                    const textContent = button.textContent || button.innerText || '';
                    textLink.textContent = textContent.trim();
                }
                
                container.appendChild(textLink);
            });
            
            return container;
        }
        return null;
    }

    mobileButtons = createMobileButtons();

    burgerMenu.addEventListener('click', function() {
        burgerMenu.classList.toggle('active');
        nav.classList.toggle('active');
        document.body.classList.toggle('menu-open', nav.classList.contains('active'));
        const expanded = nav.classList.contains('active');
        burgerMenu.setAttribute('aria-expanded', expanded ? 'true' : 'false');

        if (nav.classList.contains('active')) {
            if (window.innerWidth <= 649) {
                mobileButtons = createMobileButtons();
                if (mobileButtons && !nav.querySelector('.mobile-buttons') && mobileButtons.children.length > 0) {
                    nav.appendChild(mobileButtons);
                }
            }
        } else {
            const existingButtons = nav.querySelector('.mobile-buttons');
            if (existingButtons) {
                existingButtons.remove();
            }
        }
    });

    const navLinks = document.querySelectorAll('.nav_pages a');
    navLinks.forEach(link => {
        link.addEventListener('click', () => {
            burgerMenu.classList.remove('active');
            nav.classList.remove('active');
            document.body.classList.remove('menu-open');
            burgerMenu.setAttribute('aria-expanded', 'false');
            const existingButtons = nav.querySelector('.mobile-buttons');
            if (existingButtons) {
                existingButtons.remove();
            }
        });
    });

    document.addEventListener('click', function(event) {
        if (nav.classList.contains('active') && 
            !nav.contains(event.target) && 
            !burgerMenu.contains(event.target)) {
            burgerMenu.classList.remove('active');
            nav.classList.remove('active');
            document.body.classList.remove('menu-open');
            burgerMenu.setAttribute('aria-expanded', 'false');

            const existingButtons = nav.querySelector('.mobile-buttons');
            if (existingButtons) {
                existingButtons.remove();
            }
        }
    });

    const isActive = nav.classList.contains('active');
    burgerMenu.setAttribute('aria-expanded', isActive ? 'true' : 'false');

    window.addEventListener('resize', function() {
        if (nav.classList.contains('active')) {
            const existingButtons = nav.querySelector('.mobile-buttons');
            if (existingButtons) {
                if (window.innerWidth > 649) {
                    existingButtons.remove();
                }
            } else if (window.innerWidth <= 649) {
                mobileButtons = createMobileButtons();
                if (mobileButtons && mobileButtons.children.length > 0) {
                    nav.appendChild(mobileButtons);
                }
            }
        } else {
            const existingButtons = nav.querySelector('.mobile-buttons');
            if (existingButtons && window.innerWidth > 649) {
                existingButtons.remove();
            }
        }
    });
});