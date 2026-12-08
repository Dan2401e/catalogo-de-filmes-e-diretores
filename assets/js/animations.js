(() => {
    const motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
    const hasMotionLibraries = window.gsap && window.ScrollTrigger;

    // With reduced motion or a blocked CDN, leave native scrolling and all content intact.
    if (motionPreference.matches || !hasMotionLibraries) return;

    const { gsap, ScrollTrigger } = window;
    gsap.registerPlugin(ScrollTrigger);

    let lenis = null;
    const updateLenis = (time) => lenis?.raf(time * 1000);
    if (window.Lenis) {
        lenis = new window.Lenis({
            autoRaf: false,
            lerp: 0.09,
            smoothWheel: true,
            syncTouch: false,
            anchors: true,
        });

        lenis.on('scroll', ScrollTrigger.update);
        gsap.ticker.add(updateLenis);
        gsap.ticker.lagSmoothing(0);
    }

    // Batch cards as they enter the viewport instead of animating the whole page at once.
    const revealInBatches = (selector, batchMax = 5) => {
        const elements = gsap.utils.toArray(selector);
        if (!elements.length) return;

        ScrollTrigger.batch(elements, {
            start: 'top 91%',
            once: true,
            interval: 0.08,
            batchMax,
            onEnter: (batch) => gsap.fromTo(batch,
                { autoAlpha: 0, y: 24, scale: 0.985 },
                {
                    autoAlpha: 1,
                    y: 0,
                    scale: 1,
                    duration: 0.58,
                    stagger: 0.075,
                    ease: 'power2.out',
                    clearProps: 'opacity,visibility,transform',
                    overwrite: 'auto',
                }
            ),
        });
    };

    revealInBatches('.tmdb-grid > .tmdb-card', 5);
    revealInBatches('.director-strip .director-chip', 4);
    revealInBatches('.cast-grid > .cast-card', 4);
    revealInBatches('.detail-section > h2', 3);

    const filterPanel = document.querySelector('.filter-panel');
    if (filterPanel) {
        gsap.fromTo(filterPanel,
            { autoAlpha: 0, y: 12 },
            { autoAlpha: 1, y: 0, duration: 0.45, delay: 0.08, ease: 'power2.out', clearProps: 'opacity,visibility,transform' }
        );
    }

    // Detail pages: bring the copy in as a short reading sequence and add restrained poster depth.
    const detailsLayout = document.querySelector('.details-layout');
    if (detailsLayout) {
        const detailsContent = detailsLayout.querySelectorAll('.details-content > *');
        gsap.fromTo(detailsContent,
            { autoAlpha: 0, y: 18 },
            { autoAlpha: 1, y: 0, duration: 0.55, stagger: 0.065, ease: 'power2.out', clearProps: 'opacity,visibility,transform' }
        );

        const poster = detailsLayout.querySelector('.details-poster');
        if (poster && !window.matchMedia('(max-width: 700px)').matches) {
            gsap.to(poster, {
                yPercent: -5,
                ease: 'none',
                scrollTrigger: {
                    trigger: detailsLayout,
                    start: 'top bottom',
                    end: 'bottom top',
                    scrub: 0.6,
                },
            });
        }
    }

    const personHero = document.querySelector('.person-hero');
    if (personHero) {
        const portrait = personHero.querySelector('img');
        const copy = personHero.querySelectorAll(':scope > div > *');
        gsap.fromTo(copy,
            { autoAlpha: 0, y: 18 },
            { autoAlpha: 1, y: 0, duration: 0.55, stagger: 0.07, ease: 'power2.out', clearProps: 'opacity,visibility,transform' }
        );

        if (portrait && !window.matchMedia('(max-width: 700px)').matches) {
            gsap.to(portrait, {
                y: -18,
                ease: 'none',
                scrollTrigger: {
                    trigger: personHero,
                    start: 'top bottom',
                    end: 'bottom top',
                    scrub: 0.7,
                },
            });
        }
    }

    // Keep the existing sticky header; only deepen its surface slightly after scrolling.
    ScrollTrigger.create({
        start: 24,
        onEnter: () => document.querySelector('.topbar')?.classList.add('is-scrolled'),
        onLeaveBack: () => document.querySelector('.topbar')?.classList.remove('is-scrolled'),
    });

    ScrollTrigger.refresh();

    window.CineAnimations = {
        removeCard(card) {
            if (!card || motionPreference.matches) return Promise.resolve();
            return new Promise((resolve) => {
                gsap.to(card, {
                    autoAlpha: 0,
                    y: -10,
                    scale: 0.98,
                    duration: 0.24,
                    ease: 'power2.in',
                    clearProps: 'all',
                    onComplete: resolve,
                });
            });
        },
    };

    // Do not keep an animation ticker alive if the user changes the OS motion preference.
    motionPreference.addEventListener?.('change', (event) => {
        if (!event.matches) return;
        gsap.globalTimeline.getChildren(true, true, true).forEach((animation) => animation.progress(1));
        ScrollTrigger.getAll().forEach((trigger) => trigger.kill());
        lenis?.destroy();
        gsap.ticker.remove(updateLenis);
        lenis = null;
    });
})();
