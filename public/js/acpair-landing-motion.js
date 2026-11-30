/**
 * AcPair Landing Motion Architecture
 * - Lenis (lenis.dev): Smooth wheel & anchor scrolling synced with GSAP ticker
 * - GSAP + ScrollTrigger (gsap.com): Varied directional/editorial scroll reveals across every section (once: true)
 * - Motion (motion.dev): Tactile spring hover & press micro-interactions (cards, steps, CTAs, 3D Hero phone)
 *
 * Progressive enhancement: all content remains visible by default if scripts fail or prefers-reduced-motion is active.
 */

const prefersReducedMotion =
    window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

/**
 * Split heading text into descender-safe word mask spans while preserving screen-reader text.
 * @param {HTMLElement} el
 * @returns {HTMLElement[]}
 */
function splitHeadingWords(el) {
    if (!el || el.dataset.wordsSplit === 'true') {
        return Array.from(el ? el.querySelectorAll('.ac-word-inner') : []);
    }

    const rawText = (el.textContent || '').replace(/\s+/g, ' ').trim();
    if (!rawText) return [];

    el.setAttribute('aria-label', rawText);
    el.dataset.wordsSplit = 'true';
    el.textContent = '';

    const words = rawText.split(' ');
    const fragment = document.createDocumentFragment();
    const inners = [];

    words.forEach((word, index) => {
        const mask = document.createElement('span');
        mask.className = 'ac-word-mask';
        mask.setAttribute('aria-hidden', 'true');

        const inner = document.createElement('span');
        inner.className = 'ac-word-inner';
        inner.textContent = word;

        mask.appendChild(inner);
        fragment.appendChild(mask);
        inners.push(inner);

        if (index < words.length - 1) {
            fragment.appendChild(document.createTextNode(' '));
        }
    });

    el.appendChild(fragment);
    return inners;
}

/**
 * 1. Initialize Lenis Smooth Scroll + Official GSAP ScrollTrigger Synchronization
 */
function initLenis(gsap, ScrollTrigger) {
    if (typeof window.Lenis !== 'function') return null;

    const lenis = new window.Lenis({
        duration: 1.15,
        easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
        smoothWheel: true,
        wheelMultiplier: 0.95,
        touchMultiplier: 1.4,
    });

    if (ScrollTrigger) {
        lenis.on('scroll', ScrollTrigger.update);
    }

    if (gsap && gsap.ticker) {
        gsap.ticker.add((time) => {
            lenis.raf(time * 1000);
        });
        gsap.ticker.lagSmoothing(0);
    } else {
        const raf = (time) => {
            lenis.raf(time);
            window.requestAnimationFrame(raf);
        };
        window.requestAnimationFrame(raf);
    }

    document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
        if (anchor.closest('#landingRadialNav')) return;
        anchor.addEventListener('click', (event) => {
            const href = anchor.getAttribute('href');
            if (!href || href === '#') return;
            const target = document.querySelector(href);
            if (!target) return;

            event.preventDefault();
            lenis.scrollTo(target, {
                offset: -76,
                duration: 1.1,
            });

            if (window.history && typeof window.history.pushState === 'function') {
                window.history.pushState(null, '', href);
            }
        });
    });

    return lenis;
}

/**
 * 2. Initialize GSAP + ScrollTrigger (Varied Choreographies for Every Section, once: true)
 */
