/**
 * Unstoppable Restaurant - Tabs layout behaviour.
 *
 * Loaded as a file (not printed inside the shortcode output) so WordPress
 * content filters can't rewrite characters like && in it.
 *
 * @package Unstoppable_Restaurant
 */
(function() {
    'use strict';
    
    const menu = document.querySelector('.ur-layout-tabs');
    if (!menu) return;
    
    const tabsContainer = menu.querySelector('.ur-tabs');
    const tabsScroll = menu.querySelector('.ur-tabs__scroll');
    const tabs = menu.querySelectorAll('.ur-tab__button');
    const sections = menu.querySelectorAll('.ur-category');
    
    // Get sticky offset (for themes with fixed headers)
    function getStickyOffset() {
        const computed = getComputedStyle(tabsContainer);
        const offset = computed.getPropertyValue('--ur-sticky-offset');
        return offset ? parseInt(offset, 10) : 0;
    }
    
    // Tab click handling
    tabs.forEach(function(tab) {
        tab.addEventListener('click', function() {
            const targetId = 'panel-' + this.dataset.category;
            const target = document.getElementById(targetId);
            
            if (target) {
                // Get the tabs height and any sticky offset
                const tabsHeight = tabsContainer.offsetHeight;
                const stickyOffset = getStickyOffset();
                
                // Calculate target position: section top - tabs height - sticky offset - small gap
                const targetTop = target.getBoundingClientRect().top + window.pageYOffset;
                const scrollPosition = targetTop - tabsHeight - stickyOffset - 20;
                
                // Temporarily disable scroll observer to prevent conflicts
                isScrolling = true;
                
                window.scrollTo({
                    top: Math.max(0, scrollPosition),
                    behavior: 'smooth'
                });
                
                // Update active state immediately for better UX
                tabs.forEach(function(t) {
                    t.classList.remove('is-active');
                    t.setAttribute('aria-selected', 'false');
                });
                this.classList.add('is-active');
                this.setAttribute('aria-selected', 'true');
                
                // Re-enable scroll observer after animation
                setTimeout(function() {
                    isScrolling = false;
                }, 800);
            }
        });
    });
    
    // Scroll observer flag
    let isScrolling = false;
    
    // Update active tab on scroll
    if (sections.length && tabs.length) {
        const tabsHeight = tabsContainer.offsetHeight;
        const stickyOffset = getStickyOffset();
        
        const observer = new IntersectionObserver(function(entries) {
            if (isScrolling) return; // Skip during programmatic scroll
            
            entries.forEach(function(entry) {
                if (entry.isIntersecting) {
                    const slug = entry.target.id.replace('panel-', '');
                    
                    tabs.forEach(function(tab) {
                        const isActive = tab.dataset.category === slug;
                        tab.classList.toggle('is-active', isActive);
                        tab.setAttribute('aria-selected', isActive ? 'true' : 'false');
                        
                        // Scroll active tab into view in the horizontal scroll
                        if (isActive && tabsScroll) {
                            const tabRect = tab.getBoundingClientRect();
                            const scrollRect = tabsScroll.getBoundingClientRect();
                            
                            if (tabRect.left < scrollRect.left || tabRect.right > scrollRect.right) {
                                tab.scrollIntoView({ behavior: 'smooth', inline: 'center', block: 'nearest' });
                            }
                        }
                    });
                }
            });
        }, {
            rootMargin: '-' + (tabsHeight + stickyOffset + 40) + 'px 0px -50% 0px',
            threshold: 0
        });
        
        sections.forEach(function(section) {
            observer.observe(section);
        });
    }
    
    // Check scroll indicators
    function updateScrollIndicators() {
        if (!tabsScroll) return;
        
        const canScrollLeft = tabsScroll.scrollLeft > 0;
        const canScrollRight = tabsScroll.scrollLeft < (tabsScroll.scrollWidth - tabsScroll.clientWidth - 1);
        
        tabsContainer.classList.toggle('ur-tabs--can-scroll-left', canScrollLeft);
        tabsContainer.classList.toggle('ur-tabs--can-scroll-right', canScrollRight);
    }
    
    if (tabsScroll) {
        tabsScroll.addEventListener('scroll', updateScrollIndicators);
        window.addEventListener('resize', updateScrollIndicators);
        updateScrollIndicators();
    }
    
    // Keyboard navigation
    tabs.forEach(function(tab, index) {
        tab.addEventListener('keydown', function(e) {
            let targetIndex;
            
            if (e.key === 'ArrowLeft') {
                targetIndex = index - 1;
            } else if (e.key === 'ArrowRight') {
                targetIndex = index + 1;
            } else if (e.key === 'Home') {
                targetIndex = 0;
            } else if (e.key === 'End') {
                targetIndex = tabs.length - 1;
            }
            
            if (typeof targetIndex !== 'undefined' && tabs[targetIndex]) {
                e.preventDefault();
                tabs[targetIndex].focus();
                tabs[targetIndex].click();
            }
        });
    });
})();
