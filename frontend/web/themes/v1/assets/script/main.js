let csrfParam = $('meta[name="csrf-param"]').attr("content");
let csrfToken = $('meta[name="csrf-token"]').attr("content");
let lang = $('html').attr('lang')
let overlay = jQuery('.overlay');

/*=============== Loader | Shohrux ===============*/
document.addEventListener('DOMContentLoaded', function (eventObject) {
    $('.load').fadeIn('slow');
})
window.addEventListener("load", function (eventObject) {
    $('.load').fadeOut("slow");
});

let loadingTimeout;
function showGlobalLoader() {
    overlay.show().css('display', 'flex');
    clearTimeout(loadingTimeout);
    loadingTimeout = setTimeout(function () {
        overlay.hide();
    }, 5000); // 5 second timeout safety
}

function hideGlobalLoader() {
    overlay.hide();
    clearTimeout(loadingTimeout);
}

$(document).ajaxStart(function () {
    showGlobalLoader();
});

$(document).ajaxStop(function () {
    hideGlobalLoader();
});

/*=============== HEADER FIXED ===============*/
if ($("#myHeader").length) {
    window.onscroll = function () {
        myFunction()
    };

    let header = document.getElementById("myHeader");
    let sticky = header.offsetTop;

    function myFunction() {
        if (window.pageYOffset > sticky) {
            header.classList.add("sticky");
        } else {
            header.classList.remove("sticky");
        }
    }
}

/*=============== SHOW SCROLL UP ===============*/
const scrollUp = () => {
    const scrollUp = document.getElementById('scroll-up')
    // When the scroll is higher than 350 viewport height, add the show-scroll class to the a tag with the scrollup class
    this.scrollY >= 300 ? scrollUp.classList.add('show-scroll')
        : scrollUp.classList.remove('show-scroll')
}
if ($('.scroll-up').length) {
    window.addEventListener('scroll', scrollUp);
}

/*=============== SWIPER | PARTNERS ===============*/
if ($(".partnerSwiper").length) {
    let swiper = new Swiper(".partnerSwiper", {
        loop: true,
        grabCursor: true,
        autoplay: true,
        breakpoints: {
            // when window width is >= 280px
            280: {
                slidesPerView: 1,
                // spaceBetween: 0,
                // slideToClickedSlide: true,
            },
            // when window width is >= 575px
            575: {
                slidesPerView: 2,
                // spaceBetween: 0,
                // slideToClickedSlide: true,
            },
            // when window width is >= 768px
            768: {
                slidesPerView: 3,
                // spaceBetween: 0,
                // slideToClickedSlide: true,
            },
            // when window width is >= 992px
            992: {
                slidesPerView: 3,
                // spaceBetween: 0,
                // slideToClickedSlide: true,
            },
            // when window width is >= 1200px
            1200: {
                slidesPerView: 3,
                // spaceBetween: 0,
                // slideToClickedSlide: true,
            },
            // when window width is >= 1440px
            1440: {
                slidesPerView: 3,
                spaceBetween: 15,
                // slideToClickedSlide: true,
            },
        }
    });
}

