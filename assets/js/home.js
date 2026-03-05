document.addEventListener('DOMContentLoaded', function() {
    initCountdownTimers();

    initTestimonialSlider();

    initProductCardInteractions();

    initTestimonialInteractions();

    initButtonInteractions();

    initFomoBanner();

    initViewingIndicators();
});

function initCountdownTimers() {
    const countdowns = document.querySelectorAll('.countdown');

    countdowns.forEach(countdown => {
        const hoursElement = countdown.querySelector('.countdown-item:nth-child(1) span:first-child');
        const minutesElement = countdown.querySelector('.countdown-item:nth-child(2) span:first-child');
        const secondsElement = countdown.querySelector('.countdown-item:nth-child(3) span:first-child');

        if (hoursElement && minutesElement && secondsElement) {
            let hours = parseInt(hoursElement.textContent);
            let minutes = parseInt(minutesElement.textContent);
            let seconds = parseInt(secondsElement.textContent);

            hoursElement.dataset.initial = hours;
            minutesElement.dataset.initial = minutes;
            secondsElement.dataset.initial = seconds;

            const timer = setInterval(function() {
                seconds--;

                if (seconds < 0) {
                    seconds = 59;
                    minutes--;

                    if (minutes < 0) {
                        minutes = 59;
                        hours--;

                        if (hours < 0) {
                            hours = parseInt(hoursElement.dataset.initial);
                            minutes = parseInt(minutesElement.dataset.initial);
                            seconds = parseInt(secondsElement.dataset.initial);
                        }
                    }
                }

                hoursElement.textContent = hours.toString().padStart(2, '0');
                minutesElement.textContent = minutes.toString().padStart(2, '0');
                secondsElement.textContent = seconds.toString().padStart(2, '0');
            }, 1000);
        }
    });
}

function initTestimonialSlider() {
    const slider = document.querySelector('.testimonial-slider');
    if (!slider) {
        console.log('No slider found');
        return;
    }

    const sliderContainer = slider.querySelector('.slider-container');
    if (!sliderContainer) {
        console.log('No slider container found');
        return;
    }
    
    const slides = sliderContainer.querySelectorAll('.testimonial-slide');
    const indicatorsContainer = slider.querySelector('.slider-indicators');
    const prevBtn = slider.querySelector('.slider-arrow.prev');
    const nextBtn = slider.querySelector('.slider-arrow.next');
    
    console.log('Found slides:', slides.length);
    console.log('Indicators container:', indicatorsContainer);
    console.log('Prev button:', prevBtn);
    console.log('Next button:', nextBtn);
    
    if (slides.length === 0) {
        console.log('No slides found');
        return;
    }
    
    let currentIndex = 0;
    let autoSlideInterval;

    if (indicatorsContainer) {
        const indicators = indicatorsContainer.querySelectorAll('.indicator');
        console.log('Found indicators:', indicators.length);
        indicators.forEach((indicator, index) => {
            console.log('Adding click listener to indicator', index);
            indicator.addEventListener('click', () => {
                console.log('Indicator clicked, index:', index);
                const slideIndex = parseInt(indicator.getAttribute('data-slide'));
                goToSlide(slideIndex);
            });
        });
    }

    showSlide(currentIndex);

    if (prevBtn) {
        prevBtn.addEventListener('click', () => {
            console.log('Previous button clicked');
            prevSlide();
        });
    }
    
    if (nextBtn) {
        nextBtn.addEventListener('click', () => {
            console.log('Next button clicked');
            nextSlide();
        });
    }

    startAutoSlide();

    slider.addEventListener('mouseenter', () => {
        console.log('Mouse entered slider');
        stopAutoSlide();
    });
    
    slider.addEventListener('mouseleave', () => {
        console.log('Mouse left slider');
        startAutoSlide();
    });
    
    function startAutoSlide() {
        stopAutoSlide();
        console.log('Starting auto slide');
        autoSlideInterval = setInterval(() => {
            nextSlide();
        }, 5000);
    }
    
    function stopAutoSlide() {
        if (autoSlideInterval) {
            console.log('Stopping auto slide');
            clearInterval(autoSlideInterval);
            autoSlideInterval = null;
        }
    }
    
    function showSlide(index) {
        console.log('Showing slide:', index);
        slides.forEach((slide, i) => {
            slide.classList.toggle('active', i === index);
        });
        
        if (indicatorsContainer) {
            const indicators = indicatorsContainer.querySelectorAll('.indicator');
            indicators.forEach((indicator, i) => {
                indicator.classList.toggle('active', i === index);
            });
        }
        
        currentIndex = index;
    }
    
    function goToSlide(index) {
        console.log('Going to slide:', index);
        stopAutoSlide();
        showSlide(index);
        startAutoSlide();
    }
    
    function nextSlide() {
        console.log('Next slide');
        currentIndex = (currentIndex + 1) % slides.length;
        showSlide(currentIndex);
    }
    
    function prevSlide() {
        console.log('Previous slide');
        currentIndex = (currentIndex - 1 + slides.length) % slides.length;
        showSlide(currentIndex);
    }
}

