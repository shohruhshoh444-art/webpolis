let csrfParam = $('meta[name="csrf-param"]').attr("content");
let csrfToken = $('meta[name="csrf-token"]').attr("content");
let lang = $('html').attr('lang')
let overlay = jQuery('.overlay');

/*=============== LOADER ===============*/
document.addEventListener('DOMContentLoaded', function (eventObject) {
    $('.load').fadeIn();
})
window.addEventListener("load", function (eventObject) {
    $('.load').fadeOut("slow");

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
;

/*=============== SWIPER | HOW WORKS ===============*/
if ($(".howWorks").length) {
    let swiperTestimonial = new Swiper(".howWorks", {
        grabCursor: true,
        loop: true,
        autoplay: true,
        effect: '',
        navigation: {
            nextEl: ".swiper-button-next",
            prevEl: ".swiper-button-prev",
        },
        keyboard: true,
    });
}
;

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
                spaceBetween: 0,
                // slideToClickedSlide: true,
            },
        }
    });
}

/*=============== SHOW SCROLL UP ===============*/
const scrollUp = () => {
    const scrollUp = document.getElementById('scroll-up')
    // When the scroll is higher than 350 viewport height, add the show-scroll class to the a tag with the scrollup class
    this.scrollY >= 300 ? scrollUp.classList.add('show-scroll')
        : scrollUp.classList.remove('show-scroll')
}
window.addEventListener('scroll', scrollUp);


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
        let val = $(this).val();
        $(this).val('');
        $(this).val(val);
    });

    jQuery(document).on('click', '.run-loader', function () {
        overlay.show();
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

// $(".buyPolicy").on("click", function() {
//     $('#policyosgo-vehicle_gov_number').focus();
// });


// $(".buyPolicy").click(function () {
//     $(this).closest('div').find('#policyosgo-vehicle_gov_number').focus();
// });

// $(document).on("click",".buyPolicy", function() {
//     let inputField =  $(this).closest('div').find('#policyosgo-vehicle_gov_number');
//     console.log(inputField);
//     if($(inputField).is(":visible"))
//     {
//         $(inputField ).focus();
//     }
// });

$(document).ready(function () {
    $('.buyPolicy').click(function () {
        $('#policyosgo-vehicle_gov_number').focus();
    });
});

let progressBar = document.querySelector(".circular-progress");
let valueContainer = document.querySelector(".value-container");

// let progressValue = 0;
// let progressEndValue = 65;
// let speed = 50;
//
// let progress = setInterval(() => {
//     progressValue++;
//     valueContainer.textContent = `${progressValue}%`;
//     progressBar.style.background = `conic-gradient(
//     #26abfd ${progressValue * 3.6}deg,
//     #e9ecef ${progressValue * 3.6}deg
//     )`;
//     if (progressValue === progressEndValue) {
//         clearInterval(progress);
//     }
// });
