const mainImage = document.getElementById("mainImage");
const imageFrame = document.getElementById("imageFrame");
const zoomInBtn = document.getElementById("zoomInBtn");
const rotateBtn = document.getElementById("rotateBtn");
const fullscreenImageBtn = document.getElementById("fullscreenImageBtn");
const slideshowBtn = document.getElementById("slideshowBtn");
let imageScale = 1;
let imageRotation = 0;
let slideshowTimer = null;

function releaseImageRequest(){
    if(mainImage){
        mainImage.removeAttribute("src");
    }
}

function applyImageTransform(){
    if(mainImage){
        mainImage.style.transform = `scale(${imageScale}) rotate(${imageRotation}deg)`;
    }
}

if(zoomInBtn){
    zoomInBtn.addEventListener("click", function(){
        imageScale = imageScale >= 2 ? 1 : imageScale + 0.25;
        applyImageTransform();
    });
}

if(rotateBtn){
    rotateBtn.addEventListener("click", function(){
        imageRotation = (imageRotation + 90) % 360;
        applyImageTransform();
    });
}

if(fullscreenImageBtn && imageFrame){
    fullscreenImageBtn.addEventListener("click", function(){
        if(document.fullscreenElement){
            document.exitFullscreen();
        }else{
            imageFrame.requestFullscreen();
        }
    });
}

function stopSlideshow(){
    if(slideshowTimer) clearTimeout(slideshowTimer);
    slideshowTimer = null;
    sessionStorage.removeItem("homeServerSlideshow");
    if(slideshowBtn){
        slideshowBtn.classList.remove("active");
        slideshowBtn.innerHTML = '<i class="bi bi-play-fill"></i>Slideshow';
    }
}

function startSlideshow(){
    if(!window.HOME_SERVER_NEXT_IMAGE){
        stopSlideshow();
        return;
    }
    sessionStorage.setItem("homeServerSlideshow", "1");
    slideshowBtn.classList.add("active");
    slideshowBtn.innerHTML = '<i class="bi bi-pause-fill"></i>Stop slideshow';
    slideshowTimer = setTimeout(function(){
        window.location.href = window.HOME_SERVER_NEXT_IMAGE;
    }, 5000);
}

if(slideshowBtn){
    slideshowBtn.disabled = !window.HOME_SERVER_NEXT_IMAGE;
    if(sessionStorage.getItem("homeServerSlideshow") === "1") startSlideshow();
    slideshowBtn.addEventListener("click", function(){
        if(slideshowTimer) stopSlideshow();
        else startSlideshow();
    });
}

window.addEventListener("pagehide", releaseImageRequest);
window.addEventListener("beforeunload", releaseImageRequest);

document.addEventListener("click", function(event){
    const link = event.target.closest("a[href]");

    if(link){
        stopSlideshow();
        releaseImageRequest();
    }
}, true);
