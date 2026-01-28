document.addEventListener('DOMContentLoaded', function() {
            const loginForm = document.getElementById('penggunaLoginForm');
            if (loginForm) {
                const steps = loginForm.querySelectorAll('.form-step');
                const nextButtons = loginForm.querySelectorAll('.btn-next');
                const prevButtons = loginForm.querySelectorAll('.btn-prev');
                let currentStep = 0;

                function showStep(stepIndex) {
                    steps.forEach(step => step.classList.remove('active'));
                    if (steps[stepIndex]) {
                        steps[stepIndex].classList.add('active');
                    }
                }

                nextButtons.forEach(button => {
                    button.addEventListener('click', function() {
                        if (currentStep === 0) {
                            const icInput = document.getElementById('noKadPengenalan');
                            if (icInput.value.trim() === '') {
                                alert('Sila masukkan No. Kad Pengenalan anda.');
                                icInput.focus();
                                return; 
                            }
                            
                            document.getElementById('displayIC').value = icInput.value;
                            document.getElementById('displayIC_final').value = icInput.value;
                        }
                        
                        if (currentStep < steps.length - 1) {
                            currentStep++;
                            showStep(currentStep);
                        }
                    });
                });
                
                prevButtons.forEach(button => {
                    button.addEventListener('click', function() {
                        if (currentStep > 0) {
                            currentStep--;
                            showStep(currentStep);
                        }
                    });
                });

                showStep(currentStep); 
                
            }
        });