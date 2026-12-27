/**
 * Unstoppable Restaurant - Classic layout behaviour.
 *
 * Loaded as a file (not printed inside the shortcode output) so WordPress
 * content filters can't rewrite characters like && in it.
 *
 * @package Unstoppable_Restaurant
 */
(function() {
    'use strict';
    
    const menu = document.querySelector('.ur-layout-classic');
    if (!menu) return;
    
    const select = menu.querySelector('.ur-mobile-nav__select');
    const links = menu.querySelectorAll('.ur-sidebar__link');
    const sections = menu.querySelectorAll('.ur-category');
    
    // Use instant scroll for better performance on large menus
    function scrollToCategory(slug) {
        const target = document.getElementById('category-' + slug);
        if (target) {
            // Use instant scroll - smooth causes lag with many images
            target.scrollIntoView({ behavior: 'auto', block: 'start' });
            // Update active state immediately
            links.forEach(function(link) {
                link.classList.toggle('is-active', link.dataset.category === slug);
            });
            if (select) {
                select.value = slug;
            }
        }
    }
    
    // Mobile dropdown navigation
    if (select) {
        select.addEventListener('change', function() {
            if (this.value) {
                scrollToCategory(this.value);
            }
        });
    }
    
    // Desktop sidebar click
    links.forEach(function(link) {
        link.addEventListener('click', function(e) {
            e.preventDefault();
            const slug = this.dataset.category;
            if (slug) {
                scrollToCategory(slug);
            }
        });
    });
    
    // Throttled scroll observer for active state (only visual, no scroll)
    if (sections.length && links.length) {
        let ticking = false;
        
        const observer = new IntersectionObserver(function(entries) {
            if (ticking) return;
            ticking = true;
            
            requestAnimationFrame(function() {
                entries.forEach(function(entry) {
                    if (entry.isIntersecting) {
                        const slug = entry.target.id.replace('category-', '');
                        links.forEach(function(link) {
                            link.classList.toggle('is-active', link.dataset.category === slug);
                        });
                        if (select) {
                            select.value = slug;
                        }
                    }
                });
                ticking = false;
            });
        }, {
            rootMargin: '-10% 0px -70% 0px',
            threshold: 0
        });
        
        sections.forEach(function(section) {
            observer.observe(section);
        });
    }
})();
