// MovieReview - main.js
document.addEventListener('DOMContentLoaded', function () {
    // Subtle frosted-glass refraction shift on scroll
    var siteHeader = document.getElementById('siteHeader');
    if (siteHeader) {
        var syncHeaderScroll = function () {
            siteHeader.classList.toggle('is-scrolled', window.scrollY > 12);
        };
        syncHeaderScroll();
        window.addEventListener('scroll', syncHeaderScroll, { passive: true });
    }

    // Home trailer: do not load the player until the visitor selects Play Trailer.
    var trailerModal = document.getElementById('homeTrailerModal');
    var trailerFrame = document.getElementById('homeTrailerFrame');
    var trailerTitle = document.getElementById('homeTrailerTitle');
    var closeTrailer = function () {
        if (!trailerModal) { return; }
        trailerModal.classList.remove('is-open');
        trailerModal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('trailer-open');
        if (trailerFrame) { trailerFrame.src = ''; }
    };
    document.querySelectorAll('.home-video-play').forEach(function (button) {
        button.addEventListener('click', function () {
            if (!trailerModal || !trailerFrame || !button.dataset.trailerId) { return; }
            trailerFrame.src = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(button.dataset.trailerId) + '?autoplay=1&mute=1&playsinline=1&rel=0';
            if (trailerTitle) { trailerTitle.textContent = button.dataset.trailerTitle + ' trailer'; }
            trailerModal.classList.add('is-open');
            trailerModal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('trailer-open');
        });
    });
    if (trailerModal) {
        trailerModal.querySelectorAll('[data-trailer-close]').forEach(function (control) { control.addEventListener('click', closeTrailer); });
        document.addEventListener('keydown', function (event) { if (event.key === 'Escape' && trailerModal.classList.contains('is-open')) { closeTrailer(); } });
    }
    if (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        document.querySelectorAll('.home-video-hero-media').forEach(function (video) { video.pause(); });
    }

    // Smooth page transitions for internal navigation. Hash links and forms are excluded.
    document.body.classList.add('page-ready');
    document.querySelectorAll('a[href]').forEach(function (link) {
        link.addEventListener('click', function (event) {
            if (event.defaultPrevented) { return; }
            var href = link.getAttribute('href') || '';
            var isInternal = href.indexOf('index.php') !== -1 || href.charAt(0) === '/';
            var isHash = href.charAt(0) === '#';
            var isNewTab = link.target === '_blank' || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey;
            if (!isInternal || isHash || isNewTab || link.classList.contains('disabled')) { return; }
            event.preventDefault();
            document.body.classList.add('page-leaving');
            window.setTimeout(function () { window.location.href = href; }, 180);
        });
    });

    // Mobile navigation toggle
    var navToggle = document.getElementById('navToggle');
    var navMenu = document.getElementById('navMenu');
    if (navToggle && navMenu) {
        navToggle.addEventListener('click', function () {
            var isOpen = navMenu.classList.toggle('open');
            navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
        navMenu.querySelectorAll('a').forEach(function (link) {
            link.addEventListener('click', function () {
                navMenu.classList.remove('open');
                navToggle.setAttribute('aria-expanded', 'false');
            });
        });
    }

    // Genre dropdown toggle (navbar)
    var navGenresBtn = document.getElementById('navGenresBtn');
    var navGenresItem = navGenresBtn ? navGenresBtn.closest('.nav-genres-item') : null;
    if (navGenresBtn && navGenresItem) {
        navGenresBtn.addEventListener('click', function (event) {
            event.preventDefault();
            var isOpen = navGenresItem.classList.toggle('open');
            navGenresBtn.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    // Close genre dropdown when clicking outside of it
    document.addEventListener('click', function (event) {
        var item = event.target && event.target.closest ? event.target.closest('.nav-genres-item') : null;
        if (item && !item.contains(event.target)) {
            item.classList.remove('open');
            var btn = document.getElementById('navGenresBtn');
            if (btn) { btn.setAttribute('aria-expanded', 'false'); }
        }
    });

    // Submit movie filters immediately when a select value changes.
    var filterForm = document.querySelector('.toolbar-form');
    if (filterForm) {
        filterForm.querySelectorAll('select').forEach(function (select) {
            select.addEventListener('change', function () {
                filterForm.submit();
            });
        });
    }

    // Top 10 movie carousel (continuous smooth auto-running 10-movie infinite loop).
    document.querySelectorAll('[data-carousel]').forEach(function (carousel) {
        var track = carousel.querySelector('[data-carousel-track]');
        var previous = carousel.querySelector('[data-carousel-prev]');
        var next = carousel.querySelector('[data-carousel-next]');
        if (!track || !previous || !next) { return; }

        var originalCards = Array.prototype.slice.call(track.querySelectorAll('.netflix-top10-card, .featured-cinema-card'));
        if (originalCards.length <= 1) { return; }

        // Clone all 10 cards once to create a seamless infinite loop (1..10 -> 1..10)
        var clonedCards = originalCards.map(function (card) {
            var clone = card.cloneNode(true);
            clone.setAttribute('aria-hidden', 'true');
            track.appendChild(clone);
            return clone;
        });

        var scrollPos = 0;
        var isPosterHovered = false;
        var manualAnimId = null;
        var lastTimestamp = null;
        var speedPxPerSec = 68; // Smooth continuous glide speed

        var getLoopWidth = function () {
            if (originalCards[0] && clonedCards[0]) {
                var diff = clonedCards[0].offsetLeft - originalCards[0].offsetLeft;
                if (diff > 0) { return diff; }
            }
            return track.scrollWidth / 2;
        };

        var getCardStep = function () {
            if (originalCards.length >= 2) {
                var step = originalCards[1].offsetLeft - originalCards[0].offsetLeft;
                if (step > 0) { return step; }
            }
            return originalCards[0] ? (originalCards[0].getBoundingClientRect().width + 24) : 300;
        };

        var normalizeScroll = function () {
            var loopWidth = getLoopWidth();
            if (loopWidth <= 0) { return; }
            while (scrollPos >= loopWidth) {
                scrollPos -= loopWidth;
            }
            while (scrollPos < 0) {
                scrollPos += loopWidth;
            }
        };

        // Smooth animation loop that continuously runs the 10 movies
        var tick = function (timestamp) {
            if (lastTimestamp === null) {
                lastTimestamp = timestamp;
            }
            var dt = Math.min(64, timestamp - lastTimestamp) / 1000;
            lastTimestamp = timestamp;

            if (!isPosterHovered && !manualAnimId) {
                scrollPos += speedPxPerSec * dt;
                normalizeScroll();
                track.scrollLeft = scrollPos;
            }
            window.requestAnimationFrame(tick);
        };

        // Smoothly step 1 card left or right when clicking Prev / Next buttons
        var stepByCard = function (direction) {
            var distance = direction * getCardStep();
            var startPos = scrollPos;
            var duration = 360;
            var startTime = null;

            if (manualAnimId) {
                window.cancelAnimationFrame(manualAnimId);
                manualAnimId = null;
            }

            var animateStep = function (now) {
                if (startTime === null) { startTime = now; }
                var elapsed = now - startTime;
                var progress = Math.min(1, elapsed / duration);
                var eased = 1 - Math.pow(1 - progress, 3); // cubic ease-out
                scrollPos = startPos + distance * eased;
                normalizeScroll();
                track.scrollLeft = scrollPos;

                if (progress < 1) {
                    manualAnimId = window.requestAnimationFrame(animateStep);
                } else {
                    manualAnimId = null;
                    lastTimestamp = null;
                }
            };

            manualAnimId = window.requestAnimationFrame(animateStep);
        };

        previous.addEventListener('click', function () {
            stepByCard(-1);
        });
        next.addEventListener('click', function () {
            stepByCard(1);
        });

        // Pause only when hovering directly on a poster card so the user can inspect/click it
        track.querySelectorAll('.netflix-poster-frame').forEach(function (poster) {
            poster.addEventListener('mouseenter', function () {
                isPosterHovered = true;
            });
            poster.addEventListener('mouseleave', function () {
                isPosterHovered = false;
                lastTimestamp = null;
            });
        });

        track.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                stepByCard(-1);
            } else if (event.key === 'ArrowRight') {
                event.preventDefault();
                stepByCard(1);
            }
        });

        window.requestAnimationFrame(tick);
    });

    // Star rating input (movie detail / review form)
    var starInputs = document.querySelectorAll('.star-rating-input');
    starInputs.forEach(function (container) {
        var buttons = container.querySelectorAll('.star-btn');
        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var value = parseInt(btn.getAttribute('data-value'), 10);
                buttons.forEach(function (b) {
                    var v = parseInt(b.getAttribute('data-value'), 10);
                    if (v <= value) {
                        b.classList.add('selected');
                        b.setAttribute('aria-checked', 'true');
                    } else {
                        b.classList.remove('selected');
                        b.setAttribute('aria-checked', 'false');
                    }
                });
                container.dataset.value = value;
                container.dataset.rating = value;
            });
        });
        // initialize from data attributes if present
        var initial = container.dataset.value || container.dataset.rating;
        if (initial) {
            var v = parseInt(initial, 10);
            var btns = container.querySelectorAll('.star-btn');
            btns.forEach(function (b) {
                if (parseInt(b.getAttribute('data-value'), 10) <= v) {
                    b.classList.add('selected');
                    b.setAttribute('aria-checked', 'true');
                }
            });
        }
    });

    // Review form: push selected star rating into the hidden field on submit
    var reviewForm = document.getElementById('reviewForm');
    if (reviewForm) {
        reviewForm.addEventListener('submit', function () {
            var container = reviewForm.querySelector('.star-rating-input');
            var hidden = reviewForm.querySelector('input[name="reviewRating"]');
            var value = 0;
            if (container) {
                value = parseInt(container.dataset.value || container.dataset.rating || '0', 10) || 0;
            }
            if (hidden) { hidden.value = value; }
        });
    }

    // Review sort: navigate to the detail page with the selected sort order
    var reviewSort = document.getElementById('reviewSort');
    if (reviewSort) {
        reviewSort.addEventListener('change', function () {
            var gameId = this.getAttribute('data-game-id');
            if (!gameId) { return; }
            var url = 'index.php?action=detail&id=' + encodeURIComponent(gameId) + '&sort=' + encodeURIComponent(this.value);
            window.location.href = url;
        });
    }

    // Review read more / like / helpful / spoiler reveal toggles
    document.querySelectorAll('.review-card').forEach(function (card) {
        var revealBtn = card.querySelector('[data-reveal-spoiler]');
        if (revealBtn) {
            revealBtn.addEventListener('click', function () {
                var wrap = card.querySelector('.review-content-wrap');
                if (wrap) { wrap.classList.remove('is-spoiler-blurred'); }
                revealBtn.remove();
            });
        }
        var toggle = card.querySelector('.review-toggle');
        if (toggle) {
            toggle.addEventListener('click', function () {
                var full = card.querySelector('.review-content-full');
                var shortEl = card.querySelector('.review-content-short');
                var expanded = card.classList.toggle('expanded');
                if (full) { full.style.display = expanded ? 'block' : 'none'; }
                if (shortEl) { shortEl.style.display = expanded ? 'none' : 'block'; }
                toggle.textContent = expanded ? 'Read Less' : 'Read More';
            });
        }
        var helpful = card.querySelector('[data-review-helpful]');
        if (helpful) {
            helpful.addEventListener('click', function () {
                var current = parseInt((helpful.textContent || '').replace(/[^0-9]/g, ''), 10) || 0;
                helpful.textContent = 'Helpful (' + (current + 1) + ')';
            });
        }
        var like = card.querySelector('[data-review-like]');
        if (like) {
            like.addEventListener('click', function () {
                var liked = like.classList.toggle('is-liked');
                like.setAttribute('aria-pressed', liked ? 'true' : 'false');
                like.textContent = liked ? '♥ Liked' : '♡ Like';
            });
        }
    });

    // Detail pages initially show three audience reviews; reveal the remaining
    // three records from the current six-review page only when requested.
    var showMoreReviews = document.querySelector('[data-review-show-more]');
    if (showMoreReviews) {
        showMoreReviews.addEventListener('click', function () {
            var list = showMoreReviews.closest('.reviews-section');
            (list || document).querySelectorAll('.reviews-list .review-card:nth-child(n+4)').forEach(function (card) { card.classList.add('is-revealed'); });
            showMoreReviews.hidden = true;
        });
    }

    // Deep-link directly to a specific review (#review-ID or ?reviewId=ID) from Activity History
    var targetReviewId = null;
    var hashMatch = window.location.hash.match(/^#review-(\d+)$/);
    if (hashMatch) {
        targetReviewId = hashMatch[1];
    } else if (window.URLSearchParams) {
        var urlParams = new URLSearchParams(window.location.search);
        var qReviewId = urlParams.get('reviewId');
        if (qReviewId && /^\d+$/.test(qReviewId)) {
            targetReviewId = qReviewId;
        }
    }
    if (targetReviewId) {
        var targetReviewCard = document.getElementById('review-' + targetReviewId)
            || document.querySelector('.reviews-list .review-card[data-review-id="' + targetReviewId + '"]');
        if (targetReviewCard) {
            var reviewsSection = targetReviewCard.closest('.reviews-section');
            (reviewsSection || document).querySelectorAll('.reviews-list .review-card:nth-child(n+4)').forEach(function (card) {
                card.classList.add('is-revealed');
            });
            if (showMoreReviews) {
                showMoreReviews.hidden = true;
            }
            targetReviewCard.classList.remove('is-filter-hidden');
            targetReviewCard.classList.add('is-revealed', 'is-target-highlight');
            window.requestAnimationFrame(function () {
                setTimeout(function () {
                    targetReviewCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }, 80);
            });
        }
    }

    // Interactive rating breakdown filter on Movie Detail page
    var ratingFilterButtons = document.querySelectorAll('[data-rating-filter]');
    if (ratingFilterButtons.length) {
        var filterBar = document.getElementById('ratingFilterBar');
        var filterText = document.getElementById('ratingFilterText');
        var filterEmpty = document.getElementById('ratingFilterEmpty');
        var clearBtn = document.querySelector('[data-rating-clear]');
        var reviewCards = document.querySelectorAll('.reviews-list .review-card');
        var activeRatingFilter = null;

        var applyRatingFilter = function (stars) {
            if (activeRatingFilter === stars) { stars = null; }
            activeRatingFilter = stars;

            ratingFilterButtons.forEach(function (btn) {
                var isSelected = stars !== null && parseInt(btn.getAttribute('data-rating-filter'), 10) === stars;
                btn.classList.toggle('is-active', isSelected);
                btn.setAttribute('aria-pressed', isSelected ? 'true' : 'false');
            });

            var visibleCount = 0;
            reviewCards.forEach(function (card) {
                card.classList.remove('is-filter-match', 'is-filter-hidden');
                if (stars === null) { return; }
                var cardRating = parseInt(card.getAttribute('data-rating'), 10) || 0;
                if (cardRating === stars) {
                    card.classList.add('is-filter-match');
                    visibleCount++;
                } else {
                    card.classList.add('is-filter-hidden');
                }
            });

            if (filterBar && filterText) {
                if (stars === null) {
                    filterBar.hidden = true;
                } else {
                    filterBar.hidden = false;
                    filterText.textContent = stars + ' star' + (stars === 1 ? '' : 's') + ' (' + visibleCount + ')';
                }
            }
            if (filterEmpty) {
                filterEmpty.hidden = (stars === null || visibleCount > 0);
            }
            if (showMoreReviews) {
                showMoreReviews.style.display = (stars === null) ? '' : 'none';
            }
        };

        ratingFilterButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var stars = parseInt(btn.getAttribute('data-rating-filter'), 10);
                applyRatingFilter(stars);
            });
        });
        if (clearBtn) {
            clearBtn.addEventListener('click', function () { applyRatingFilter(null); });
        }
    }

    // Account dashboard panels stay on the same page for a smooth profile flow.
    var profileTabs = document.querySelector('[data-profile-tabs]');
    if (profileTabs) {
        var activateProfileTab = function (name) {
            profileTabs.querySelectorAll('[data-tab]').forEach(function (tab) { tab.classList.toggle('active', tab.dataset.tab === name); });
            document.querySelectorAll('[data-panel]').forEach(function (panel) { panel.classList.toggle('active', panel.dataset.panel === name); });
        };
        profileTabs.querySelectorAll('[data-tab]').forEach(function (tab) { tab.addEventListener('click', function () { activateProfileTab(tab.dataset.tab); }); });
        document.querySelectorAll('[data-open-tab]').forEach(function (button) { button.addEventListener('click', function () { activateProfileTab(button.dataset.openTab); }); });
    }
    var profileForm = document.querySelector('[data-profile-form]');
    var profileEdit = document.querySelector('[data-profile-edit]');
    if (profileForm && profileEdit) {
        profileForm.hidden = true;
        profileEdit.setAttribute('aria-expanded', 'false');
        profileEdit.addEventListener('click', function () {
            var willOpen = profileForm.hidden;
            profileForm.hidden = !willOpen;
            profileEdit.setAttribute('aria-expanded', willOpen ? 'true' : 'false');
            if (willOpen) {
                profileForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
                var bioField = profileForm.querySelector('textarea[name="biography"]');
                if (bioField) {
                    bioField.focus({ preventScroll: true });
                }
            }
        });
        var profileCancel = profileForm.querySelector('[data-profile-cancel]');
        if (profileCancel) {
            profileCancel.addEventListener('click', function () {
                profileForm.hidden = true;
                profileEdit.setAttribute('aria-expanded', 'false');
            });
        }
    }

    // Quick actions on movie detail (add to list / favorites)
    document.querySelectorAll('[data-action]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var action = btn.getAttribute('data-action');
            if (action === 'fav') {
                var isFav = btn.classList.toggle('fav-active');
                btn.textContent = isFav ? '♥ Favorited' : '♥ Add to Favorites';
            } else if (action === 'list') {
                var isListed = btn.classList.toggle('list-added');
                btn.textContent = isListed ? '✓ In Your List' : '+ Add to List';
            }
        });
    });

    // Home hero multi-movie trailer switcher with segmented progress bar
    var heroSection = document.getElementById('homeVideoHero');
    if (heroSection && heroSection.dataset.heroSlides) {
        var heroSlides = [];
        try {
            heroSlides = JSON.parse(heroSection.dataset.heroSlides);
        } catch (err) {
            heroSlides = [];
        }
        if (heroSlides.length > 1) {
            var heroFrame = document.getElementById('homeHeroYoutubeFrame');
            var heroContent = document.getElementById('homeHeroContent');
            var heroKicker = document.getElementById('homeHeroKicker');
            var heroTitleEl = document.getElementById('featuredMovieTitle');
            var heroRatingEl = document.getElementById('homeHeroRatingValue');
            var heroYearEl = document.getElementById('homeHeroYearValue');
            var heroGenresEl = document.getElementById('homeHeroGenresValue');
            var heroDescEl = document.getElementById('homeHeroDescription');
            var heroActionEl = document.getElementById('homeHeroAction');
            var heroCounterEl = document.getElementById('homeHeroCounter');
            var heroActiveNameEl = document.getElementById('homeHeroActiveName');
            var segButtons = heroSection.querySelectorAll('[data-hero-seg]');
            var prevBtn = heroSection.querySelector('[data-hero-prev]');
            var nextBtn = heroSection.querySelector('[data-hero-next]');

            var SLIDE_DURATION = 9000;
            var activeIdx = 0;
            var elapsedMs = 0;
            var lastTick = performance.now();
            var switchTimer = null;
            var speedRetries = [];

            var clearSpeedRetries = function () {
                while (speedRetries.length) {
                    clearTimeout(speedRetries.pop());
                }
            };

            var applyVideoSpeed = function (speed) {
                clearSpeedRetries();
                var targetSpeed = (typeof speed === 'number' && speed > 0) ? speed : 1;
                var sendSpeed = function () {
                    if (heroFrame && heroFrame.contentWindow) {
                        try {
                            heroFrame.contentWindow.postMessage(JSON.stringify({
                                event: 'command',
                                func: 'setPlaybackRate',
                                args: [targetSpeed]
                            }), '*');
                        } catch (err) {
                            // cross-origin safeguard
                        }
                    }
                };
                sendSpeed();
                [150, 400, 800, 1500, 2500].forEach(function (delay) {
                    speedRetries.push(setTimeout(sendSpeed, delay));
                });
            };

            window.addEventListener('message', function (event) {
                if (!event || !event.data || typeof event.data !== 'string') { return; }
                try {
                    var data = JSON.parse(event.data);
                    if (data && (data.event === 'onReady' || (data.info && typeof data.info.playerState !== 'undefined'))) {
                        var cur = heroSlides[activeIdx];
                        var spd = (cur && cur.speed) ? cur.speed : 1;
                        if (heroFrame && heroFrame.contentWindow) {
                            heroFrame.contentWindow.postMessage(JSON.stringify({
                                event: 'command',
                                func: 'setPlaybackRate',
                                args: [spd]
                            }), '*');
                        }
                    }
                } catch (e) {}
            });

            var buildYoutubeEmbedUrl = function (trailerId, startTime) {
                var startParam = (startTime && parseInt(startTime, 10) > 0) ? ('&start=' + parseInt(startTime, 10)) : '';
                return 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(trailerId)
                    + '?autoplay=1&mute=1&loop=1&playlist=' + encodeURIComponent(trailerId)
                    + '&controls=0&playsinline=1&rel=0&showinfo=0&iv_load_policy=3&modestbranding=1&disablekb=1&enablejsapi=1'
                    + startParam;
            };

            var renderHeroProgress = function (ratio) {
                segButtons.forEach(function (btn, idx) {
                    var fill = btn.querySelector('.home-hero-progress-fill');
                    var isActive = (idx === activeIdx);
                    var isDone = (idx < activeIdx);
                    btn.classList.toggle('is-active', isActive);
                    btn.classList.toggle('is-done', isDone);
                    btn.setAttribute('aria-selected', isActive ? 'true' : 'false');
                    if (fill) {
                        fill.style.transform = 'scaleX(' + (isActive ? ratio : (isDone ? 1 : 0)) + ')';
                    }
                });
            };

            var showHeroSlide = function (nextIndex) {
                activeIdx = (nextIndex + heroSlides.length) % heroSlides.length;
                elapsedMs = 0;
                lastTick = performance.now();
                var slide = heroSlides[activeIdx];

                heroSection.style.setProperty('--home-hero-poster', "url('" + slide.poster.replace(/'/g, "\\'") + "')");
                heroSection.classList.toggle('has-video', Boolean(slide.trailerId));

                if (heroFrame) {
                    if (slide.trailerId) {
                        heroFrame.hidden = false;
                        heroFrame.src = buildYoutubeEmbedUrl(slide.trailerId, slide.start);
                        heroFrame.onload = function () {
                            applyVideoSpeed(slide.speed || 1);
                        };
                    } else {
                        heroFrame.hidden = true;
                        heroFrame.src = 'about:blank';
                    }
                }
                applyVideoSpeed(slide.speed || 1);

                if (heroCounterEl) {
                    var idxStr = String(activeIdx + 1).padStart(2, '0');
                    var totalStr = String(heroSlides.length).padStart(2, '0');
                    heroCounterEl.textContent = idxStr + ' / ' + totalStr;
                }
                if (heroActiveNameEl) {
                    heroActiveNameEl.textContent = slide.title;
                }

                if (heroContent) {
                    heroContent.classList.add('is-switching');
                    if (switchTimer) { clearTimeout(switchTimer); }
                    switchTimer = setTimeout(function () {
                        if (heroKicker) { heroKicker.textContent = slide.kicker || 'Featured Movie'; }
                        if (heroTitleEl) { heroTitleEl.textContent = slide.title; }
                        if (heroRatingEl) { heroRatingEl.textContent = slide.rating; }
                        if (heroYearEl) {
                            heroYearEl.textContent = slide.year || '';
                            heroYearEl.hidden = !slide.year;
                        }
                        if (heroGenresEl) { heroGenresEl.textContent = slide.genres; }
                        if (heroDescEl) { heroDescEl.textContent = slide.description; }
                        if (heroActionEl) { heroActionEl.setAttribute('href', slide.detailUrl); }
                        heroContent.classList.remove('is-switching');
                    }, 140);
                }

                renderHeroProgress(0);
            };

            segButtons.forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var idx = parseInt(btn.dataset.heroSeg || '0', 10);
                    if (!isNaN(idx)) { showHeroSlide(idx); }
                });
            });
            if (prevBtn) {
                prevBtn.addEventListener('click', function () { showHeroSlide(activeIdx - 1); });
            }
            if (nextBtn) {
                nextBtn.addEventListener('click', function () { showHeroSlide(activeIdx + 1); });
            }

            var stepHeroProgress = function (now) {
                var delta = now - lastTick;
                lastTick = now;
                if (!document.hidden) {
                    elapsedMs += Math.min(delta, 100);
                    var ratio = Math.min(1, elapsedMs / SLIDE_DURATION);
                    renderHeroProgress(ratio);
                    if (elapsedMs >= SLIDE_DURATION) {
                        showHeroSlide(activeIdx + 1);
                    }
                }
                window.requestAnimationFrame(stepHeroProgress);
            };
            if (heroFrame) {
                heroFrame.addEventListener('load', function () {
                    applyVideoSpeed(heroSlides[activeIdx] ? (heroSlides[activeIdx].speed || 1) : 1);
                });
            }
            renderHeroProgress(0);
            applyVideoSpeed(heroSlides[0] ? (heroSlides[0].speed || 1) : 1);
            window.requestAnimationFrame(stepHeroProgress);
        }
    }

    // Footer year
    var yearEl = document.getElementById('footerYear');
    if (yearEl) { yearEl.textContent = new Date().getFullYear(); }
});