function initGsapScroll(gsap, ScrollTrigger) {
    if (!gsap || !ScrollTrigger) return;

    gsap.registerPlugin(ScrollTrigger);

    const xScale = window.innerWidth < 640 ? 0.5 : 1;

    // A. Hero entrance timeline (load choreography)
    const heroHeading = document.querySelector('[data-gsap-words="hero"]');
    const heroEyebrow = document.querySelector('[data-gsap-hero-eyebrow]');
    const heroItems = document.querySelectorAll('[data-gsap-hero-item]');
    const heroPhone = document.querySelector('[data-gsap-hero-phone]');

    const heroTl = gsap.timeline({
        defaults: { ease: 'power3.out' },
    });

    if (heroEyebrow) {
        heroTl.fromTo(
            heroEyebrow,
            { x: -18 * xScale, opacity: 0 },
            { x: 0, opacity: 1, duration: 0.5, clearProps: 'transform' },
            0.05
        );
    }

    if (heroHeading) {
        const heroWords = splitHeadingWords(heroHeading);
        if (heroWords.length) {
            heroTl.fromTo(
                heroWords,
                { yPercent: 115, opacity: 0, rotateZ: 1.1 },
                {
                    yPercent: 0,
                    opacity: 1,
                    rotateZ: 0,
                    duration: 0.72,
                    stagger: 0.045,
                    clearProps: 'transform',
                },
                0.12
            );
        }
    }

    if (heroItems.length) {
        heroTl.fromTo(
            heroItems,
            { x: -14 * xScale, opacity: 0 },
            {
                x: 0,
                opacity: 1,
                duration: 0.62,
                stagger: 0.09,
                clearProps: 'transform',
            },
            0.34
        );
    }

    if (heroPhone) {
        heroTl.fromTo(
            heroPhone,
            { x: 28 * xScale, scale: 0.94, opacity: 0 },
            {
                x: 0,
                scale: 1,
                opacity: 1,
                duration: 0.84,
                clearProps: 'transform',
            },
            0.22
        );
    }

    // B. Word-by-word reveal for all section headings
    document.querySelectorAll('[data-gsap-words="scroll"]').forEach((heading) => {
        const words = splitHeadingWords(heading);
        if (!words.length) return;

        gsap.fromTo(
            words,
            { yPercent: 115, opacity: 0, rotateZ: 1.2 },
            {
                yPercent: 0,
                opacity: 1,
                rotateZ: 0,
                duration: 0.72,
                stagger: 0.055,
                ease: 'power3.out',
                clearProps: 'transform',
                scrollTrigger: {
                    trigger: heading,
                    start: 'top 87%',
                    once: true,
                },
            }
        );
    });

    // C. Single-element varied ScrollTrigger reveals (from-left, from-right, zoom-in, wipe-right, from-top)
    document.querySelectorAll('[data-gsap-reveal]').forEach((el) => {
        const type = el.getAttribute('data-gsap-reveal') || 'from-left';
        const delay = parseFloat(el.getAttribute('data-gsap-delay') || '0');
        let fromVars = { x: -24 * xScale, opacity: 0 };
        let toVars = { x: 0, opacity: 1, duration: 0.66, delay, ease: 'power3.out', clearProps: 'transform' };

        if (type === 'from-right') {
            fromVars = { x: 24 * xScale, opacity: 0 };
            toVars = { x: 0, opacity: 1, duration: 0.66, delay, ease: 'power3.out', clearProps: 'transform' };
        } else if (type === 'from-left-scale') {
            fromVars = { x: -32 * xScale, scale: 0.96, opacity: 0 };
            toVars = { x: 0, scale: 1, opacity: 1, duration: 0.76, delay, ease: 'power3.out', clearProps: 'transform' };
        } else if (type === 'from-right-scale') {
            fromVars = { x: 32 * xScale, scale: 0.96, opacity: 0 };
            toVars = { x: 0, scale: 1, opacity: 1, duration: 0.76, delay, ease: 'power3.out', clearProps: 'transform' };
        } else if (type === 'zoom-in') {
            fromVars = { scale: 0.94, opacity: 0 };
            toVars = { scale: 1, opacity: 1, duration: 0.64, delay, ease: 'power3.out', clearProps: 'transform' };
        } else if (type === 'wipe-right') {
            fromVars = { clipPath: 'inset(0 100% 0 0)', x: -12 * xScale, opacity: 0 };
            toVars = {
                clipPath: 'inset(0 0% 0 0)',
                x: 0,
                opacity: 1,
                duration: 0.78,
                delay,
                ease: 'power3.out',
                clearProps: 'transform,clipPath',
            };
        } else if (type === 'from-top') {
            fromVars = { y: -12, opacity: 0 };
            toVars = { y: 0, opacity: 1, duration: 0.58, delay, ease: 'power2.out', clearProps: 'transform' };
        }

        toVars.scrollTrigger = {
            trigger: el,
            start: 'top 89%',
            once: true,
        };

        gsap.fromTo(el, fromVars, toVars);
    });

    // D. Varied group/card choreographies (zoom-blur, stagger-left, stagger-right, fan-cards, alternate-x, split-converge)
    document.querySelectorAll('[data-gsap-group]').forEach((group) => {
        const items = Array.from(group.querySelectorAll('[data-gsap-item]'));
        if (!items.length) return;

        const mode = group.getAttribute('data-gsap-group') || 'zoom-blur';
        const stConfig = {
            trigger: group,
            start: 'top 86%',
            once: true,
        };

        if (mode === 'zoom-blur') {
            // Service cards: crisp scale + soft focus reveal
            gsap.fromTo(
                items,
                { scale: 0.93, filter: 'blur(4px)', opacity: 0 },
                {
                    scale: 1,
                    filter: 'blur(0px)',
                    opacity: 1,
                    duration: 0.66,
                    stagger: 0.075,
                    ease: 'power3.out',
                    clearProps: 'transform,filter',
                    scrollTrigger: stConfig,
                }
            );
        } else if (mode === 'stagger-left') {
            // 4 Cara Pesan steps: slide smoothly left -> right
            gsap.fromTo(
                items,
                { x: -30 * xScale, opacity: 0 },
                {
                    x: 0,
                    opacity: 1,
                    duration: 0.64,
                    stagger: 0.09,
                    ease: 'power3.out',
                    clearProps: 'transform',
                    scrollTrigger: stConfig,
                }
            );
        } else if (mode === 'stagger-right') {
            // 4 Teknisi benefit cards: slide smoothly right -> left
            gsap.fromTo(
                items,
                { x: 26 * xScale, opacity: 0 },
                {
                    x: 0,
                    opacity: 1,
                    duration: 0.64,
                    stagger: 0.08,
                    ease: 'power3.out',
                    clearProps: 'transform',
                    scrollTrigger: stConfig,
                }
            );
        } else if (mode === 'fan-cards') {
            // 3 Review cards: organic fan settle (left tilted, center zoom, right tilted)
            const tl = gsap.timeline({ scrollTrigger: stConfig });
            items.forEach((card, idx) => {
                const isLeft = idx === 0;
                const isRight = idx === items.length - 1 && items.length > 1;
                const from = isLeft
                    ? { x: -22 * xScale, rotation: -1.5, opacity: 0 }
                    : isRight
                      ? { x: 22 * xScale, rotation: 1.5, opacity: 0 }
                      : { scale: 0.93, opacity: 0 };

                tl.fromTo(
                    card,
                    from,
                    {
                        x: 0,
                        scale: 1,
                        rotation: 0,
                        opacity: 1,
                        duration: 0.72,
                        ease: 'power3.out',
                        clearProps: 'transform',
                    },
                    idx * 0.09
                );
            });
        } else if (mode === 'alternate-x') {
            // FAQ accordion items: alternating left / right horizontal slide
            const tl = gsap.timeline({ scrollTrigger: stConfig });
            items.forEach((item, idx) => {
                const dir = idx % 2 === 0 ? -1 : 1;
                tl.fromTo(
                    item,
                    { x: dir * 20 * xScale, opacity: 0 },
                    {
                        x: 0,
                        opacity: 1,
                        duration: 0.58,
                        ease: 'power3.out',
                        clearProps: 'transform',
                    },
                    idx * 0.07
                );
            });
        } else if (mode === 'split-converge') {
            // Download App cards: left card from left, right card from right converging to center
            const tl = gsap.timeline({ scrollTrigger: stConfig });
            items.forEach((card, idx) => {
                const dir = idx % 2 === 0 ? -1 : 1;
                tl.fromTo(
                    card,
                    { x: dir * 28 * xScale, opacity: 0 },
                    {
                        x: 0,
                        opacity: 1,
                        duration: 0.72,
                        ease: 'power3.out',
                        clearProps: 'transform',
                    },
                    idx * 0.06
                );
            });
        }
    });

    // E. Ultra-subtle scrubbed depth parallax on desktop phone showcase frames
    const mm = gsap.matchMedia();
    mm.add('(min-width: 1024px)', () => {
        document.querySelectorAll('[data-gsap-parallax]').forEach((el) => {
            const distance = parseFloat(el.getAttribute('data-gsap-parallax') || '12');
            gsap.fromTo(
                el,
                { y: distance },
                {
                    y: -distance,
                    ease: 'none',
                    scrollTrigger: {
                        trigger: el.closest('section') || el,
                        start: 'top bottom',
                        end: 'bottom top',
                        scrub: 1.1,
                    },
                }
            );
        });
    });

    // Refresh ScrollTrigger when FAQ accordions toggle or images finish loading
    document.querySelectorAll('.ac-faq-item').forEach((detailsEl) => {
        detailsEl.addEventListener('toggle', () => {
            ScrollTrigger.refresh();
        });
    });

    window.addEventListener('load', () => {
        ScrollTrigger.refresh();
    });
}

