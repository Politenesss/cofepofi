// Эффект параллакса для карточек товаров
document.addEventListener('DOMContentLoaded', () => {
    const cards = document.querySelectorAll('.good');
    
    cards.forEach(card => {
        const image = card.querySelector('.cont img');
        const button = card.querySelector('button');
        const content = card.querySelector('.cont');
        
        // Устанавливаем overflow: hidden для контейнера изображения
        if (content) {
            content.style.overflow = 'hidden';
        }
        
        // Увеличиваем область нажатия кнопки
        if (button) {
            const buttonWrapper = document.createElement('div');
            buttonWrapper.style.position = 'relative';
            buttonWrapper.style.padding = '20px';
            buttonWrapper.style.margin = '-20px';
            buttonWrapper.style.cursor = 'pointer';
            button.parentNode.insertBefore(buttonWrapper, button);
            buttonWrapper.appendChild(button);
        }

        card.addEventListener('mousemove', (e) => {
            const rect = card.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            
            // Вычисляем угол наклона карточки
            const centerX = rect.width / 2;
            const centerY = rect.height / 2;
            const angleX = (y - centerY) / 20;
            const angleY = (centerX - x) / 20;
            
            // Применяем 3D-трансформацию к контенту карточки
            if (content) {
                content.style.transform = `perspective(1000px) rotateX(${angleX}deg) rotateY(${angleY}deg) scale3d(1.05, 1.05, 1.05)`;
            }
            
            // Эффект параллакса для изображения с ограничением и уменьшением
            if (image) {
                const moveX = (x - centerX) / 30;
                const moveY = (y - centerY) / 30;
                // Добавляем scale для уменьшения изображения
                image.style.transform = `translateX(${moveX}px) translateY(${moveY}px) scale(0.8)`;
            }
        });
        
        // Возвращаем карточку в исходное положение
        card.addEventListener('mouseleave', () => {
            if (content) {
                content.style.transform = 'perspective(1000px) rotateX(0) rotateY(0) scale3d(1, 1, 1)';
            }
            if (image) {
                image.style.transform = 'translateX(0) translateY(0) scale(1)';
            }
        });
    });

    // Эффект появления элементов при скролле
    const observerOptions = {
        threshold: 0.1,
        rootMargin: '0px 0px -50px 0px'
    };

    const observer = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
                observer.unobserve(entry.target);
            }
        });
    }, observerOptions);

    // Добавляем классы для анимации
    document.querySelectorAll('.good, .adv, .pers, .q_block').forEach(el => {
        el.classList.add('fade-in');
        observer.observe(el);
    });
});

document.addEventListener('DOMContentLoaded', function() {
    const productCards = document.querySelectorAll('.product-card');
    
    productCards.forEach(card => {
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
            this.style.boxShadow = '0 10px 20px rgba(0, 0, 0, 0.15)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
            this.style.boxShadow = '0 4px 12px rgba(0, 0, 0, 0.1)';
        });
    });

    const formControls = document.querySelectorAll('.form-control');
    
    formControls.forEach(control => {
        control.addEventListener('focus', function() {
            this.style.borderColor = '#007BFF';
            this.style.boxShadow = '0 0 0 3px rgba(0, 123, 255, 0.25)';
        });
        
        control.addEventListener('blur', function() {
            this.style.borderColor = '#ddd';
            this.style.boxShadow = 'none';
        });
    });

    const buttons = document.querySelectorAll('.btn');
    
    buttons.forEach(button => {
        button.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-2px)';
        });
        
        button.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
    });
});
