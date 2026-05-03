/**
 * dashboard.js - Dynamic interactions for SmartCrop Dashboards
 * Adds entrance animations, counter effects, and subtle micro-interactions.
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Entrance Animations for Cards
    const cards = document.querySelectorAll('.card, .info-grid > div, .report-section');
    cards.forEach((card, index) => {
        card.style.opacity = '0';
        card.style.transform = 'translateY(20px)';
        card.style.transition = 'opacity 0.6s ease-out, transform 0.6s ease-out';

        setTimeout(() => {
            card.style.opacity = '1';
            card.style.transform = 'translateY(0)';
        }, 100 * (index + 1));
    });

    // 2. Number Counter Animation for Stats
    const stats = document.querySelectorAll('h4, .info-value');
    stats.forEach(stat => {
        const text = stat.innerText;
        const number = parseFloat(text);
        if (!isNaN(number)) {
            let start = 0;
            const duration = 1000;
            const startTime = performance.now();
            const suffix = text.replace(/[0-9.]/g, ''); // Extract °C, %, etc.

            function animate(currentTime) {
                const elapsed = currentTime - startTime;
                const progress = Math.min(elapsed / duration, 1);
                const currentNum = (progress * number).toFixed(progress === 1 ? 1 : 0);

                // If it's a whole number, don't show .0
                const displayNum = number % 1 === 0 ? Math.floor(currentNum) : currentNum;
                stat.innerText = displayNum + suffix;

                if (progress < 1) {
                    requestAnimationFrame(animate);
                }
            }
            requestAnimationFrame(animate);
        }
    });

    // 3. Pulse effect for Alerts
    const alerts = document.querySelectorAll('.failed-tag, [style*="color:#c62828"], [style*="color: #c62828"]');
    alerts.forEach(alert => {
        alert.animate([
            { opacity: 1, transform: 'scale(1)' },
            { opacity: 0.7, transform: 'scale(0.98)' },
            { opacity: 1, transform: 'scale(1)' }
        ], {
            duration: 2000,
            iterations: Infinity,
            easing: 'ease-in-out'
        });
    });

    // 4. Subtle Hover Scaling for Sidebar items
    const navItems = document.querySelectorAll('.nav-item');
    navItems.forEach(item => {
        item.addEventListener('mouseenter', () => {
            const icon = item.querySelector('.nav-icon');
            if (icon) {
                icon.style.transition = 'transform 0.2s cubic-bezier(0.175, 0.885, 0.32, 1.275)';
                icon.style.transform = 'scale(1.3) rotate(5deg)';
            }
        });
        item.addEventListener('mouseleave', () => {
            const icon = item.querySelector('.nav-icon');
            if (icon) {
                icon.style.transform = 'scale(1) rotate(0deg)';
            }
        });
    });

    // 5. Dynamic Greeting (if welcome header exists)
    const welcomeHeader = document.querySelector('h1');
    if (welcomeHeader && welcomeHeader.innerText.includes('Mabuhay')) {
        const hour = new Date().getHours();
        let greeting = 'Magandang Umaga,';
        
        if (hour >= 12 && hour < 18) {
            greeting = 'Magandang Hapon,';
        } else if (hour >= 18 || hour < 5) {
            greeting = 'Magandang Gabi,';
        }

        const originalText = welcomeHeader.innerText;
        const namePart = originalText.split(',')[1] || '';
        welcomeHeader.innerText = `🌾 ${greeting}${namePart}`;
    }
});
