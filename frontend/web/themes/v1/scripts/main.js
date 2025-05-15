$(function () {
// Swiper section partner
    if ($('#splide').length) {
        var swiper = new Swiper(".partner__swiper", {
            slidesPerView: 4,
            spaceBetween: 30,
            loop: true,
            grabCursor: true,
        });
    }
});
var log = "log worked";
var on = "on";
var off = "off";

let openFixed = true;
$('.dropdown-toggle-search').on('click', function () {
    if (openFixed) {
        $('body').addClass('notScrolled');
        openFixed = false;
    } else {
        $('body').removeClass('notScrolled');
        openFixed = true;
    }
})
$('.dropdown-bg-fixed').on('click', function () {
    $('body').removeClass('notScrolled');
    openFixed = true;
});

function fnBrowserDetect() {
    let userAgent = navigator.userAgent;
    let browserName;
}

/* Voice on mode *********************************************** */

/* Modal okna zvukovoy effect uchun **************************** */
let voiceMode = localStorage.getItem("voiceMode");
var voiceTop = document.querySelector(".voiceOn");
var timeCloseModalAlert = 1000;
let voiceOn = false;
let voiceCheck = true;
var voiceModeControl = document.querySelector(".voiceModeControl");

$('.dropdown-not-close').on("click.bs.dropdown", function (e) {
    e.stopPropagation();
    e.preventDefault();
});
/* ***************************************************************************** */

/* dark light mode bilan ulanishlar ****************************** */

let darkMode = localStorage.getItem("darkMode");
const darkModeToggle = document.querySelector(".mode__theme");
let svgNone = document.querySelectorAll(".svg-none");
let saveToggle = document.querySelector(".darkmode input[type='checkbox']");

const enableDarkMode = () => {
    document.documentElement.classList.add("blind");
    darkModeToggle.classList.add("active");
    saveToggle.setAttribute("checked", "true");

    for (let i = 0; i < svgNone.length; i++) {
        const element = svgNone[i];
        element.style.display = "none";
    }

    localStorage.setItem("darkMode", "enabled");
};
const disableDarkMode = () => {
    document.documentElement.classList.remove("blind");
    darkModeToggle.classList.remove("active");

    for (let i = 0; i < svgNone.length; i++) {
        const element = svgNone[i];
        element.style.display = "block";
    }

    localStorage.setItem("darkMode", null);
};
if (darkMode === 'enabled') {
    enableDarkMode();
}
darkModeToggle.addEventListener("click", () => {
    darkMode = localStorage.getItem("darkMode");

    if (darkMode !== 'enabled') {
        enableDarkMode();
    } else {
        disableDarkMode();
    }
});
/* ************************************************************ */

/*=============== SHOW SCROLL UP ===============*/

function scrollUp() {
    const scrollUp = document.getElementById('scroll-up'); // When the scroll is higher than 350 viewport height, add the show-scroll class to the a tag with the scroll-top class

    if (this.scrollY >= 350) scrollUp.classList.add('show-scroll');else scrollUp.classList.remove('show-scroll');
}

if ($('.scroll-up').length) {
    window.addEventListener('scroll', scrollUp);
}
/* ************************************************************ */

/* for in section card-custom ****************************** */
$(document).ready(function() {
    // executes when HTML-Document is loaded and DOM is ready
    console.log("document is ready");


    $(".shadow-hover-scale").hover(
        function() {
            $(this).addClass('shadow').css('transform','scale(1.05)')
        }, function() {
            $(this).removeClass('shadow').css('transform','scale(1)');
        }
    );
    $( ".shadow-hover" ).hover(
        function() {
            $(this).addClass('shadow');
        }, function() {
            $(this).removeClass('shadow');
        }
    );

// document ready
});



$(function () {
    $(document).on('keypress', '.latin_letters_no_number', function (event) {
        console.log("Worked");
        var englishAlphabetAndWhiteSpace = /^[a-zA-Z\s]+$/;
        var key = String.fromCharCode(event.which);
        if (event.keyCode === 8 || event.keyCode === 37 || event.keyCode === 39 || englishAlphabetAndWhiteSpace.test(key)) {
            return true;
        }
        return false;
    });
    $(document).on('keypress', '.only_number', function (event) {
        console.log("Worked");
        var onlyNumbers = /^[0-9]+$/;
        var key = String.fromCharCode(event.which);
        if (event.keyCode === 8 || event.keyCode === 37 || event.keyCode === 39 || onlyNumbers.test(key)) {
            return true;
        }
        return false;
    });
    $(document).on('keypress', '.latin_letters_and_number', function (event) {
        var englishAlphabetAndNumber = /^[a-zA-Z0-9]+$/;
        var key = String.fromCharCode(event.which);
        if (event.keyCode === 8 || event.keyCode === 37 || event.keyCode === 39 || englishAlphabetAndNumber.test(key)) {
            return true;
        }
        return false;
    });

});


$(function () {
    $('.mask-card-number').mask('0000 0000 0000 0000');
    $('.mask-card-expire').mask('00/00');
    $('.mask-phone').mask('+000 (00) 000-00-00');
    $('.mask-birthday').mask('00.00.0000');
    $('.mask-date').mask('00.00.0000');
    $(document).on('change', 'body', function () {
        $('.mask-phone').mask('+000 (00) 000-00-00');
        $('.mask-birthday').mask('00.00.0000');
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
        var val = $(this).val();
        $(this).val('');
        $(this).val(val);
    });

    jQuery(document).on('click', '.run-loader', function () {
        overlay.show();
    });

});

/* ************************************************************ */