/*==================== VIDEO ====================*/
if ($("#video-file").length && $("#video-button").length && $("#video-icon").length) {
    const videoFile = document.getElementById('video-file');
    const videoButton = document.getElementById('video-button');
    const videoIcon = document.getElementById('video-icon');


    function playPause() {
        if (videoFile.paused) {
            // Play video
            videoFile.play()
            videoFile.style = "backround: initial;width: 100% !important; max-height: 679px; height: 100%;"
            videoButton.classList.add('play-self')
            // We change the icon
            videoIcon.classList.add('bx-pause')
            videoIcon.classList.remove('bx-play')
        } else {
            // Pause video
            videoFile.pause();
            videoButton.classList.remove('play-self')
            // We change the icon
            videoIcon.classList.remove('bx-pause')
            videoIcon.classList.add('bx-play')
        }
    }

    videoButton.addEventListener('click', playPause)

    function finalVideo() {
        // Video ends, icon change
        videoIcon.classList.remove('bx-pause')
        videoIcon.classList.add('bx-play')
    }

    // ended, when the video ends
    videoFile.addEventListener('ended', finalVideo)
}
$(document).on('DOMContentLoaded', function () {
    function disabled() {
        $(document).find(".calculate-result-js").addClass("disabled");
        $(document).find(".calculate-result-js").removeClass("activate");

        $(document).find(".buy-now-js").addClass("activate");
        $(document).find(".buy-now-js").removeClass("disabled");

        $(document).find("body .cursor-responsive-calculate-js").addClass("cursor-not-allowed");
        // cursorResponsiveCalculateActive();
    }

    function activate() {
        $(document).find(".calculate-result-js").addClass("activate");
        $(document).find(".calculate-result-js").removeClass("disabled");

        $(document).find(".buy-now-js").addClass("disabled");
        $(document).find(".buy-now-js").removeClass("activate");

        $(document).find("body .cursor-responsive-calculate-js").removeClass("cursor-not-allowed");
        $(document).find("body .cursor-responsive-calculate-js button").removeClass("disabled");
        // cursorResponsiveCalculateDeActive();
    }

    function cursorResponsiveCalculateActive() {
        $(document).find(".cursor-responsive-calculate-js").addClass("cursor-not-allowed");
    }

    function cursorResponsiveCalculateDeActive() {
        $(document).find(".cursor-responsive-calculate-js").removeClass("cursor-not-allowed");
    }

    function cursorResponsiveActive() {
        $(document).find(".cursor-responsive-js").addClass("cursor-not-allowed");
    }

    function cursorResponsiveDeActive() {
        $(document).find(".cursor-responsive-js").removeClass("cursor-not-allowed");
    }

    $(document).on("click", ".calculate-result-js", function enabled() {
        disabled();
        cursorResponsiveDeActive();

    });
    $(document).on("change", ".change-driver_limit", function enabled() {
        activate();
        cursorResponsiveActive();

    });
    $(document).on("keydown", ".on-change-vehicle", function disabled() {
        activate();
        cursorResponsiveActive();

    });
});
$(document).ready(function () {
    let isActive = true;

    function arrowActive() {
        $('.arrow-down').addClass("active");
        isActive = false;
    }

    function arrowDeActive() {
        $('.arrow-down').removeClass("active");
        isActive = true;
    }

    $(document).on("click", ".change-driver_limit", function () {
        if (isActive) {
            arrowActive();
        } else if (!isActive) {
            arrowDeActive()

        }
    })


    $(document).on("click", ".buyPolicy", function () {
        $('#policyosgo-vehicle_gov_number').focus();
        // Get the current scroll position
        let currentScroll = window.scrollY || document.documentElement.scrollTop;

        // Set the target scroll position (250 pixels down)
        let targetScroll = currentScroll + 400;

        // Animate the scroll to the target position
        window.scrollTo({
            top: targetScroll,
            behavior: 'smooth' // Use smooth scrolling
        });

    });
    $(document).on("click", ".scrollButton-js", function () {
        // Check if the window width is less than or equal to 991 pixels
        if (window.innerWidth <= 991) {
            // Get the current scroll position
            let currentScroll = window.scrollY || document.documentElement.scrollTop;

            // Set the target scroll position (350 pixels down)
            let targetScroll = currentScroll + 350;

            // Animate the scroll to the target position
            window.scrollTo({
                top: targetScroll,
                behavior: 'smooth' // Use smooth scrolling
            });
        }
    });
});



$(function () {
    $(document).on('keypress', '.latin_letters_no_number', function (event) {
        console.log("Worked");
        let englishAlphabetAndWhiteSpace = /^[a-zA-Z\s]+$/;
        let key = String.fromCharCode(event.which);
        if (event.keyCode === 8 || event.keyCode === 37 || event.keyCode === 39 || englishAlphabetAndWhiteSpace.test(key)) {
            return true;
        }
        return false;
    });
    $(document).on('keypress', '.only_number', function (event) {
        console.log("Worked");
        let onlyNumbers = /^[0-9]+$/;
        let key = String.fromCharCode(event.which);
        if (event.keyCode === 8 || event.keyCode === 37 || event.keyCode === 39 || onlyNumbers.test(key)) {
            return true;
        }
        return false;
    });
    $(document).on('keypress', '.latin_letters_and_number', function (event) {
        let englishAlphabetAndNumber = /^[a-zA-Z0-9]+$/;
        let key = String.fromCharCode(event.which);
        if (event.keyCode === 8 || event.keyCode === 37 || event.keyCode === 39 || englishAlphabetAndNumber.test(key)) {
            return true;
        }
        return false;
    });

});


$(document).ready(function () {
    $('.mask-card-number').mask('0000 0000 0000 0000');
    $('.mask-card-expire').mask('00/00');
    $('.mask-phone').mask('+000 (00) 000-00-00');
    $('.mask-birthday').mask('00.00.0000');
    $('.mask-birthday-true').mask('99.99.9999');

    $('.mask-date').mask('00.00.0000');
    $(document).on('change', 'body', function () {
        $('.mask-phone').mask('+000 (00) 000-00-00');
        $('.mask-birthday').mask('00.00.0000');
        $('.mask-birthday-true').mask('99.99.9999');
        $('.mask-date').mask('00.00.0000');
    })

    jQuery(document).on('pjax:complete', '#pjax_policy_travel_calc', function () {
        $('.mask-birthday').mask('00.00.0000');
        $('.mask-date').mask('00.00.0000');
    });

    jQuery(document).on('click', '.modal__exit', function (event) {
        $('.modal').modal('hide');
    });

    jQuery(document).on('click', '.hamburger', function (event) {
        $('.wrapper').toggleClass('wrapper--menu-open')
    });

    jQuery(document).on('focus', 'input', function (event) {
        let val = $(this).val();
        $(this).val('');
        $(this).val(val);
    });

    jQuery(document).on('click', '.run-loader', function () {
        showGlobalLoader();
    });

});

let response = false;

function myCheckTransAjaxCall(url, hash) {
    $.ajax({
        url: url,
        type: 'post',
        data: {
            h: hash,
            csrfParam: csrfToken
        }
    }).done(function (data) {
        response = data;
    });
    console.log(response);
    return response;
}

/* ************************************************************ */
function ceil_custom(val, ceil = 1000) {
    return Math.ceil(val / ceil) * ceil;
}