function initProductCardInteractions() {
    const productCards = document.querySelectorAll('.product-card');
    
    productCards.forEach(card => {
        const hotTag = card.querySelector('.hot-tag');
        if (hotTag) {
            setInterval(() => {
                hotTag.style.transform = 'scale(1.1)';
                setTimeout(() => {
                    hotTag.style.transform = 'scale(1)';
                }, 300);
            }, 2000);
        }

        const addToCartBtn = card.querySelector('.btn-secondary');
        if (addToCartBtn) {
            const originalTransform = addToCartBtn.style.transform || '';
            const originalBoxShadow = addToCartBtn.style.boxShadow || '';
            
            addToCartBtn.addEventListener('mouseenter', function() {
                this.style.transform = 'translateY(-3px)';
                this.style.boxShadow = '0 10px 20px rgba(0, 0, 0, 0.15)';
            });
            
            addToCartBtn.addEventListener('mouseleave', function() {
                this.style.transform = originalTransform;
                this.style.boxShadow = originalBoxShadow;
            });
            
            addToCartBtn.addEventListener('mousedown', function() {
                this.style.transform = 'translateY(1px)';
            });
            
            addToCartBtn.addEventListener('mouseup', function() {
                this.style.transform = 'translateY(-3px)';
            });
        }
    });
}

function initTestimonialInteractions() {
    const testimonials = document.querySelectorAll('.testimonial');
    
    testimonials.forEach(testimonial => {
        const originalTransform = testimonial.style.transform || '';
        const originalBoxShadow = testimonial.style.boxShadow || '';
        
        testimonial.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
            this.style.boxShadow = '0 12px 24px rgba(0, 0, 0, 0.15)';
        });
        
        testimonial.addEventListener('mouseleave', function() {
            this.style.transform = originalTransform;
            this.style.boxShadow = originalBoxShadow;
        });
    });
}

function initButtonInteractions() {
    const promoButtons = document.querySelectorAll('.btn-promo');
    
    promoButtons.forEach(button => {
        const originalTransform = button.style.transform || '';
        const originalBoxShadow = button.style.boxShadow || '';
        
        button.addEventListener('mouseenter', function() {
            this.style.animation = 'none';
            this.style.transform = 'translateY(-3px)';
            this.style.boxShadow = '0 10px 20px rgba(0, 0, 0, 0.2)';
        });
        
        button.addEventListener('mouseleave', function() {
            this.style.animation = 'pulse 2s infinite';
            this.style.transform = originalTransform;
            this.style.boxShadow = originalBoxShadow;
        });
    });
}

function initFomoBanner() {
    const fomoBanner = document.querySelector('.fomo-banner');
    if (!fomoBanner) return;
    
    const countElement = document.getElementById('viewing-count');
    if (!countElement) return;

    setInterval(() => {
        const userCount = Math.floor(Math.random() * 15) + 8;
        countElement.textContent = userCount;
    }, 5000);
}

function initViewingIndicators() {
    const viewingIndicators = document.querySelectorAll('.viewing-indicator .viewing-count');
    
    viewingIndicators.forEach(indicator => {
        let count = parseInt(indicator.textContent);

        setInterval(() => {
            const change = Math.floor(Math.random() * 3) + 1;
            const direction = Math.random() > 0.5 ? 1 : -1;
            
            count += change * direction;

            if (count < 3) count = 3;
            if (count > 25) count = 25;
            
            indicator.textContent = count;
        }, 8000);
    });
}