/**
 * 3. Initialize Motion (motion.dev) strictly for Spring Hover & Press Micro-Interactions
 */
async function initMotion() {
    let motionMod;
    try {
        motionMod = await import('https://cdn.jsdelivr.net/npm/motion@12/+esm');
    } catch {
        return;
    }

    const { animate, hover, press } = motionMod;
    if (typeof animate !== 'function' || typeof hover !== 'function') return;

    document.documentElement.classList.add('ac-motion-ready');

    // 1. Service, Technician Benefit, Review & Download Cards: gentle spring lift
    document.querySelectorAll('[data-motion-hover]').forEach((card) => {
        hover(card, () => {
            animate(
                card,
                { y: -5, scale: 1.012 },
                { type: 'spring', stiffness: 360, damping: 24 }
            );
            return () => {
                animate(
                    card,
                    { y: 0, scale: 1 },
                    { type: 'spring', stiffness: 320, damping: 26 }
                );
            };
        });
    });

    // 2. "Cara Pesan" Step Cards: crisp horizontal spring nudge on hover
    document.querySelectorAll('[data-motion-step]').forEach((stepCard) => {
        hover(stepCard, () => {
            animate(
                stepCard,
                { x: 5 },
                { type: 'spring', stiffness: 420, damping: 26 }
            );
            return () => {
                animate(
                    stepCard,
                    { x: 0 },
                    { type: 'spring', stiffness: 380, damping: 28 }
                );
            };
        });
    });

    // 3. CTA Buttons: spring hover & tactile press
    document.querySelectorAll('[data-motion-btn]').forEach((btn) => {
        hover(btn, () => {
            animate(
                btn,
                { y: -1.5, scale: 1.022 },
                { type: 'spring', stiffness: 440, damping: 24 }
            );
            return () => {
                animate(
                    btn,
                    { y: 0, scale: 1 },
                    { type: 'spring', stiffness: 380, damping: 26 }
                );
            };
        });

        if (typeof press === 'function') {
            press(btn, () => {
                animate(
                    btn,
                    { scale: 0.975 },
                    { type: 'spring', stiffness: 520, damping: 28 }
                );
                return () => {
                    animate(
                        btn,
                        { scale: 1 },
                        { type: 'spring', stiffness: 420, damping: 24 }
                    );
                };
            });
        }
    });

    // 4. Flat Showcase iPhone Mockups (Cara Pesan & Teknisi): subtle physical hover float
    document.querySelectorAll('[data-motion-phone]').forEach((phoneWrap) => {
        hover(phoneWrap, () => {
            animate(
                phoneWrap,
                { y: -4, scale: 1.01 },
                { type: 'spring', stiffness: 280, damping: 22 }
            );
            return () => {
                animate(
                    phoneWrap,
                    { y: 0, scale: 1 },
                    { type: 'spring', stiffness: 260, damping: 24 }
                );
            };
        });
    });

    // 5. Hero 3D Angled iPhone 15 Pro Max: gently pivots toward reader on hover (listener on outer scene prevents edge flicker)
    document.querySelectorAll('.ac-iphone-3d-scene').forEach((scene) => {
        const body = scene.querySelector('[data-motion-hero-3d]');
        if (!body) return;

        const getRestPose = () =>
            window.innerWidth < 640
                ? { rotateX: 4, rotateY: -14, rotateZ: 6, scale: 1 }
                : { rotateX: 5, rotateY: -21, rotateZ: 9.5, scale: 1 };

        const getHoverPose = () =>
            window.innerWidth < 640
                ? { rotateX: 1.5, rotateY: -5, rotateZ: 2, scale: 1.02 }
                : { rotateX: 2, rotateY: -7.5, rotateZ: 2.5, scale: 1.028 };

        hover(scene, () => {
            animate(body, getHoverPose(), {
                type: 'spring',
                stiffness: 230,
                damping: 22,
            });
            return () => {
                animate(body, getRestPose(), {
                    type: 'spring',
                    stiffness: 200,
                    damping: 22,
                });
            };
        });
    });
}

