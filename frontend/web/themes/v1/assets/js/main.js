// Barcha kodlar DOM yuklangach ishlasin
// Bitta global DOMContentLoaded ichida hammasini boshqaramiz

document.addEventListener('DOMContentLoaded', () => {
    // Sticky header
    const header = document.getElementById("myHeader");
    if (header) {
        const sticky = header.offsetTop;
        window.addEventListener('scroll', function () {
            if (window.pageYOffset > sticky) {
                header.classList.add("sticky");
            } else {
                header.classList.remove("sticky");
            }
        });
    }

    // Menu toggle
    const menu = document.querySelector('#menu-icon');
    const navbar = document.querySelector('.navbar-nav');
    const menuLinks = document.querySelectorAll('.nav-item');
    // Add your menu toggle logic here if needed

    // Accordion toggle
    const accordionItems = document.querySelectorAll('.value__accordion-item');
    accordionItems.forEach((item) => {
        const accordionHeader = item.querySelector('.value__accordion-header');
        if (accordionHeader) {
            accordionHeader.addEventListener('click', () => {
                const openItem = document.querySelector('.accordion-open');
                toggleItem(item);
                if (openItem && openItem !== item) {
                    toggleItem(openItem);
                }
            });
        }
    });

    // Active button switching
    const buttons = document.querySelectorAll('.btn-option');
    buttons.forEach(button => {
        button.addEventListener('click', () => {
            buttons.forEach(btn => btn.classList.remove('active'));
            button.classList.add('active');
        });
    });

    // Input navigation
    const passportSeriesInput = document.querySelector('.form-aag');
    const passportNumberInput = document.querySelector('.pasport-namber:not(#car-number)');
    if (passportSeriesInput && passportNumberInput) {
        passportSeriesInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                passportNumberInput.focus();
            }
        });

        passportNumberInput.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
            }
        });
    }

    // First word styling
    const headers = document.querySelectorAll('.header-title.description');
    headers.forEach(el => {
        const text = el.textContent.trim();
        const words = text.split(' ');
        if (words.length > 0) {
            words[0] = `<span class="first-word">${words[0]}</span>`;
            el.innerHTML = words.join(' ');
        }
    });

    // Carousel drag/touch control
    const carousel = document.querySelector('#carouselExampleSlidesOnly');
    let startX = 0;
    let touchStartX = 0;

    if (carousel) {
        // Mouse
        carousel.addEventListener('mousedown', (e) => {
            startX = e.clientX;
            carousel.classList.add('dragging');
        });

        carousel.addEventListener('mouseup', (e) => {
            const endX = e.clientX;
            const diff = startX - endX;
            carousel.classList.remove('dragging');

            if (Math.abs(diff) > 50) {
                const bsCarousel = bootstrap.Carousel.getInstance(carousel);
                diff > 0 ? bsCarousel.next() : bsCarousel.prev();
            }
        });

        carousel.addEventListener('mouseleave', () => {
            carousel.classList.remove('dragging');
        });

        document.addEventListener('mouseup', () => {
            carousel.classList.remove('dragging');
        });

        // Touch
        carousel.addEventListener('touchstart', (e) => {
            touchStartX = e.touches[0].clientX;
            carousel.classList.add('dragging');
        });

        carousel.addEventListener('touchend', (e) => {
            const touchEndX = e.changedTouches[0].clientX;
            const diff = touchStartX - touchEndX;
            carousel.classList.remove('dragging');

            if (Math.abs(diff) > 50) {
                const bsCarousel = bootstrap.Carousel.getInstance(carousel);
                diff > 0 ? bsCarousel.next() : bsCarousel.prev();
            }
        });

        // Rasmni sudrashni o‘chirib qo‘yish
        carousel.querySelectorAll('img').forEach(img => {
            img.setAttribute('draggable', 'false');
        });
    }
});

// Accordion toggle function (tashqarida kerak)
function toggleItem(item) {
    const accordionContent = item.querySelector('.value__accordion-content');
    if (!accordionContent) return;

    if (item.classList.contains('accordion-open')) {
        accordionContent.removeAttribute('style');
        item.classList.remove('accordion-open');
    } else {
        accordionContent.style.height = accordionContent.scrollHeight + 'px';
        item.classList.add('accordion-open');
    }
}