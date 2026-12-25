const playerVideo = document.getElementById("videoPlayer");
const theaterModeBtn = document.getElementById("theaterModeBtn");
const playbackSpeed = document.getElementById("playbackSpeed");

function releasePlayerStream(){
    if(!playerVideo)
        return;

    playerVideo.pause();
    playerVideo.removeAttribute("src");
    playerVideo.querySelectorAll("source").forEach(source => {
        source.removeAttribute("src");
    });
    playerVideo.load();
}

function setTheaterMode(enabled){
    document.body.classList.toggle("theater-mode", enabled);
    localStorage.setItem("homeServerTheaterMode", enabled ? "1" : "0");

    if(theaterModeBtn){
        theaterModeBtn.classList.toggle("active", enabled);
        theaterModeBtn.setAttribute("aria-pressed", enabled ? "true" : "false");
    }
}

if(theaterModeBtn){
    setTheaterMode(localStorage.getItem("homeServerTheaterMode") === "1");

    theaterModeBtn.addEventListener("click", function(){
        setTheaterMode(!document.body.classList.contains("theater-mode"));
    });
}

if (playbackSpeed && playerVideo) {
    const savedSpeed = Number(localStorage.getItem("homeServerPlaybackSpeed") || "1");
    playbackSpeed.value = String(savedSpeed);
    playerVideo.playbackRate = savedSpeed;
    playbackSpeed.addEventListener("change", function () {
        const speed = Number(playbackSpeed.value);
        playerVideo.playbackRate = speed;
        localStorage.setItem("homeServerPlaybackSpeed", String(speed));
    });
}

if(playerVideo){
    const resumeKey = "homeServerVideo:" + window.location.search;
    const savedTime = Number(localStorage.getItem(resumeKey) || "0");

    playerVideo.addEventListener("loadedmetadata", function(){
        if(savedTime > 5 && savedTime < playerVideo.duration - 5){
            playerVideo.currentTime = savedTime;
        }
    });

    playerVideo.addEventListener("timeupdate", function(){
        localStorage.setItem(resumeKey, String(Math.floor(playerVideo.currentTime)));
    });

    playerVideo.addEventListener("ended", function(){
        localStorage.removeItem(resumeKey);
        const nextVideo = document.querySelector(".watch-video-card.active + .watch-video-card");

        if(nextVideo){
            window.location.href = nextVideo.href;
        }
    });

    document.addEventListener("keydown", function(event){
        const activeTag = document.activeElement ? document.activeElement.tagName : "";

        if(activeTag === "INPUT" || activeTag === "TEXTAREA")
            return;

        switch(event.key){
            case "ArrowRight":
                playerVideo.currentTime += 5;
                event.preventDefault();
                break;

            case "ArrowLeft":
                playerVideo.currentTime -= 5;
                event.preventDefault();
                break;

            case "ArrowUp":
                playerVideo.volume = Math.min(playerVideo.volume + 0.1, 1);
                event.preventDefault();
                break;

            case "ArrowDown":
                playerVideo.volume = Math.max(playerVideo.volume - 0.1, 0);
                event.preventDefault();
                break;

            case " ":
                if(playerVideo.paused){
                    playerVideo.play();
                }else{
                    playerVideo.pause();
                }

                event.preventDefault();
                break;

            case "f":
            case "F":
                if(document.fullscreenElement){
                    document.exitFullscreen();
                }else{
                    playerVideo.requestFullscreen();
                }
                break;

            case "m":
            case "M":
                playerVideo.muted = !playerVideo.muted;
                break;

            case "t":
            case "T":
                setTheaterMode(!document.body.classList.contains("theater-mode"));
                event.preventDefault();
                break;
        }
    });

    window.addEventListener("pagehide", releasePlayerStream);
    window.addEventListener("beforeunload", releasePlayerStream);

    document.addEventListener("click", function(event){
        const link = event.target.closest("a[href]");

        if(!link)
            return;

        if(link.href.includes("/HomeWeb/api/openFile.php") && link.href.includes("download=1"))
            return;

        releasePlayerStream();
    }, true);
}