/**
 * 4. Quarter-Circle Radial Mobile & Tablet Navigation (< 1024px)
 * Expands a white circular surface from a tiny dot at the exact top-right hamburger center,
 * then reveals navigation items staggered inside the quarter-circle arc.
 */
function initRadialMenu(gsap, lenis) {
    const openBtn = document.getElementById('landingMenuBtn');
    const closeBtn = document.getElementById('landingMenuCloseBtn');
    const navRoot = document.getElementById('landingRadialNav');
    if (!openBtn || !navRoot) return;

    const backdrop = navRoot.querySelector('[data-radial-backdrop]');
    const circle = navRoot.querySelector('[data-radial-circle]');
    const items = Array.from(navRoot.querySelectorAll('[data-radial-item]'));
    const navLinks = Array.from(navRoot.querySelectorAll('a[href^="#"]'));

    let isOpen = false;
    let activeTl = null;
    const useGsap = Boolean(gsap) && !prefersReducedMotion;

    if (!useGsap) {
        navRoot.classList.add('is-instant');
    }

    function syncOriginToHamburger() {
        const rect = openBtn.getBoundingClientRect();
        if (!rect.width) return;

        if (circle) {
            circle.style.left = rect.left + rect.width / 2 + 'px';
            circle.style.top = rect.top + rect.height / 2 + 'px';
        }
        if (closeBtn) {
            closeBtn.style.left = rect.left + 'px';
            closeBtn.style.top = rect.top + 'px';
            closeBtn.style.right = 'auto';
        }
    }

    function openMenu() {
        if (isOpen) return;
        isOpen = true;

        syncOriginToHamburger();
        navRoot.classList.add('is-active');
        navRoot.setAttribute('aria-hidden', 'false');
        openBtn.setAttribute('aria-expanded', 'true');

        if (lenis && typeof lenis.stop === 'function') {
            lenis.stop();
        } else {
            document.body.style.overflow = 'hidden';
        }

        if (!useGsap) {
            if (closeBtn) closeBtn.focus({ preventScroll: true });
            return;
        }

        if (activeTl) activeTl.kill();

        activeTl = gsap.timeline({
            onComplete: () => {
                if (closeBtn) closeBtn.focus({ preventScroll: true });
            },
        });

        activeTl
            .fromTo(backdrop, { opacity: 0 }, { opacity: 1, duration: 0.3, ease: 'power2.out' }, 0)
            .fromTo(
                circle,
                { scale: 0.03 },
                { scale: 1, duration: 0.52, ease: 'power3.out' },
                0
            )
            .fromTo(
                closeBtn,
                { opacity: 0, scale: 0.65, rotation: -90 },
                { opacity: 1, scale: 1, rotation: 0, duration: 0.32, ease: 'power3.out' },
                0.1
            )
            .fromTo(
                items,
                { opacity: 0, x: 20 },
                { opacity: 1, x: 0, duration: 0.34, stagger: 0.055, ease: 'power3.out' },
                0.22
            );
    }

    function closeMenu(onAfterClose) {
        if (!isOpen) {
            if (typeof onAfterClose === 'function') onAfterClose();
            return;
        }
        isOpen = false;
        openBtn.setAttribute('aria-expanded', 'false');

        const finishClose = () => {
            navRoot.classList.remove('is-active');
            navRoot.setAttribute('aria-hidden', 'true');

            if (lenis && typeof lenis.start === 'function') {
                lenis.start();
            } else {
                document.body.style.overflow = '';
            }

            if (typeof onAfterClose === 'function') {
                onAfterClose();
            } else {
                openBtn.focus({ preventScroll: true });
            }
        };

        if (!useGsap) {
            finishClose();
            return;
        }

        if (activeTl) activeTl.kill();

        activeTl = gsap.timeline({ onComplete: finishClose });
        activeTl
            .to(items, { opacity: 0, x: 14, duration: 0.16, stagger: 0.025, ease: 'power2.in' }, 0)
            .to(closeBtn, { opacity: 0, scale: 0.7, rotation: 90, duration: 0.2, ease: 'power2.in' }, 0.04)
            .to(circle, { scale: 0, duration: 0.36, ease: 'power3.in' }, 0.08)
            .to(backdrop, { opacity: 0, duration: 0.28, ease: 'power2.in' }, 0.1);
    }

    openBtn.addEventListener('click', openMenu);
    if (closeBtn) closeBtn.addEventListener('click', () => closeMenu());
    if (backdrop) backdrop.addEventListener('click', () => closeMenu());

    navLinks.forEach((link) => {
        link.addEventListener('click', (event) => {
            const href = link.getAttribute('href');
            const target = href && href !== '#' ? document.querySelector(href) : null;
            if (!target) {
                closeMenu();
                return;
            }

            event.preventDefault();
            closeMenu(() => {
                if (lenis && typeof lenis.scrollTo === 'function') {
                    lenis.scrollTo(target, { offset: -76, duration: 1.05 });
                } else {
                    target.scrollIntoView({ behavior: prefersReducedMotion ? 'auto' : 'smooth' });
                }
                if (window.history && typeof window.history.pushState === 'function') {
                    window.history.pushState(null, '', href);
                }
            });
        });
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && isOpen) {
            closeMenu();
        }
    });

    window.addEventListener('resize', () => {
        if (isOpen && window.innerWidth >= 1024) {
            closeMenu();
        } else if (isOpen) {
            syncOriginToHamburger();
        }
    });
}

