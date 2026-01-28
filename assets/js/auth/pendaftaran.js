$(document).ready(function() {
    let currentStep = 1;
    let applicantData = {
        id: null,
        ic: null,
        name: null
    };

    $('#btn-request-otp').click(function(e) {
        e.preventDefault();
        var ic = $('#noKadPengenalan').val().trim();
        var email = $('#emel').val().trim();

        if (ic === '' || email === '') {
            alert("Sila isi No. Kad Pengenalan dan Emel.");
            return;
        }

        var btn = $(this);
        var originalText = btn.text();
        btn.prop('disabled', true).text('Sedang Memproses...');

        $.ajax({
            url: 'emel-pengesahan.php', 
            type: 'POST',
            data: { 
                action: 'hantar_otp', 
                ic_num: ic, 
                email: email 
            },
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success' || response.status === 'available') {
                    console.log("DEBUG OTP:", response.debug_otp); 
                    
                    applicantData.ic = ic;
                    applicantData.name = response.applicant_name || "Pemohon";

                    $('#otp-container').removeClass('d-none');
                    $('#btn-request-otp').addClass('d-none');
                    $('#btn-verify-otp').removeClass('d-none');
                    
                    alert(response.message);
                } else if (response.status === 'exists') {
                    alert(response.message);
                    btn.prop('disabled', false).text(originalText);
                } else {
                    alert("Ralat: " + response.message);
                    btn.prop('disabled', false).text(originalText);
                }
            },
            error: function() {
                alert("Ralat sistem. Sila cuba lagi.");
                btn.prop('disabled', false).text(originalText);
            }
        });
    });

    $('#btn-verify-otp').click(function(e) {
        e.preventDefault();
        var otp = $('#inputOTP').val().trim();

        if (otp.length < 6) {
            alert("Sila masukkan 6 digit OTP.");
            return;
        }

        $.ajax({
            url: 'emel-pengesahan.php',
            type: 'POST',
            data: { 
                action: 'semak_otp', 
                otp_input: otp 
            },
            dataType: 'json',
            success: function(response) {
                if (response.status === 'success') {
                    alert("Pengesahan Berjaya! Hello " + applicantData.name);
                    
                    applicantData.id = response.applicant_id;

                    goToStep(2);
                } else {
                    alert(response.message);
                }
            },
            error: function() {
                alert("Ralat semasa menyemak OTP.");
            }
        });
    });

    $('.btn-next').not('#btn-request-otp, #btn-verify-otp').click(function(e) {
        e.preventDefault();

        if (currentStep === 2) {
            if ($('#frasaKeselamatan').val().trim() === '') {
                alert("Sila masukkan frasa keselamatan.");
                return;
            }
            goToStep(3);

        } else if (currentStep === 3) {
            if (validateSecurityQuestions()) {
                populateConfirmation(); 
                goToStep(4);
            }

        } else if (currentStep === 4) {
            goToStep(5);

        } else if (currentStep === 5) {
            if (validatePassword()) {
                populateFinalReview();
                goToStep(6);
            }

        } else if (currentStep === 6) {
            submitRegistration();
        }
    });

    $('.btn-prev').click(function(e) {
        e.preventDefault();
        if (currentStep > 1) {
            goToStep(currentStep - 1);
        }
    });

    // helper functions
    function goToStep(step) {
        $('.form-step').removeClass('active');
        $('#step-' + step).addClass('active');
        currentStep = step;
        window.scrollTo(0, 0); 
    }

    function validateSecurityQuestions() {
        let valid = true;
        $('select[name="soalan[]"]').each(function() {
            if ($(this).val() === "") valid = false;
        });

        $('input[name="jawapan[]"]').each(function() {
            if ($(this).val().trim() === "") valid = false;
        });

        if (!valid) alert("Sila jawab semua 5 soalan keselamatan.");
        return valid;
    }

    function populateConfirmation() {
        for (let i = 1; i <= 5; i++) {
            let q = $('select[name="soalan[]"]').eq(i-1).val();
            let a = $('input[name="jawapan[]"]').eq(i-1).val();
            
            $('#confirm-question-' + i).text("Soalan " + i + ": " + q);
            $('#confirm-answer-' + i).text("Jawapan: " + a);
        }
    }

    function validatePassword() {
        const pass = $('#kataLaluan').val();
        const confirm = $('#pengesahanKataLaluan').val();

        if (pass.length < 8) {
            alert("Kata laluan mesti sekurang-kurangnya 8 aksara.");
            return false;
        }
        if (pass !== confirm) {
            alert("Kata laluan tidak sepadan.");
            return false;
        }
        return true;
    }

    function populateFinalReview() {
        $('#final-ic').text(applicantData.ic);
        $('#final-nama').text(applicantData.name || "Pemohon");
        $('#final-frasa').text($('#frasaKeselamatan').val());
    }

    function submitRegistration() {
        if (!$('#pengesahanAkhir').is(':checked')) {
            alert("Sila tandakan kotak pengesahan.");
            return;
        }

        let securityQuestions = [];
        for (let i = 0; i < 5; i++) {
            securityQuestions.push({
                question: $('select[name="soalan[]"]').eq(i).val(),
                answer: $('input[name="jawapan[]"]').eq(i).val()
            });
        }

        const btn = $('#step-6 .btn-next');
        const originalText = btn.text();
        btn.prop('disabled', true).text('Sedang Daftar...');

        $.ajax({
            url: 'proses-pendaftaran.php',
            type: 'POST',
            data: {
                action: 'submit_registration',
                applicant_id: applicantData.id,
                password: $('#pengesahanKataLaluan').val(),
                security_phrase: $('#frasaKeselamatan').val(),
                security_questions: JSON.stringify(securityQuestions)
            },
            dataType: 'json',
            success: function(res) {
                if (res.status === 'success') {
                    goToStep(7); 
                } else {
                    alert("Gagal mendaftar: " + res.message);
                    btn.prop('disabled', false).text(originalText);
                }
            },
            error: function(xhr) {
                console.log(xhr.responseText);
                alert("Ralat sambungan pelayan.");
                btn.prop('disabled', false).text(originalText);
            }
        });
    }
});