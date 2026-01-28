document.addEventListener('DOMContentLoaded', function() {
        const mainNav = document.getElementById('mainNav');
        const scrollThreshold = 100; 
        const navLinks = document.getElementById('navlinks');
        
        function updateNavbar() {
            if (window.scrollY >= scrollThreshold) {
                mainNav.classList.add('navbar-scrolled');
            } else {
                mainNav.classList.remove('navbar-scrolled');
            }
        }

        updateNavbar();

        window.addEventListener('scroll', updateNavbar);
    });

    document.addEventListener('DOMContentLoaded', function() {
        const dropdownElements = document.querySelectorAll('.navbar-nav .dropdown');

        dropdownElements.forEach(function(element) {
            let timeout;

            element.addEventListener('mouseenter', function() {
                clearTimeout(timeout);
                const bsDropdown = bootstrap.Dropdown.getInstance(element.querySelector('.dropdown-toggle')) || new bootstrap.Dropdown(element.querySelector('.dropdown-toggle'));
                
                if (!element.querySelector('.dropdown-menu').classList.contains('show')) {
                    bsDropdown.show();
                }
            });

            element.addEventListener('mouseleave', function() {
                timeout = setTimeout(function() {
                    const bsDropdown = bootstrap.Dropdown.getInstance(element.querySelector('.dropdown-toggle'));
                    if (bsDropdown && element.querySelector('.dropdown-menu').classList.contains('show')) {
                        bsDropdown.hide();
                    }
                }, 200);
            });
        });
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
    const navLinks = document.querySelectorAll('#faq-side-nav a');
    const contentCards = document.querySelectorAll('.content-card');

    if (navLinks.length === 0 || contentCards.length === 0) return; 
    navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            
            const targetId = this.getAttribute('data-target');
            
            navLinks.forEach(nav => nav.classList.remove('active'));
            this.classList.add('active');
            
            contentCards.forEach(card => {
                card.classList.add('d-none');
                
                if (card.id === targetId) {
                    card.classList.remove('d-none');
                }
            });
        });
    });
});


