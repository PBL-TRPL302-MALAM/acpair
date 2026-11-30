/**
 * AcPair Landing Interactive Cursor & Scroll Demo Player
 * Simulates smooth cursor movement, tap ripple, shared-page vertical scroll
 * with pinned header/footer (Steps 3 -> 4), and iOS scrollbar feedback.
 */
(function () {
    'use strict';

    var prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var activeScrollUpdaters = [];

    function createDemoPlayer(root) {
        var configEl = root.querySelector('script[data-demo-config]');
        if (!configEl) return;

        var steps = [];
        try {
            steps = JSON.parse(configEl.textContent || '[]');
        } catch (err) {
            return;
        }
        if (!Array.isArray(steps) || steps.length < 2) return;

        var slideElements = Array.prototype.slice.call(root.querySelectorAll('[data-demo-slide]'));
        var slideMap = {};
        slideElements.forEach(function (el) {
            var key = el.getAttribute('data-demo-slide');
            if (key) slideMap[key] = el;
        });

        var cursor = root.querySelector('[data-demo-cursor]');
        var ripple = root.querySelector('[data-demo-ripple]');
        var feedbackOverlay = root.querySelector('[data-order-feedback]');
        var toggleBtn = root.querySelector('[data-demo-toggle]');
        var toggleLabel = root.querySelector('[data-demo-toggle-label]');
        var captionEl = root.querySelector('[data-demo-caption]');
        var stepTriggers = Array.prototype.slice.call(root.querySelectorAll('[data-demo-goto]'));

        var playerId = root.getAttribute('data-demo-player');
        if (playerId) {
            var externalTriggers = Array.prototype.slice.call(
                document.querySelectorAll('[data-demo-target="' + playerId + '"]')
            );
            stepTriggers = stepTriggers.concat(externalTriggers);
        }

        var currentIndex = 0;
        var currentSlideKey = null;
        var isPlaying = !prefersReducedMotion;
        var isVisible = false;
        var timers = [];
        var scrollHideTimer = null;

        function clearTimers() {
            while (timers.length) {
                window.clearTimeout(timers.pop());
            }
        }

        function schedule(fn, delay) {
            var id = window.setTimeout(fn, delay);
            timers.push(id);
            return id;
        }

        function getScrollMetrics(slideEl) {
            var viewport = slideEl ? slideEl.querySelector('[data-scroll-viewport]') : null;
            var body = slideEl ? slideEl.querySelector('[data-scroll-body]') : null;
            var track = slideEl ? slideEl.querySelector('[data-scroll-track]') : null;
            var thumb = slideEl ? slideEl.querySelector('[data-scroll-thumb]') : null;
            if (!viewport || !body) return null;
            return { viewport: viewport, body: body, track: track, thumb: thumb };
        }

        function applyScrollPosition(slideEl, percent, animate) {
            var m = getScrollMetrics(slideEl);
            if (!m) return;

            var clamped = Math.max(0, Math.min(100, Number(percent) || 0));
            var prevPercent = parseFloat(slideEl.getAttribute('data-current-scroll') || '0');
            slideEl.setAttribute('data-current-scroll', String(clamped));

            var shouldAnimate = Boolean(animate) && !prefersReducedMotion && Math.abs(prevPercent - clamped) > 0.1;

            m.body.classList.toggle('is-smooth-scroll', shouldAnimate);
            if (m.thumb) {
                m.thumb.classList.toggle('is-smooth-scroll', shouldAnimate);
            }

            if (!shouldAnimate) {
                void m.body.offsetWidth;
            }

            // Compute exact pixel distance when image is loaded, with precise percentage fallback
            var maxScrollPx = Math.max(0, m.body.offsetHeight - m.viewport.clientHeight);
            if (maxScrollPx > 2) {
                var yPx = (clamped / 100) * maxScrollPx;
                m.body.style.transform = 'translate3d(0, -' + yPx.toFixed(2) + 'px, 0)';
            } else {
                var fallbackPct = (clamped / 100) * 38.27;
                m.body.style.transform = 'translate3d(0, -' + fallbackPct.toFixed(3) + '%, 0)';
            }

            if (m.thumb && m.track) {
                var maxThumbTravel = Math.max(0, m.track.clientHeight - m.thumb.offsetHeight);
                if (maxThumbTravel > 2) {
                    var thumbY = (clamped / 100) * maxThumbTravel;
                    m.thumb.style.transform = 'translate3d(0, ' + thumbY.toFixed(2) + 'px, 0)';
                } else {
                    var thumbPct = (clamped / 100) * 115;
                    m.thumb.style.transform = 'translate3d(0, ' + thumbPct.toFixed(1) + '%, 0)';
                }

                if (shouldAnimate) {
                    m.track.classList.add('is-visible');
                    if (scrollHideTimer) window.clearTimeout(scrollHideTimer);
                    scrollHideTimer = window.setTimeout(function () {
                        m.track.classList.remove('is-visible');
                    }, 1250);
                } else {
                    m.track.classList.remove('is-visible');
                }
            }
        }

        // Re-sync scroll pixel math cleanly when stitched image loads or viewport resizes
        slideElements.forEach(function (slideEl) {
            var bodyImg = slideEl.querySelector('[data-scroll-body]');
            if (bodyImg) {
                var syncScroll = function () {
                    var pos = parseFloat(slideEl.getAttribute('data-current-scroll') || '0');
                    applyScrollPosition(slideEl, pos, false);
                };
                if (!bodyImg.complete) {
                    bodyImg.addEventListener('load', syncScroll);
                }
                activeScrollUpdaters.push(syncScroll);
            }
        });

        function updateToggleUI() {
            if (!toggleBtn) return;
            toggleBtn.setAttribute('aria-pressed', isPlaying ? 'true' : 'false');
            if (toggleLabel) {
                var compact = toggleLabel.getAttribute('data-compact-label') === 'true';
                toggleLabel.textContent = isPlaying
                    ? (compact ? 'Jeda' : 'Jeda Demo')
                    : (compact ? 'Putar' : 'Putar Demo');
            }
            var iconPause = toggleBtn.querySelector('[data-icon-pause]');
            var iconPlay = toggleBtn.querySelector('[data-icon-play]');
            if (iconPause && iconPlay) {
                iconPause.classList.toggle('hidden', !isPlaying);
                iconPlay.classList.toggle('hidden', isPlaying);
            }
        }

        function updateStepTriggers(idx) {
            var activeStep = steps[idx];
            var durationMs = (activeStep && activeStep.duration) ? activeStep.duration : 2950;

            stepTriggers.forEach(function (el) {
                var targetIdx = parseInt(el.getAttribute('data-demo-goto') || el.getAttribute('data-step-index'), 10);
                var active = targetIdx === idx;
                el.classList.toggle('is-active', active);
                el.setAttribute('aria-current', active ? 'step' : 'false');

                var bar = el.querySelector('[data-demo-progress]');
                if (bar) {
                    bar.classList.remove('is-running');
                    bar.style.setProperty('--ac-step-duration', durationMs + 'ms');
                    bar.style.width = '0%';
                    if (active && isPlaying && isVisible) {
                        void bar.offsetWidth;
                        bar.classList.add('is-running');
                    } else if (active) {
                        bar.style.width = '100%';
                    }
                }
            });
        }

        function setFeedbackVisible(shown) {
            if (!feedbackOverlay) return;
            feedbackOverlay.classList.toggle('is-shown', Boolean(shown));
            feedbackOverlay.setAttribute('aria-hidden', shown ? 'false' : 'true');
        }

        function goToStep(nextIdx, options) {
            var opts = options || {};
            currentIndex = (nextIdx + steps.length) % steps.length;
            var step = steps[currentIndex];
            if (!step) return;

            setFeedbackVisible(false);

            var nextSlideKey = step.slide;
            var nextSlideEl = slideMap[nextSlideKey];
            var prevSlideKey = currentSlideKey;
            var sameSlide = Boolean(prevSlideKey && prevSlideKey === nextSlideKey);

            if (!sameSlide) {
                // Pre-position scroll before slide enters so there is zero jump
                if (nextSlideEl) {
                    applyScrollPosition(nextSlideEl, step.scrollPos || 0, false);
                }

                slideElements.forEach(function (el) {
                    var key = el.getAttribute('data-demo-slide');
                    el.classList.remove('is-active', 'is-exiting');
                    if (key === nextSlideKey) {
                        el.classList.add('is-active');
                    } else if (key === prevSlideKey) {
                        el.classList.add('is-exiting');
                    }
                });
                currentSlideKey = nextSlideKey;
            } else if (nextSlideEl) {
                // Same page (e.g. Step 3 <-> Step 4): smoothly scroll vertically without changing slide
                applyScrollPosition(nextSlideEl, step.scrollPos || 0, !opts.instantScroll);
            }

            if (captionEl && step.caption) {
                captionEl.textContent = step.caption;
            }

            updateStepTriggers(currentIndex);
        }

        function resetRipple() {
            if (!ripple) return;
            ripple.classList.remove('is-bursting');
            void ripple.offsetWidth;
        }

        function hideCursor() {
            if (!cursor) return;
            cursor.classList.remove('is-visible', 'is-pressing', 'is-dragging');
        }

        function runStepCycle() {
            clearTimers();
            if (!isPlaying || !isVisible) return;

            var step = steps[currentIndex];
            if (!step) return;

            var activeSlideEl = slideMap[step.slide];
            var startX = Number(step.startX != null ? step.startX : 50);
            var startY = Number(step.startY != null ? step.startY : 50);
            var targetX = Number(step.targetX != null ? step.targetX : 70);
            var targetY = Number(step.targetY != null ? step.targetY : 92);
            var gesture = step.gesture || 'tap';
            var duration = Number(step.duration || 2950);

            updateStepTriggers(currentIndex);

            if (cursor && !prefersReducedMotion) {
                cursor.style.transition = 'none';
                cursor.style.left = startX + '%';
                cursor.style.top = startY + '%';
                cursor.classList.remove('is-pressing', 'is-dragging');
                void cursor.offsetWidth;
                cursor.style.transition = '';

                if (gesture === 'scroll_down') {
                    // Only reset instantly if slide isn't already positioned at top (preserves smooth scroll-up from Step 4 -> 3)
                    if (activeSlideEl && parseFloat(activeSlideEl.getAttribute('data-current-scroll') || '0') !== 0) {
                        applyScrollPosition(activeSlideEl, 0, false);
                    }

                    // 1. Appear on lower map area after brief reading pause
                    schedule(function () {
                        cursor.classList.add('is-visible');
                    }, 520);

                    // 2. Press & drag upward while page content smoothly scrolls downward
                    schedule(function () {
                        cursor.classList.add('is-pressing', 'is-dragging');
                        cursor.style.left = targetX + '%';
                        cursor.style.top = targetY + '%';
                    }, 940);

                    schedule(function () {
                        if (activeSlideEl) {
                            applyScrollPosition(activeSlideEl, 100, true);
                        }
                    }, 1020);

                    // 3. Release finger at end of swipe
                    schedule(function () {
                        cursor.classList.remove('is-pressing', 'is-dragging');
                    }, 1820);

                    // 4. Fade cursor out as Step 4 bottom content settles
                    schedule(function () {
                        cursor.classList.remove('is-visible');
                    }, 2200);
                } else {
                    // Standard Tap Gesture
                    schedule(function () {
                        cursor.classList.add('is-visible');
                    }, 550);

                    schedule(function () {
                        cursor.style.left = targetX + '%';
                        cursor.style.top = targetY + '%';
                    }, 950);

                    schedule(function () {
                        cursor.classList.add('is-pressing');
                        if (ripple) {
                            ripple.style.left = targetX + '%';
                            ripple.style.top = targetY + '%';
                            resetRipple();
                            ripple.classList.add('is-bursting');
                        }
                    }, 1860);

                    schedule(function () {
                        cursor.classList.remove('is-pressing');
                    }, 2100);

                    if (step.showFeedback && feedbackOverlay) {
                        schedule(function () {
                            cursor.classList.remove('is-visible');
                        }, 2140);

                        // Pop in native "Pesanan Berhasil Dibuat" confirmation overlay right after tapping Konfirmasi Pesanan
                        schedule(function () {
                            setFeedbackVisible(true);
                            if (captionEl && step.feedbackCaption) {
                                captionEl.textContent = step.feedbackCaption;
                            }
                        }, 2220);

                        // Smoothly dismiss right before restarting cycle from Step 01
                        schedule(function () {
                            setFeedbackVisible(false);
                        }, Math.max(2500, duration - 220));
                    } else {
                        schedule(function () {
                            cursor.classList.remove('is-visible');
                        }, 2460);
                    }
                }
            } else if (gesture === 'scroll_down' && activeSlideEl) {
                schedule(function () {
                    applyScrollPosition(activeSlideEl, 100, true);
                }, 1000);
            } else if (step.showFeedback && feedbackOverlay) {
                schedule(function () {
                    setFeedbackVisible(true);
                    if (captionEl && step.feedbackCaption) {
                        captionEl.textContent = step.feedbackCaption;
                    }
                }, 1400);
                schedule(function () {
                    setFeedbackVisible(false);
                }, Math.max(1800, duration - 220));
            }

            // Advance seamlessly to next step
            schedule(function () {
                goToStep(currentIndex + 1);
                runStepCycle();
            }, duration);
        }

        // Direct step navigation (clicking 01-04 cards or pill buttons)
        stepTriggers.forEach(function (el) {
            el.addEventListener('click', function () {
                var idx = parseInt(el.getAttribute('data-demo-goto') || el.getAttribute('data-step-index'), 10);
                if (isNaN(idx)) return;
                var prevSlide = steps[currentIndex] ? steps[currentIndex].slide : null;
                var nextSlide = steps[idx] ? steps[idx].slide : null;
                var sameSlideJump = Boolean(prevSlide && nextSlide && prevSlide === nextSlide && idx !== currentIndex);

                clearTimers();
                hideCursor();
                goToStep(idx);
                if (isPlaying && isVisible) {
                    if (sameSlideJump) {
                        // Let the smooth vertical scroll settle visibly before starting next cursor cycle
                        schedule(runStepCycle, 700);
                    } else {
                        runStepCycle();
                    }
                }
            });
        });

        // Play / Pause toggle
        if (toggleBtn) {
            toggleBtn.addEventListener('click', function () {
                isPlaying = !isPlaying;
                updateToggleUI();
                clearTimers();
                if (!isPlaying) hideCursor();
                updateStepTriggers(currentIndex);
                if (isPlaying && isVisible) {
                    runStepCycle();
                }
            });
        }

        // Autoplay only while visible in viewport
        if ('IntersectionObserver' in window) {
            var observer = new IntersectionObserver(function (entries) {
                entries.forEach(function (entry) {
                    isVisible = entry.isIntersecting;
                    if (isVisible && isPlaying) {
                        runStepCycle();
                    } else {
                        clearTimers();
                        hideCursor();
                    }
                });
            }, { threshold: 0.25 });
            observer.observe(root);
        } else {
            isVisible = true;
            if (isPlaying) runStepCycle();
        }

        updateToggleUI();
        goToStep(0, { instantScroll: true });
    }

    var resizeTimer = null;
    window.addEventListener('resize', function () {
        if (resizeTimer) window.clearTimeout(resizeTimer);
        resizeTimer = window.setTimeout(function () {
            activeScrollUpdaters.forEach(function (fn) { fn(); });
        }, 120);
    });

    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('[data-demo-player]').forEach(createDemoPlayer);
    });
})();
