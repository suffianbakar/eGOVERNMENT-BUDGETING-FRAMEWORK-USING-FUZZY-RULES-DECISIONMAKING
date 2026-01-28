<style>
    #preloader {
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        z-index: 9999; /* Ensure height high than nav*/
        background-color: #ffffff; /* background */
        display: flex;
        justify-content: center;
        align-items: center;
        transition: opacity 0.5s ease-out; /* fade out animate*/
    }

    #preloader.hidden {
        opacity: 0;
        pointer-events: none; 
    }
</style>

<div id="preloader">
    <div class="text-center preloader-content d-flex flex-column align-items-center">
        <img src="../../assets/image/logo/logo_persekutuan.gif" alt="Loading..." style="height:60px; margin-bottom: 20px;">
        
        <div class="spinner-border text-primary" role="status" style="width: 3rem; height: 3rem;">
            <span class="visually-hidden">Loading...</span>
        </div>
    </div>
</div>

<script>
    window.addEventListener('load', function() {
        const preloader = document.getElementById('preloader');
        
        if (preloader) {
            preloader.classList.add('hidden');
            setTimeout(function() {
                preloader.style.display = 'none';
            }, 500); 
        }
    });
</script>