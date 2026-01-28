document.addEventListener('DOMContentLoaded', function() {
    const form = document.getElementById('forgotPasswordForm');
    if (!form) return;

    const steps = form.querySelectorAll('.form-step');
    const nextButtons = form.querySelectorAll('.btn-next');
    const prevButtons = form.querySelectorAll('.btn-prev');
    const userRole = document.getElementById('userRole').value;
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
                const idInput = document.getElementById('id_pengguna');
                if (idInput.value.trim() === '') {
                    alert('Sila masukkan ID anda.');
                    return;
                }
                
                if (userRole !== 'pengguna') {
                    document.getElementById('userEmailDisplay').textContent = idInput.value;
                }
            }
            
            if (currentStep === 0 && userRole !== 'pengguna') {
                currentStep = 1; 
                showStep(currentStep);
            } 
            else if (currentStep < steps.length - 1) {
                if(button.type !== 'submit') {
                    currentStep++;
                    showStep(currentStep);
                }
            }
        });
    });
    
    prevButtons.forEach(button => {
        button.addEventListener('click', function() {
            if (currentStep === 1 && userRole !== 'pengguna') {
                currentStep = 0;
                showStep(currentStep);
            }
            else if (currentStep > 0) {
                currentStep--;
                showStep(currentStep);
            }
        });
    });

    showStep(currentStep);
    
});