window.onscroll = function () {
    myFunction()
};

var header = document.getElementById("myHeader");
var sticky = header.offsetTop;

function myFunction() {
    if (window.pageYOffset > sticky) {
        header.classList.add("sticky");
    } else {
        header.classList.remove("sticky");
    }
}


let menu = document.querySelector('#menu-icon')
let navbar = document.querySelector('.navbar-nav')
let menuLinks = document.querySelectorAll('.nav-item')

menu.onclick = () => {
    menu.classList.toggle('bx-x')
    navbar.classList.toggle('open')
}

menuLinks.forEach(link => {
    link.addEventListener('click', () => {
        menu.classList.toggle('bx-x')
        navbar.classList.toggle('open')
    });
});





const dropdown = document.querySelector('.module');
const list = document.querySelector('.trigger');
const selected = document.querySelector('.location');

dropdown.addEventListener('click', () => {
    list.classList.toggle('show')
});



const accordionItems = document.querySelectorAll('.value__accordion-item')

accordionItems.forEach((item)=>{
    const accordionHeader = item.querySelector('.value__accordion-header')

    accordionHeader.addEventListener('click', ()=>{

        const openItem = document.querySelector('.accordion-open')

        toggleItem(item)

        if(openItem && openItem!==item){
        toggleItem(openItem)
        }
    })
})

// const carNumberInput = document.getElementById('car-number');

// const maskOptions = {
//   mask: '00 a 000 aa',
//   blocks: {
//     a: {
//       mask: /[A-Z]/,
//       prepare: str => str.toUpperCase()
//     }
//   },
//   lazy: false,
//   overwrite: true
// };

// IMask(carNumberInput, maskOptions);

// document.addEventListener("DOMContentLoaded", function () {
//     const input = document.getElementById("car-number");

//     IMask(input, {
//       mask: '00 a 000 aa',
//       blocks: {
//         a: {
//           mask: /^[A-Z]$/,
//           prepare: (str) => str.toUpperCase().slice(0,1)
//         }
//       },
//     //   lazy: false,
//       overwrite: true,
//     });
//   });

const buttons = document.querySelectorAll('.btn-option');

buttons.forEach(button => {
  button.addEventListener('click', () => {
    // oldingi active ni olib tashlaymiz
    buttons.forEach(btn => btn.classList.remove('active'));
    // shu tugmaga active beramiz
    button.classList.add('active');
  });
});



document.addEventListener('DOMContentLoaded', () => {
    const carNumberInput = document.getElementById('car-number');
    const passportSeriesInput = document.querySelector('.form-aag');
    const passportNumberInput = document.querySelector('.pasport-namber:not(#car-number)');
    const calculateBtn = document.getElementsByClassName('.kalkulator-akkardion');
    const accordion = document.getElementById('collapseExample');
  
    // Maskalar
    IMask(carNumberInput, {
            mask:'00 A 000 AA',
      blocks: {
        A: {
          mask: /^[A-Z]$/,
          prepare: (str) => str.toUpperCase().slice(0, 1),
        },
      },
    //   lazy: false,
      overwrite: true,
    });
  
    IMask(passportSeriesInput, {
      mask: 'AAA',
      blocks: {
        A: {
          mask: /^[A-Z]$/,
          prepare: (str) => str.toUpperCase().slice(0, 1),
        },
      },
      lazy: false,
      overwrite: true,
    });
  
    IMask(passportNumberInput, {
      mask: '0000000',
    //   lazy: false,
      overwrite: true,
    });
  
    // Enter bosilganda keyingi inputga o'tish
    carNumberInput.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') {
        e.preventDefault();
        passportSeriesInput.focus();
      }
    });
  
    passportSeriesInput.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') {
        e.preventDefault();
        passportNumberInput.focus();
      }
    });
  
    passportNumberInput.addEventListener('keydown', (e) => {
      if (e.key === 'Enter') {
        e.preventDefault();
      }
    });
  });

  document.addEventListener('DOMContentLoaded', () => {
    const calculateBtn = document.querySelector('.kalkulator-akkardion');
    const carNumberInput = document.getElementById('car-number');
    const passportSeriesInput = document.querySelector('.form-aag');
    const passportNumberInput = document.querySelector('.pasport-namber');
  
    const inputs = [carNumberInput, passportSeriesInput, passportNumberInput];
  
    function clearErrors() {
      inputs.forEach(input => {
        input.classList.remove('input-error');
        const errorEl = input.parentNode.querySelector('.error-message');
        if (errorEl) errorEl.remove();
      });
    }
  
    function showError(input, message) {
      input.classList.add('input-error');
  
      // Agar xatolik xabari yo'q bo'lsa, qo'shamiz
      if (!input.parentNode.querySelector('.error-message')) {
        const errorMsg = document.createElement('div');
        errorMsg.classList.add('error-message');
        errorMsg.textContent = message;
        input.parentNode.appendChild(errorMsg);
      }
    }
  
    calculateBtn.addEventListener('click', () => {
      clearErrors();
  
      let hasError = false;
  
      if (carNumberInput.value.trim() === '') {
        showError(carNumberInput, 'To\'ldirish majburiy');
        hasError = true;
      }
      if (passportSeriesInput.value.trim() === '') {
        showError(passportSeriesInput, '');
        hasError = true;
      }
      if(passportNumberInput.value.trim() === '') {
        showError(passportNumberInput, 'To\'ldirish majburiy');
        hasError = true;
      }
  
      if (hasError) return;
  
      // Akardionni ochamiz
      const collapseEl = document.getElementById('collapseExample');
      const bsCollapse = new bootstrap.Collapse(collapseEl, {
        toggle: true
      });
    });
  });

const toggleItem = (item) =>{
    const accordionContent = item.querySelector('.value__accordion-content')

    if(item.classList.contains('accordion-open')){
        accordionContent.removeAttribute('style')
        item.classList.remove('accordion-open')
    }else{
        accordionContent.style.height = accordionContent.scrollHeight + 'px'
        item.classList.add('accordion-open') 
    }
}


document.querySelectorAll('.dropdown-item').forEach(item => {
    item.addEventListener('click', function (e) {
      e.preventDefault();
      const value = this.getAttribute('data-value');
      document.getElementById('driver-count').textContent = `${value} nafar haydovchi`;
      clearError(document.getElementById('driver-count'));
    });
});





// let scroll = 0;
// let isScroll = true;
// let arrows = document.querySelectorAll('.arrow');

// let tween = gsap
//     .to(".marquee_part", {
//         x: () => `-${document.querySelector('.marquee_part').offsetWidth / 2}px`,
//         // xPercent: -100,
//         repeat: -1,
//         duration: 5,
//         ease: 'none',
//         // loop: true
//     })
//     .totalProgress(0.5);


// gsap.set('.marquee_inner', {xPercent: -0});
// window.addEventListener('scroll', function() {
//     if(window.pageYOffset > currentScroll){
//         isScroll = true;
//     }else{
//         isScroll = false;
//     }

//     gsap.to(tween, {
//         timeScale: isScroll ? 1 : -1,
//     });
    
// })
