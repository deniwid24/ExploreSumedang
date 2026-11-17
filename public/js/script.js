document.addEventListener('DOMContentLoaded', function () {

    // =====================================
    // 1. MOBILE NAVIGATION
    // =====================================

    const menuToggle = document.getElementById('menuToggle');
    const navMenu = document.getElementById('navMenu');
    const navLinks = document.querySelectorAll('.nav-link');

    if (menuToggle && navMenu) {
        menuToggle.addEventListener('click', function () {
            navMenu.classList.toggle('open');
        });

        navLinks.forEach(function (link) {
            link.addEventListener('click', function () {
                navMenu.classList.remove('open');
            });
        });
    }


    // =====================================
    // 2. PROJECT FILTER
    // =====================================

    const filterButtons = document.querySelectorAll('.filter-btn');
    const projectCards = document.querySelectorAll('.project-card');

    filterButtons.forEach(function (button) {
        button.addEventListener('click', function () {

            // Hapus status aktif dari semua tombol
            filterButtons.forEach(function (btn) {
                btn.classList.remove('active');
            });

            // Aktifkan tombol yang dipilih
            button.classList.add('active');

            const selectedCategory = button.dataset.filter;

            projectCards.forEach(function (card) {
                const category = card.dataset.category;

                if (
                    selectedCategory === 'all' ||
                    category === selectedCategory
                ) {
                    card.classList.remove('hidden');
                } else {
                    card.classList.add('hidden');
                }
            });
        });
    });


    // =====================================
    // 3. SCROLL REVEAL ANIMATION
    // =====================================

    const revealElements = document.querySelectorAll('.reveal');

    if ('IntersectionObserver' in window) {

        const observer = new IntersectionObserver(function (entries) {

            entries.forEach(function (entry) {

                if (entry.isIntersecting) {
                    entry.target.classList.add('show');
                    observer.unobserve(entry.target);
                }

            });

        }, {
            threshold: 0.12
        });

        revealElements.forEach(function (element) {
            observer.observe(element);
        });

    } else {
        revealElements.forEach(function (element) {
            element.classList.add('show');
        });
    }


    // =====================================
    // 4. ACTIVE NAVIGATION ON SCROLL
    // =====================================

    const sections = document.querySelectorAll('main section[id]');

    function updateActiveNavigation() {

        let currentSection = '';

        sections.forEach(function (section) {

            const sectionTop = section.offsetTop - 150;
            const sectionBottom = sectionTop + section.offsetHeight;

            if (
                window.scrollY >= sectionTop &&
                window.scrollY < sectionBottom
            ) {
                currentSection = section.id;
            }

        });

        navLinks.forEach(function (link) {

            link.classList.remove('active');

            if (link.getAttribute('href') === '#' + currentSection) {
                link.classList.add('active');
            }

        });
    }

    window.addEventListener('scroll', updateActiveNavigation);
    updateActiveNavigation();


    // =====================================
    // 5. AUTOMATIC FOOTER YEAR
    // =====================================

    const currentYear = document.getElementById('currentYear');

    if (currentYear) {
        currentYear.textContent = new Date().getFullYear();
    }


    // =====================================
    // 6. CLOSE MENU WHEN CLICKING OUTSIDE
    // =====================================

    document.addEventListener('click', function (event) {

        if (
            navMenu &&
            menuToggle &&
            !navMenu.contains(event.target) &&
            !menuToggle.contains(event.target)
        ) {
            navMenu.classList.remove('open');
        }

    });

});