/**
 * 5. Ide 4: 2px Scroll Progress Bar & Liquid Glass Active Section Highlight (Scroll-Spy)
 * Glides a refractive liquid-glass pill smoothly behind the active section link on desktop,
 * and keeps the matching link highlighted inside the mobile/tablet 1/4-circle radial menu.
 */
function initScrollProgressAndGlassSpy(gsap, ScrollTrigger) {
    const progressBar = document.getElementById('landingScrollProgress');
    const desktopNav = document.getElementById('landingDesktopNav');
    const glassPill = document.getElementById('landingNavGlass');
    const allNavLinks = Array.from(document.querySelectorAll('[data-nav-section]'));
    const sectionIds = ['layanan', 'cara-kerja', 'teknisi', 'faq'];

    // A. 2px Scroll Progress Bar synced with GSAP ScrollTrigger + Lenis
    if (progressBar) {
        if (gsap && ScrollTrigger && !prefersReducedMotion) {
            gsap.to(progressBar, {
                scaleX: 1,
                ease: 'none',
                scrollTrigger: {
                    trigger: document.documentElement,
                    start: 'top top',
                    end: 'bottom bottom',
                    scrub: 0.12,
                },
            });
        } else {
            const updateNativeProgress = () => {
                const max = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
                const pct = Math.max(0, Math.min(1, window.scrollY / max));
                progressBar.style.transform = 'scaleX(' + pct.toFixed(4) + ')';
            };
            window.addEventListener('scroll', updateNativeProgress, { passive: true });
            updateNativeProgress();
        }
    }

    if (!allNavLinks.length) return;

    let currentSection = null;
    let glassVisible = false;

    function positionLiquidGlass(sectionId, instant) {
        if (!glassPill || !desktopNav) return;

        const targetLink = sectionId
            ? desktopNav.querySelector('[data-nav-section="' + sectionId + '"]')
            : null;

        if (!targetLink || targetLink.offsetWidth === 0) {
            if (glassVisible) {
                glassVisible = false;
                if (gsap && !prefersReducedMotion && !instant) {
                    gsap.to(glassPill, {
                        opacity: 0,
                        scale: 0.92,
                        duration: 0.24,
                        ease: 'power2.out',
                        overwrite: 'auto',
                    });
                } else {
                    glassPill.style.opacity = '0';
                }
            }
            return;
        }

        const x = targetLink.offsetLeft;
        const w = targetLink.offsetWidth;

        if (gsap && !prefersReducedMotion && !instant) {
            if (!glassVisible) {
                // Snap position before blooming in so pill never flies from left edge
                gsap.set(glassPill, { x, width: w, scale: 0.92, opacity: 0 });
                gsap.to(glassPill, {
                    opacity: 1,
                    scale: 1,
                    duration: 0.3,
                    ease: 'power3.out',
                    overwrite: 'auto',
                });
            } else {
                gsap.to(glassPill, {
                    x,
                    width: w,
                    opacity: 1,
                    scale: 1,
                    duration: 0.42,
                    ease: 'power3.out',
                    overwrite: 'auto',
                });
            }
        } else {
            glassPill.style.transform = 'translate3d(' + x + 'px, 0, 0)';
            glassPill.style.width = w + 'px';
            glassPill.style.opacity = '1';
        }

        glassVisible = true;
    }

    function setActiveSection(sectionId, instant) {
        if (currentSection === sectionId && !instant) return;
        currentSection = sectionId;

        allNavLinks.forEach((link) => {
            const active = link.getAttribute('data-nav-section') === sectionId;
            link.classList.toggle('is-active', active);
            if (active) {
                link.setAttribute('aria-current', 'location');
            } else {
                link.removeAttribute('aria-current');
            }
        });

        positionLiquidGlass(sectionId, instant);
    }

    // B. Track active section via ScrollTrigger (or native scroll fallback)
    if (gsap && ScrollTrigger) {
        sectionIds.forEach((id, idx) => {
            const sec = document.getElementById(id);
            if (!sec) return;

            ScrollTrigger.create({
                trigger: sec,
                start: 'top 44%',
                end: 'bottom 44%',
                onEnter: () => setActiveSection(id, false),
                onEnterBack: () => setActiveSection(id, false),
                onLeaveBack: () => {
                    if (idx === 0) {
                        setActiveSection(null, false);
                    } else {
                        setActiveSection(sectionIds[idx - 1], false);
                    }
                },
            });
        });

        // Clear highlight cleanly if scrolled back into Hero above #layanan
        const firstSec = document.getElementById(sectionIds[0]);
        if (firstSec) {
            ScrollTrigger.create({
                trigger: firstSec,
                start: 'top 44%',
                onLeaveBack: () => setActiveSection(null, false),
            });
        }
    } else {
        const computeActive = () => {
            const threshold = window.innerHeight * 0.42;
            let found = null;
            sectionIds.forEach((id) => {
                const sec = document.getElementById(id);
                if (sec && sec.getBoundingClientRect().top <= threshold) {
                    found = id;
                }
            });
            setActiveSection(found, false);
        };
        window.addEventListener('scroll', computeActive, { passive: true });
        computeActive();
    }

    // Re-align liquid glass pill on window resize or font load
    window.addEventListener('resize', () => {
        if (currentSection) {
            positionLiquidGlass(currentSection, true);
        }
    });

    if (document.fonts && document.fonts.ready) {
        document.fonts.ready.then(() => {
            if (currentSection) positionLiquidGlass(currentSection, true);
        });
    }
}

function bootLandingMotion() {
    const gsap = window.gsap || null;
    const ScrollTrigger = window.ScrollTrigger || null;
    let lenis = null;

    if (!prefersReducedMotion) {
        lenis = initLenis(gsap, ScrollTrigger);
        initGsapScroll(gsap, ScrollTrigger);
        initMotion();
    }

    // Always initialize mobile/tablet quarter-circle radial menu & scroll progress/spy
    initRadialMenu(gsap, lenis);
    initScrollProgressAndGlassSpy(gsap, ScrollTrigger);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', bootLandingMotion);
} else {
    bootLandingMotion();
}
