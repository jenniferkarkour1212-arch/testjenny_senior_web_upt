function openLogin() { 
    window.location.href = 'login.html'; 
}

document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        if (this.getAttribute('href') !== '#') {
            e.preventDefault();
            const target = document.querySelector(this.getAttribute('href'));
            if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    });
});

const observerOptions = { 
    threshold: 0.1, 
    rootMargin: '0px 0px -50px 0px' 
};

const observer = new IntersectionObserver((entries) => {
    entries.forEach(entry => { 
        if (entry.isIntersecting) entry.target.classList.add('animated'); 
    });
}, observerOptions);

document.querySelectorAll('.animate-on-scroll').forEach(el => observer.observe(el));

window.addEventListener('scroll', () => {
    const navbar = document.querySelector('.navbar');
    if (window.scrollY > 100) { 
        navbar.style.background = 'rgba(255, 255, 255, 0.98)'; 
        navbar.style.boxShadow = '0 2px 30px rgba(0,0,0,0.15)'; 
    }
    else { 
        navbar.style.background = 'rgba(255, 255, 255, 0.95)'; 
        navbar.style.boxShadow = '0 2px 20px rgba(0,0,0,0.1)'; 
    }
});

const animateNumbers = () => {
    const numbers = document.querySelectorAll('.stat-number');
    numbers.forEach(num => {
        const target = parseInt(num.textContent.replace(/[^0-9]/g, '')); 
        const increment = target / 50; 
        let current = 0;
        const timer = setInterval(() => {
            current += increment;
            if (current >= target) { 
                num.textContent = num.textContent.replace(/[0-9]+/, target); 
                clearInterval(timer); 
            }
            else { 
                num.textContent = num.textContent.replace(/[0-9]+/, Math.floor(current)); 
            }
        }, 40);
    });
};

const statsObserver = new IntersectionObserver((entries) => {
    entries.forEach(entry => { 
        if (entry.isIntersecting) { 
            animateNumbers(); 
            statsObserver.unobserve(entry.target); 
        } 
    });
});

const statsSection = document.querySelector('.stats-section');
if (statsSection) statsObserver.observe(statsSection);