document.addEventListener('DOMContentLoaded', function() {
    
    const statusSelect = document.getElementById('status-perkahwinan-pemohon');
    const pendapatanInput = document.getElementById('pendapatan-pemohon'); 
    
    const allProgressSteps = document.querySelectorAll('.permohonan-progress-bar .step');
    const allAccordionWrappers = document.querySelectorAll('#permohonan-form .accordion');
    const tarikhKahwinWrapper = document.getElementById('tarikh-kahwin-wrapper');
    const tarikhCeraiWrapper = document.getElementById('tarikh-cerai-wrapper');
    const tarikhKematianWrapper = document.getElementById('tarikh-kematian-wrapper');
    
    const allCollapseInstances = Array.from(allAccordionWrappers).map(item => {
        const collapseEl = item.querySelector('.accordion-collapse');
        return bootstrap.Collapse.getOrCreateInstance(collapseEl, { toggle: false });
    });

    let visibleStepIndexes = [0, 4, 5];
    let currentVisibleIndex = 0;
    
    function validateStatusPerkahwinan() {
        const status = statusSelect.value;
        const invalidValues = ['', 'Sila Pilih', 'Status Kahwin Wajib Dipilih'];

        const isValid = !invalidValues.includes(status);

        statusSelect.classList.toggle('is-invalid', !isValid);
        if (!isValid) {
            statusSelect.focus();
        }
        return isValid;
    }
   
    function validatePendapatan() {
        const pendapatan = parseFloat(pendapatanInput ? pendapatanInput.value : 0);
        
        const isValid = !isNaN(pendapatan) && pendapatan > 0;
        
        if (pendapatanInput) {
            pendapatanInput.classList.toggle('is-invalid', !isValid);
        }
        
        return isValid;
    }

    function runCombinedStep1Validation() {
        const isStatusValid = validateStatusPerkahwinan();
        const isPendapatanValid = validatePendapatan();
        
        let alertMessage = "Sila semak semula jumlah pendapatan. Pendapatan mestilah melebihi 0.";
        
        if (!isStatusValid && !isPendapatanValid) {
            alertMessage = "Sila semak semula yang berikut:\n1. Status Perkahwinan Wajib Dipilih.\n2. Jumlah pendapatan mestilah melebihi 0.";
        } else if (!isStatusValid) {
            alertMessage = "Sila semak semula Status Perkahwinan. Status Perkahwinan Wajib Dipilih.";
        } else if (!isPendapatanValid) {
            alertMessage = "Sila semak semula jumlah pendapatan. Pendapatan mestilah melebihi 0.";
        } else {
            return true;
        }

        alert(alertMessage);
        
        if (!isStatusValid) {
            statusSelect.focus();
        } else if (!isPendapatanValid && pendapatanInput) {
            pendapatanInput.focus();
        }
        
        return false;
    }


    function updateVisibleFlow() {
        const status = statusSelect.value;
        switch (status) {
            case 'Kahwin': // marry
                visibleStepIndexes = [0, 1, 2, 3, 4, 5];
                break;
            case 'Cerai': // divorce
            case 'Kematian Pasangan': // spouse death
                visibleStepIndexes = [0, 2, 3, 4, 5];
                break;
            case 'Bujang': // single
            default:  // pls choose
                visibleStepIndexes = [0, 4, 5];
                break;
        }

        allProgressSteps.forEach((step, index) => {
            step.classList.toggle('d-none', !visibleStepIndexes.includes(index));
        });

        currentVisibleIndex = 0;
        showVisibleStep(currentVisibleIndex);
    }
    
    function updateTarikhFields() {
        const status = statusSelect.value;
        if(tarikhKahwinWrapper) tarikhKahwinWrapper.classList.add('d-none');
        if(tarikhCeraiWrapper) tarikhCeraiWrapper.classList.add('d-none');
        if(tarikhKematianWrapper) tarikhKematianWrapper.classList.add('d-none');
        
        switch (status) {
            case 'Kahwin':
                if(tarikhKahwinWrapper) tarikhKahwinWrapper.classList.remove('d-none');
                alert("Sila muat naik dokumen sijil perkahwinan ATAU sila kemukakan sijil perkahwinan asal dan salinan ke Pejabat HASiL berhampiran selewat-lewatnya 7 hari selepas permohonan dibuat bagi tujuan pemprosesan permohonan.\n\nAbaikan jika telah muat naik dokumen sijil perkahwinan.");
                break;
            case 'Cerai':
                if(tarikhCeraiWrapper) tarikhCeraiWrapper.classList.remove('d-none');
                alert("Sila muat naik dokumen sijil cerai ATAU sila kemukakan sijil cerai asal dan salinan ke Pejabat HASiL berhampiran selewat-lewatnya 7 hari selepas permohonan dibuat bagi tujuan pemprosesan permohonan.\n\nAbaikan jika telah muat naik dokumen sijil cerai.");
                break;
            case 'Kematian Pasangan':
                if(tarikhKematianWrapper) tarikhKematianWrapper.classList.remove('d-none');
                alert("Sila muat naik dokumen sijil kematian ATAU sila kemukakan sijil kematian asal dan salinan ke Pejabat HASiL berhampiran selewat-lewatnya 7 hari selepas permohonan dibuat bagi tujuan pemprosesan permohonan.\n\nAbaikan jika telah muat naik dokumen sijil kematian.");
                break;
        }

        allProgressSteps.forEach((step, index) => {
            step.classList.toggle('d-none', !visibleStepIndexes.includes(index));
        });

        currentVisibleIndex = 0;
        showVisibleStep(currentVisibleIndex);
    }
    
    function showVisibleStep(visibleIndex) {
        if (visibleIndex < 0 || visibleIndex >= visibleStepIndexes.length) {
            return;
        }
        
        currentVisibleIndex = visibleIndex;
        const actualStepIndexToShow = visibleStepIndexes[currentVisibleIndex]; 

        allAccordionWrappers.forEach((wrapper, index) => {
            wrapper.classList.toggle('d-none', index !== actualStepIndexToShow);
        });

        if (allCollapseInstances[actualStepIndexToShow]) {
            allCollapseInstances[actualStepIndexToShow].show();
        }

        allProgressSteps.forEach((step, index) => {
            const stepIsVisible = visibleStepIndexes.includes(index);
            let shouldBeActive = false;

            if (stepIsVisible) {
                const indexInVisibleArray = visibleStepIndexes.indexOf(index);
                if (indexInVisibleArray <= currentVisibleIndex) {
                    shouldBeActive = true;
                }
            }
            step.classList.toggle('active', shouldBeActive);
        });
    }

    document.querySelectorAll('.btn-next').forEach(btn => {
        btn.addEventListener('click', function() {
            const actualStepIndex = visibleStepIndexes[currentVisibleIndex];
            
            if (actualStepIndex === 0) { 
                if (!runCombinedStep1Validation()) {
                    return;
                }
            }
            
            showVisibleStep(currentVisibleIndex + 1);
        });
    });

    document.querySelectorAll('.btn-prev').forEach(btn => {
        btn.addEventListener('click', function() {
            showVisibleStep(currentVisibleIndex - 1);
        });
    });

    statusSelect.addEventListener('change', function() {
        updateVisibleFlow();
        updateTarikhFields();
        validateStatusPerkahwinan(); 
    });
    
    if (pendapatanInput) {
        pendapatanInput.addEventListener('input', function() {
            validatePendapatan();
        });
    }

    updateVisibleFlow();
    updateTarikhFields();

});


