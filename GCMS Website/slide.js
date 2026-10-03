 // Navbar and dropdown functions (keep your existing ones)
    function toggleMenu() {
      const menu = document.getElementById('fullscreenMenu');
      menu.classList.toggle('show');
    }

    function toggleDropdown(event, dropdownId) {
      event.preventDefault();
      const dropdown = document.getElementById(dropdownId);
      dropdown.classList.toggle('show');
    }

    // Image Slider JavaScript
    document.addEventListener('DOMContentLoaded', function () {
      const slides = document.querySelectorAll('.slide');
      const dots = document.querySelectorAll('.dot');
      const prevArrow = document.querySelector('.prev-arrow');
      const nextArrow = document.querySelector('.next-arrow');
      let currentSlide = 0;
      let slideInterval;

      // Function to show a specific slide
      function showSlide(index) {
        // Hide all slides
        slides.forEach(slide => {
          slide.classList.remove('active');
        });
        dots.forEach(dot => {
          dot.classList.remove('active');
        });

        // Ensure index is within bounds
        if (index >= slides.length) currentSlide = 0;
        if (index < 0) currentSlide = slides.length - 1;

        // Show current slide
        slides[currentSlide].classList.add('active');
        dots[currentSlide].classList.add('active');
      }

      // Next slide function
      function nextSlide() {
        currentSlide++;
        if (currentSlide >= slides.length) currentSlide = 0;
        showSlide(currentSlide);
      }

      // Previous slide function
      function prevSlide() {
        currentSlide--;
        if (currentSlide < 0) currentSlide = slides.length - 1;
        showSlide(currentSlide);
      }

      // Start automatic sliding (5 seconds)
      function startSlider() {
        slideInterval = setInterval(nextSlide, 5000);
      }

      // Stop automatic sliding when user interacts
      function stopSlider() {
        clearInterval(slideInterval);
      }

      // Event Listeners
      nextArrow.addEventListener('click', () => {
        nextSlide();
        stopSlider();
        startSlider();
      });

      prevArrow.addEventListener('click', () => {
        prevSlide();
        stopSlider();
        startSlider();
      });

      // Dot click events
      dots.forEach(dot => {
        dot.addEventListener('click', function () {
          currentSlide = parseInt(this.getAttribute('data-slide'));
          showSlide(currentSlide);
          stopSlider();
          startSlider();
        });
      });

      // Pause on hover
      const sliderContainer = document.querySelector('.slider-container');
      sliderContainer.addEventListener('mouseenter', stopSlider);
      sliderContainer.addEventListener('mouseleave', startSlider);

      // Initialize
      showSlide(currentSlide);
      startSlider();
    });