document.addEventListener('DOMContentLoaded', function() {
        const mainNav = document.getElementById('mainNav');
    const scrollThreshold = 50; 
    function updateNavbar() {
        if (window.scrollY >= scrollThreshold) {
            mainNav.classList.add('navbar-scrolled', 'shadow-sm');
        } else {
            mainNav.classList.remove('navbar-scrolled', 'shadow-sm');
        }
    }
    window.addEventListener('scroll', updateNavbar);

    if (window.innerWidth > 992) {
        document.querySelectorAll('.navbar .dropdown').forEach(function(everydropdown){
            everydropdown.addEventListener('mouseover', function(e){
                let el_link = this.querySelector('a[data-bs-toggle]');
                if(el_link != null){
                    let nextEl = el_link.nextElementSibling;
                    el_link.classList.add('show');
                    nextEl.classList.add('show');
                }
            });
            everydropdown.addEventListener('mouseleave', function(e){
                let el_link = this.querySelector('a[data-bs-toggle]');
                if(el_link != null){
                    let nextEl = el_link.nextElementSibling;
                    el_link.classList.remove('show');
                    nextEl.classList.remove('show');
                }
            })
        });
        document.addEventListener('DOMContentLoaded', function() {
            const goToTopBtn = document.getElementById('goToTopBtn');
            const scrollThreshold = 300;

            function checkScroll() {
                if (window.scrollY >= scrollThreshold) {
                    goToTopBtn.classList.add('show');
                } else {
                    goToTopBtn.classList.remove('show');
                }
            }

            window.addEventListener('scroll', checkScroll);

            goToTopBtn.addEventListener('click', function(e) {
                e.preventDefault();
                window.scrollTo({
                    top: 0,
                    behavior: 'smooth' 
                });
            });
            
            checkScroll();
        });

        document.addEventListener('DOMContentLoaded', function() {
                window.addEventListener('load', function() {
                    const preloader = document.getElementById('preloader');
                    if (preloader) {
                        preloader.classList.add('hidden');
                        setTimeout(function() {
                            preloader.style.display = 'none';
                        }, 500);
                    }
                });
            });

            document.addEventListener('DOMContentLoaded', function() {
                const infographicModal = document.getElementById('infographicModal');
                if (infographicModal) {
                    infographicModal.addEventListener('show.bs.modal', function (event) {
                        const button = event.relatedTarget; 
                        const imgSrc = button.getAttribute('data-img-src');
                        const imgTitle = button.getAttribute('data-img-alt');
                        const modalImage = infographicModal.querySelector('#fullInfographicImage');
                        const modalTitle = infographicModal.querySelector('#modalImageTitle');
                        
                        modalImage.src = imgSrc;
                        modalTitle.textContent = imgTitle;
                    });
                }
            });
        }

        window.onscroll = function() {
                if (document.body.scrollTop > 20 || document.documentElement.scrollTop > 20) {
                    document.getElementById("goToTopBtn").style.display = "block";
                } else {
                    document.getElementById("goToTopBtn").style.display = "none";
                }
            };

        const searchToggleBtn = document.getElementById('searchToggle');
        const searchCloseBtn = document.getElementById('searchClose');
        const searchContainer = document.getElementById('searchContainer');
        const nav = document.getElementById('mainNav'); 

        function toggleSearchOverlay() {
            if (searchContainer.classList.contains('active')) {
                searchContainer.classList.remove('active');
                const searchInput = searchContainer.querySelector('input[type="search"]');
                if (searchInput) {
                    searchInput.blur();
                }
                nav.classList.remove('hidden-nav-border');
                document.body.style.overflow = ''; 
            } else {
                // Buka
                searchContainer.classList.add('active');
                setTimeout(() => {
                    const searchInput = searchContainer.querySelector('input[type="search"]');
                    if (searchInput) {
                        searchInput.focus();
                    }
                }, 450); 
                nav.classList.add('hidden-nav-border');
                document.body.style.overflow = 'hidden'; 
            }
        }

        if (searchToggleBtn) {
            searchToggleBtn.addEventListener('click', toggleSearchOverlay);
        }

        if (searchCloseBtn) {
            searchCloseBtn.addEventListener('click', toggleSearchOverlay);
        }
        
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Escape' && searchContainer.classList.contains('active')) {
                toggleSearchOverlay();
            }
        });

        const infoModal = document.getElementById('infographicModal');
                if (infoModal) {
                    infoModal.addEventListener('show.bs.modal', event => {
                        const button = event.relatedTarget;
                        const imgSrc = button.getAttribute('data-img-src');
                        const imgAlt = button.getAttribute('data-img-alt');
                        
                        const modalTitle = infoModal.querySelector('.modal-title');
                        const modalImg = infoModal.querySelector('#fullInfographicImage');
                        
                        modalTitle.textContent = imgAlt;
                        modalImg.src = imgSrc;
                        modalImg.alt = imgAlt;
                    });
                }

    });