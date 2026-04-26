/**
 * main.js
 * Enhanced JavaScript for SmartCrop Platform
 * Location: Landing Page (index.php) Logic
 */

document.addEventListener('DOMContentLoaded', () => {

    /* ── Mobile Menu Toggle ──────────────────────────────────── */
    const menuToggle = document.getElementById('menuToggle');
    const mobileMenu = document.getElementById('mobileMenu');

    if (menuToggle && mobileMenu) {
        menuToggle.addEventListener('click', (e) => {
            e.stopPropagation();
            const isOpen = mobileMenu.classList.contains('open');
            mobileMenu.classList.toggle('open', !isOpen);
            menuToggle.setAttribute('aria-expanded', String(!isOpen));
        });

        // Close on link click
        mobileMenu.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
                mobileMenu.classList.remove('open');
                menuToggle.setAttribute('aria-expanded', 'false');
            });
        });

        // Close on outside click
        document.addEventListener('click', (e) => {
            if (!menuToggle.contains(e.target) && !mobileMenu.contains(e.target)) {
                mobileMenu.classList.remove('open');
                menuToggle.setAttribute('aria-expanded', 'false');
            }
        });

        // Close on Escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                mobileMenu.classList.remove('open');
                menuToggle.setAttribute('aria-expanded', 'false');
            }
        });
    }

    /* ── Navbar Scroll State (adds shadow when scrolled) ─────── */
    const navbar = document.querySelector('.navbar');
    if (navbar) {
        const onScroll = () => {
            navbar.classList.toggle('scrolled', window.scrollY > 24);
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll(); // run once on load
    }

    /* ── Scroll Reveal (Intersection Observer) ───────────────── */
    const revealEls = document.querySelectorAll('.reveal');
    if (revealEls.length > 0) {
        const observer = new IntersectionObserver(
            (entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('visible');
                        observer.unobserve(entry.target);
                    }
                });
            },
            { threshold: 0.12, rootMargin: '0px 0px -40px 0px' }
        );
        revealEls.forEach(el => observer.observe(el));
    }

    /* ── Active Nav Link Highlight on Scroll ─────────────────── */
    const navLinks = document.querySelectorAll('.nav-links a, #mobileMenu a');
    const validIds = Array.from(navLinks).map(link => link.getAttribute('href').substring(1));
    const sections = Array.from(document.querySelectorAll('section[id]')).filter(sec => validIds.includes(sec.id));

    if (sections.length && navLinks.length) {
        const highlightNav = () => {
            const scrollY = window.scrollY + 80;
            let currentId = '';

            sections.forEach(section => {
                if (scrollY >= section.offsetTop) {
                    currentId = section.id;
                }
            });

            navLinks.forEach(link => {
                const href = link.getAttribute('href');
                link.classList.toggle('active', href === `#${currentId}`);
            });
        };

        window.addEventListener('scroll', highlightNav, { passive: true });
        highlightNav();
    }

    /* ── Feature Card Tilt Micro-interaction ─────────────────── */
    document.querySelectorAll('.feature-card').forEach(card => {
        card.addEventListener('mousemove', (e) => {
            const rect = card.getBoundingClientRect();
            const cx = rect.left + rect.width / 2;
            const cy = rect.top + rect.height / 2;
            const dx = (e.clientX - cx) / (rect.width / 2);
            const dy = (e.clientY - cy) / (rect.height / 2);
            card.style.transform = `translateY(-6px) rotateX(${-dy * 4}deg) rotateY(${dx * 4}deg)`;
        });

        card.addEventListener('mouseleave', () => {
            card.style.transform = '';
        });
    });

    /* ── Smooth Scroll for anchor links ─────────────────────── */
    const NAV_HEIGHT = 64; // matches the navbar height in CSS

    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', (e) => {
            const href = anchor.getAttribute('href');
            if (href === '#') return; // skip empty anchors
            const target = document.querySelector(href);
            if (target) {
                e.preventDefault();
                const top = target.getBoundingClientRect().top + window.scrollY - NAV_HEIGHT;
                window.scrollTo({ top, behavior: 'smooth' });
            }
        });
    });

});