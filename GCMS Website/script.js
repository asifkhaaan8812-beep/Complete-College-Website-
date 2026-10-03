document.addEventListener("DOMContentLoaded", function () {
  // === Mobile Menu Toggle ===
  const menuIcon = document.querySelector(".menu-icon"); // correct class
  const mobileMenu = document.getElementById("mobileMenu");

  if (menuIcon && mobileMenu) {
    menuIcon.addEventListener("click", () => {
      mobileMenu.classList.toggle("show");
    });
  }

  // === Mobile Dropdowns Toggle ===
  const dropdownBtns = document.querySelectorAll(".mobile-dropdown-btn");

  dropdownBtns.forEach((btn) => {
    btn.addEventListener("click", () => {
      btn.nextElementSibling.classList.toggle("show-dropdown");
    });
  });

  // === Desktop Dropdown Toggle ===
  window.toggleDropdown = function (event, id) {
    event.preventDefault();
    event.stopPropagation();

    document.querySelectorAll(".dropdown-content").forEach((drop) => {
      if (drop.id !== id) drop.classList.remove("show");
    });

    const dropdown = document.getElementById(id);
    if (dropdown) dropdown.classList.toggle("show");
  };

  // === Close dropdowns when clicking outside ===
  document.addEventListener("click", function (event) {
    if (!event.target.closest(".dropdown")) {
      document.querySelectorAll(".dropdown-content").forEach((drop) => {
        drop.classList.remove("show");
      });
    }
  });

  // === Card Navigation ===
  const cards = document.querySelectorAll(".card");
  const prevBtn = document.querySelector(".prev-btn");
  const nextBtn = document.querySelector(".next-btn");

  let currentCard = 0;

  if (prevBtn && nextBtn && cards.length > 0) {
    prevBtn.addEventListener("click", () => {
      cards[currentCard].classList.remove("active");
      currentCard = (currentCard - 1 + cards.length) % cards.length;
      cards[currentCard].classList.add("active", "card-turning");
      setTimeout(() => cards[currentCard].classList.remove("card-turning"), 500);
    });

    nextBtn.addEventListener("click", () => {
      cards[currentCard].classList.remove("active");
      currentCard = (currentCard + 1) % cards.length;
      cards[currentCard].classList.add("active", "card-turning");
      setTimeout(() => cards[currentCard].classList.remove("card-turning"), 500);
    });
  }

  // === Counter Animation ===
  const counters = document.querySelectorAll(".counter");

  counters.forEach((counter) => {
    const target = +counter.getAttribute("data-target");
    let current = 0;
    const speed = 200;

    const updateCount = () => {
      const increment = Math.ceil(target / speed);
      if (current < target) {
        current += increment;
        counter.innerText = current > target ? target : current;
        setTimeout(updateCount, 10);
      } else {
        counter.innerText = target;
      }
    };

    updateCount();
  });

  // === Flip on tap (for mobile) ===
  document.querySelectorAll(".custom-card").forEach((card) => {
    card.addEventListener("click", function () {
      this.querySelector(".card-inner").classList.toggle("flipped");
    });
  });

  document.querySelectorAll(".box").forEach((box) => {
    box.addEventListener("click", () => {
      box.classList.toggle("flipped");
    });
  });
});

// this is the part of code in index file exact below the nav bar and hero image-- number

const h1elements=document.querySelectorAll(".imp-num");
h1elements.forEach((h1)=>{
    let count = 0;
    const target = parseInt(h1.textContent);
    const interval= setInterval(() => {
        count++;
        h1.textContent=count;
        if(count>=target)clearInterval(interval);
    }, 0);
})

// this is the course.html page because when someone click on this it will expand on mobile
 (function () {
    const semesters = document.querySelectorAll('.semester');
    semesters.forEach(s => {
      // make focusable for keyboard
      s.tabIndex = 0;
      s.setAttribute('aria-expanded', 'false');

      function toggle(e) {
        const wrapper = s.closest('.semester-wrapper');
        const list = wrapper.querySelector('.subject-list');
        const isOpen = wrapper.classList.toggle('open');
        s.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        if (isOpen) {
          // set inline maxHeight for smooth open
          list.style.maxHeight = list.scrollHeight + 'px';
        } else {
          // collapse
          list.style.maxHeight = null;
        }
      }

      s.addEventListener('click', toggle);
      s.addEventListener('keydown', function (ev) {
        if (ev.key === 'Enter' || ev.key === ' ') {
          ev.preventDefault();
          toggle();
        }
      });
    });

    // Optional: when window resizes, remove inline heights to avoid incorrect maxHeight values
    window.addEventListener('resize', () => {
      document.querySelectorAll('.semester-wrapper').forEach(w => {
        const list = w.querySelector('.subject-list');
        if (!w.classList.contains('open')) list.style.maxHeight = null;
        else list.style.maxHeight = list.scrollHeight + 'px';
      });
    });
  })();

  // pop up section
  
  // Show popup on first visit
window.onload = function() {
  if (!localStorage.getItem("popupShown")) {
    document.getElementById("popup").style.display = "flex";
    localStorage.setItem("popupShown", "true");
  }

  // Close button functionality
  document.querySelector(".close-btn").onclick = function() {
    document.getElementById("popup").style.display = "none";
  };

  // Close popup on clicking outside the content
  window.onclick = function(event) {
    if (event.target == document.getElementById("popup")) {
      document.getElementById("popup").style.display = "none";
    }
  };
};

window.onload = function() {
  document.getElementById("popup").style.display = "flex";

  document.querySelector(".close-btn").onclick = function() {
    document.getElementById("popup").style.display = "none";
  };

  window.onclick = function(event) {
    if (event.target == document.getElementById("popup")) {
      document.getElementById("popup").style.display = "none";
    }
  };
};

