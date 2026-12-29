/**
 * AmeriStory Reader Experience, Personal Library, Progress Sync & TOC Controls.
 * Zero external dependencies — fast, resilient, mobile-first.
 */
(function () {
	'use strict';

	var KEYS = {
		SITE_THEME: 'ameristory_site_theme',
		READER_PREFS: 'ameristory_reader_prefs_v1',
		LAST_READ: 'ameristory_last_read_v1',
		STORY_PROGRESS: 'ameristory_story_progress_v1',
		READ_CHAPTERS: 'ameristory_read_chapters_v1',
		LIBRARY: 'ameristory_library_v1'
	};

	function readJSON(key, fallback) {
		try {
			var raw = localStorage.getItem(key);
			return raw ? JSON.parse(raw) : fallback;
		} catch (e) {
			return fallback;
		}
	}

	function writeJSON(key, val) {
		try {
			localStorage.setItem(key, JSON.stringify(val));
		} catch (e) {}
	}

	/* ------------------------------------------------------------------
	 * 1. Site-wide Light / Dark Theme & Mobile Navigation
	 * ------------------------------------------------------------------ */
	function initSiteChrome() {
		var toggleBtn = document.getElementById('theme-toggle-btn');
		if (toggleBtn) {
			toggleBtn.addEventListener('click', function () {
				var cur = document.documentElement.getAttribute('data-theme') || 'light';
				var next = cur === 'dark' ? 'light' : 'dark';
				document.documentElement.setAttribute('data-theme', next);
				try {
					localStorage.setItem(KEYS.SITE_THEME, next);
				} catch (e) {}
			});
		}

		var mobileBtn = document.getElementById('mobile-menu-btn');
		var siteNav = document.getElementById('site-nav');
		if (mobileBtn && siteNav) {
			mobileBtn.addEventListener('click', function (e) {
				e.stopPropagation();
				var open = siteNav.classList.toggle('is-open');
				mobileBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
			});
			siteNav.addEventListener('click', function (e) {
				e.stopPropagation();
			});
			document.addEventListener('click', function () {
				if (siteNav.classList.contains('is-open')) {
					siteNav.classList.remove('is-open');
					mobileBtn.setAttribute('aria-expanded', 'false');
				}
			});
		}

		// Genre dropdown click support on touch devices
		var dropBtn = document.querySelector('.site-nav__dropdown-btn');
		if (dropBtn) {
			dropBtn.addEventListener('click', function (e) {
				e.stopPropagation();
				var parent = dropBtn.closest('.site-nav__dropdown');
				var expanded = parent.classList.toggle('is-open');
				dropBtn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
			});
			document.addEventListener('click', function () {
				var openDrop = document.querySelector('.site-nav__dropdown.is-open');
				if (openDrop) {
					openDrop.classList.remove('is-open');
				}
			});
		}
	}

	/* ------------------------------------------------------------------
	 * 2. Personal Library (Client-Side Bookmarks — Zero Login Friction)
	 * ------------------------------------------------------------------ */
	function getLibrary() {
		return readJSON(KEYS.LIBRARY, {});
	}

	function updateLibraryBadges() {
		var lib = getLibrary();
		var count = Object.keys(lib).length;
		var badge = document.getElementById('nav-library-count');
		if (badge) {
			if (count > 0) {
				badge.textContent = count;
				badge.hidden = false;
			} else {
				badge.hidden = true;
			}
		}

		var buttons = document.querySelectorAll('.js-bookmark-story');
		buttons.forEach(function (btn) {
			var id = btn.getAttribute('data-story-id');
			var saved = Boolean(lib[id]);
			btn.classList.toggle('is-saved', saved);
			var labelEl = btn.querySelector('.bookmark-label');
			if (labelEl) {
				if (btn.classList.contains('reader-tool-btn')) {
					labelEl.textContent = saved ? 'Saved ✓' : 'Save';
				} else {
					labelEl.textContent = saved ? '✓ In My Library' : '+ Save to Library';
				}
			}
		});
	}

	function initBookmarks() {
		updateLibraryBadges();

		document.addEventListener('click', function (e) {
			var btn = e.target.closest('.js-bookmark-story');
			if (!btn) return;

			var id = btn.getAttribute('data-story-id');
			if (!id) return;

			var lib = getLibrary();
			if (lib[id]) {
				delete lib[id];
			} else {
				lib[id] = {
					id: id,
					title: btn.getAttribute('data-story-title') || 'Untitled Story',
					url: btn.getAttribute('data-story-url') || '#',
					author: btn.getAttribute('data-story-author') || '',
					savedAt: Date.now()
				};
			}
			writeJSON(KEYS.LIBRARY, lib);
			updateLibraryBadges();
			renderLibraryPage();
		});
	}

	/* ------------------------------------------------------------------
	 * 3. Reading Progress & "Continue Reading" Across Site (Per-User Cache)
	 * ------------------------------------------------------------------ */
	function personalizeHeroWithLastRead(last) {
		var hero = document.getElementById('hero-spotlight');
		if (!hero || !last || !last.storyId || !last.chapterUrl) return false;

		var primaryPill = document.getElementById('hero-primary-pill');
		var statusPill = document.getElementById('hero-status-pill');
		var ratingPill = document.getElementById('hero-rating-pill');
		var genrePill = document.getElementById('hero-genre-pill');
		var titleLink = document.getElementById('hero-title-link');
		var authorEl = document.getElementById('hero-author');
		var hookEl = document.getElementById('hero-hook');
		var coverLink = document.getElementById('hero-cover-link');
		var startBtn = document.getElementById('hero-start-btn');
		var detailsBtn = document.getElementById('hero-details-btn');
		var bookmarkBtn = document.getElementById('hero-bookmark-btn');
		var statsEl = document.getElementById('hero-stats');
		var progWrap = document.getElementById('hero-resume-progress');
		var progChapLbl = document.getElementById('hero-resume-chapter-label');
		var progPctLbl = document.getElementById('hero-resume-pct-label');
		var progBar = document.getElementById('hero-resume-progress-bar');

		var defaultStoryId = hero.getAttribute('data-default-story-id');
		var isSameAsDefault = String(defaultStoryId) === String(last.storyId);

		if (primaryPill) {
			primaryPill.textContent = 'Continue Reading · Your Last Read';
		}

		if (!isSameAsDefault) {
			if (statusPill) statusPill.hidden = true;
			if (ratingPill) ratingPill.hidden = true;
			if (genrePill) genrePill.hidden = true;
			if (statsEl) statsEl.hidden = true;

			if (titleLink) {
				titleLink.textContent = last.storyTitle || '';
				titleLink.href = last.storyUrl || '#';
			}
			if (authorEl && last.storyAuthor) {
				authorEl.textContent = 'By ' + last.storyAuthor;
			}
			if (hookEl) {
				if (last.storyTagline) {
					hookEl.textContent = last.storyTagline;
					hookEl.hidden = false;
				} else {
					hookEl.textContent = 'Pick up right where you left off in ' + (last.chapterTitle || ('Chapter ' + last.chapterNum)) + '.';
				}
			}
			if (coverLink) {
				coverLink.href = last.storyUrl || '#';
				coverLink.setAttribute('aria-label', last.storyTitle || 'Story Cover');
				var liveCoverUrl = last.storyCover || '';
				var liveCardImg = document.querySelector('.story-card[data-story-id="' + String(last.storyId) + '"] .book-cover__img');
				if (liveCardImg && liveCardImg.getAttribute('src')) {
					liveCoverUrl = liveCardImg.getAttribute('src');
				}
				if (liveCoverUrl) {
					coverLink.innerHTML =
						'<div class="book-cover book-cover--image book-cover--hero">' +
							'<img class="book-cover__img" src="' + escapeAttr(liveCoverUrl) + '" alt="' + escapeAttr(last.storyTitle || '') + '" />' +
							'<span class="book-cover__spine" aria-hidden="true"></span>' +
						'</div>';
				} else {
					coverLink.innerHTML =
						'<div class="book-cover book-cover--generated book-cover--hero" style="--cover-c1:#0f172a;--cover-c2:#1e3a5f;--cover-accent:#f59e0b;">' +
							'<span class="book-cover__spine" aria-hidden="true"></span>' +
							'<div class="book-cover__frame">' +
								'<span class="book-cover__genre">Continue Reading</span>' +
								'<span class="book-cover__title">' + escapeHTML(last.storyTitle || '') + '</span>' +
								'<span class="book-cover__ornament" aria-hidden="true">✦</span>' +
								'<span class="book-cover__author">' + escapeHTML(last.storyAuthor || '') + '</span>' +
							'</div>' +
						'</div>';
				}
			}
			if (detailsBtn && last.storyUrl) {
				detailsBtn.href = last.storyUrl;
			}
			if (bookmarkBtn) {
				bookmarkBtn.setAttribute('data-story-id', last.storyId);
				bookmarkBtn.setAttribute('data-story-title', last.storyTitle || '');
				bookmarkBtn.setAttribute('data-story-url', last.storyUrl || '#');
				bookmarkBtn.setAttribute('data-story-author', last.storyAuthor || '');
				updateLibraryBadges();
			}
		}

		if (startBtn) {
			startBtn.href = last.chapterUrl;
			startBtn.textContent = 'Continue Reading — Ch. ' + (last.chapterNum || '1') + ' →';
		}

		if (progWrap && progChapLbl && progPctLbl && progBar) {
			var pct = Math.max(0, Math.min(100, Math.round((last.scrollPct || 0) * 100)));
			var totalTxt = last.totalChapters ? (' of ' + last.totalChapters) : '';
			progChapLbl.textContent = (last.chapterTitle || ('Chapter ' + (last.chapterNum || '1'))) + totalTxt;
			progPctLbl.textContent = pct > 0 ? (pct + '% read') : 'Saved spot';
			progBar.style.width = Math.max(6, pct) + '%';
			progWrap.hidden = false;
		}

		return true;
	}

	function initContinueReadingUI() {
		var last = readJSON(KEYS.LAST_READ, null);
		var progressMap = readJSON(KEYS.STORY_PROGRESS, {});
		var resumeMode = (window.AmeriStoryConfig && AmeriStoryConfig.resumeMode) || 'swap_hero';
		var pageType = (window.AmeriStoryConfig && AmeriStoryConfig.pageType) || '';

		// Optional Auto-Redirect on fresh homepage visit when enabled by site owner
		if (pageType === 'home' && resumeMode === 'auto_redirect' && last && last.chapterUrl) {
			var hasBrowseParam = window.location.search.indexOf('browse=1') !== -1;
			var alreadyInSession = false;
			try {
				alreadyInSession = Boolean(sessionStorage.getItem('ameristory_session_active'));
				sessionStorage.setItem('ameristory_session_active', '1');
			} catch (e) {}
			if (!hasBrowseParam && !alreadyInSession) {
				window.location.replace(last.chapterUrl);
				return;
			}
		} else {
			try {
				sessionStorage.setItem('ameristory_session_active', '1');
			} catch (e) {}
		}

		if (last && last.chapterUrl) {
			var headerResume = document.getElementById('header-resume-btn');
			if (headerResume) {
				headerResume.href = last.chapterUrl;
				headerResume.textContent = 'Resume Ch. ' + (last.chapterNum || '1') + ' →';
				headerResume.hidden = false;
			}

			var mobileResume = document.getElementById('mobile-resume-link');
			if (mobileResume) {
				var shortTitle = (last.storyTitle || 'Story');
				if (shortTitle.length > 28) {
					shortTitle = shortTitle.slice(0, 28).trim() + '…';
				}
				mobileResume.href = last.chapterUrl;
				mobileResume.textContent = 'Continue: ' + shortTitle + ' (Ch. ' + (last.chapterNum || '1') + ') →';
				mobileResume.hidden = false;
			}

			var swappedHero = false;
			if (pageType === 'home' && resumeMode === 'swap_hero') {
				swappedHero = personalizeHeroWithLastRead(last);
			}

			var homeStrip = document.getElementById('home-continue-strip');
			if (homeStrip && !swappedHero) {
				var stTitle = document.getElementById('continue-story-title');
				var chTitle = document.getElementById('continue-chapter-title');
				var chLink = document.getElementById('continue-chapter-link');
				if (stTitle) stTitle.textContent = last.storyTitle || '';
				if (chTitle) chTitle.textContent = ' — ' + (last.chapterTitle || 'Chapter ' + last.chapterNum);
				if (chLink) chLink.href = last.chapterUrl;
				homeStrip.hidden = false;
			}
		}

		// Show per-story "Continue Ch. X →" badge on every matching Story Card
		var storyCards = document.querySelectorAll('.story-card[data-story-id]');
		storyCards.forEach(function (card) {
			var sid = card.getAttribute('data-story-id');
			var prog = progressMap[sid];
			if (!prog || !prog.chapterUrl) return;
			var body = card.querySelector('.story-card__body');
			if (!body || body.querySelector('.story-card__resume')) return;

			var resumeLink = document.createElement('a');
			resumeLink.className = 'story-card__resume';
			resumeLink.href = prog.chapterUrl;
			resumeLink.textContent = 'Continue Ch. ' + (prog.chapterNum || '1') + ' →';
			body.appendChild(resumeLink);
		});

		// On Single Story Book Landing Page: highlight read chapters & reveal "Continue Reading"
		var bookLanding = document.querySelector('[data-story-page-id]');
		if (bookLanding) {
			var storyId = bookLanding.getAttribute('data-story-page-id');
			var savedCh = progressMap[storyId];
			var continueBtn = document.getElementById('book-continue-btn');
			if (savedCh && savedCh.chapterUrl && continueBtn) {
				continueBtn.href = savedCh.chapterUrl;
				continueBtn.textContent = 'Continue (Ch. ' + (savedCh.chapterNum || '') + ') →';
				continueBtn.hidden = false;
			}

			var readMap = readJSON(KEYS.READ_CHAPTERS, {});
			var tocItems = document.querySelectorAll('.toc-item[data-chapter-id]');
			tocItems.forEach(function (item) {
				var cid = item.getAttribute('data-chapter-id');
				if (readMap[cid]) {
					item.classList.add('is-read');
					var badge = item.querySelector('.toc-item__read-badge');
					if (badge) badge.hidden = false;
				}
			});
		}
	}

	/* ------------------------------------------------------------------
	 * 4. Table of Contents Filter & Oldest/Newest Sort
	 * ------------------------------------------------------------------ */
	function initTableOfContents() {
		var tocList = document.getElementById('toc-list');
		if (!tocList) return;

		var filterInput = document.getElementById('toc-filter-input');
		if (filterInput) {
			filterInput.addEventListener('input', function () {
				var q = filterInput.value.trim().toLowerCase();
				var items = tocList.querySelectorAll('.toc-item');
				items.forEach(function (li) {
					var text = li.getAttribute('data-title') || '';
					li.style.display = !q || text.indexOf(q) !== -1 ? '' : 'none';
				});
			});
		}

		var sortBtn = document.getElementById('toc-sort-btn');
		if (sortBtn) {
			sortBtn.addEventListener('click', function () {
				var cur = sortBtn.getAttribute('data-order') || 'asc';
				var next = cur === 'asc' ? 'desc' : 'asc';
				var items = Array.prototype.slice.call(tocList.children);
				items.reverse().forEach(function (node) {
					tocList.appendChild(node);
				});
				sortBtn.setAttribute('data-order', next);
				sortBtn.textContent = next === 'asc' ? 'Sort: Newest First ↓' : 'Sort: Oldest First ↑';
			});
		}
	}

	/* ------------------------------------------------------------------
	 * 5. Distraction-Free Chapter Reader Engine
	 * ------------------------------------------------------------------ */
	function initChapterReader() {
		var shell = document.getElementById('reader-shell');
		if (!shell) return;

		var defaultSiteDark = document.documentElement.getAttribute('data-theme') === 'dark';
		var prefs = readJSON(KEYS.READER_PREFS, {
			bg: defaultSiteDark ? 'dark' : 'paper',
			font: 'serif',
			size: 19,
			width: 'standard'
		});

		function applyPrefs() {
			shell.setAttribute('data-reader-bg', prefs.bg);
			shell.setAttribute('data-reader-font', prefs.font);
			shell.setAttribute('data-reader-width', prefs.width);

			var prose = document.getElementById('reader-prose');
			if (prose) {
				prose.style.fontSize = prefs.size + 'px';
			}
			var sizeDisp = document.getElementById('font-size-display');
			if (sizeDisp) {
				sizeDisp.textContent = prefs.size + 'px';
			}

			// Active states on drawer buttons
			shell.querySelectorAll('[data-reader-bg]').forEach(function (b) {
				b.classList.toggle('is-active', b.getAttribute('data-reader-bg') === prefs.bg);
			});
			shell.querySelectorAll('[data-reader-font]').forEach(function (b) {
				b.classList.toggle('is-active', b.getAttribute('data-reader-font') === prefs.font);
			});
			shell.querySelectorAll('[data-reader-width]').forEach(function (b) {
				b.classList.toggle('is-active', b.getAttribute('data-reader-width') === prefs.width);
			});

			writeJSON(KEYS.READER_PREFS, prefs);
		}

		applyPrefs();

		// Drawer toggle
		var settingsBtn = document.getElementById('reader-settings-btn');
		var drawer = document.getElementById('reader-settings-panel');
		if (settingsBtn && drawer) {
			settingsBtn.addEventListener('click', function (e) {
				e.stopPropagation();
				var willShow = drawer.hidden;
				drawer.hidden = !willShow;
				settingsBtn.setAttribute('aria-expanded', willShow ? 'true' : 'false');
			});
			drawer.addEventListener('click', function (e) {
				e.stopPropagation();
			});
			document.addEventListener('click', function () {
				if (!drawer.hidden) {
					drawer.hidden = true;
					settingsBtn.setAttribute('aria-expanded', 'false');
				}
			});
		}

		// Controls bindings
		shell.querySelectorAll('[data-reader-bg]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				prefs.bg = btn.getAttribute('data-reader-bg');
				applyPrefs();
			});
		});
		shell.querySelectorAll('[data-reader-font]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				prefs.font = btn.getAttribute('data-reader-font');
				applyPrefs();
			});
		});
		shell.querySelectorAll('[data-reader-width]').forEach(function (btn) {
			btn.addEventListener('click', function () {
				prefs.width = btn.getAttribute('data-reader-width');
				applyPrefs();
			});
		});

		var decBtn = document.getElementById('font-decrease-btn');
		var incBtn = document.getElementById('font-increase-btn');
		if (decBtn) {
			decBtn.addEventListener('click', function () {
				prefs.size = Math.max(15, (prefs.size || 19) - 1);
				applyPrefs();
			});
		}
		if (incBtn) {
			incBtn.addEventListener('click', function () {
				prefs.size = Math.min(27, (prefs.size || 19) + 1);
				applyPrefs();
			});
		}

		// Save Reading History & Mark Chapter Read
		var storyId = shell.getAttribute('data-story-id');
		var chapterId = shell.getAttribute('data-chapter-id');
		var record = {
			storyId: storyId,
			storyTitle: shell.getAttribute('data-story-title'),
			storyUrl: shell.getAttribute('data-story-url'),
			storyCover: shell.getAttribute('data-story-cover') || '',
			storyTagline: shell.getAttribute('data-story-tagline') || '',
			storyAuthor: shell.getAttribute('data-story-author'),
			chapterId: chapterId,
			chapterNum: shell.getAttribute('data-chapter-num'),
			totalChapters: shell.getAttribute('data-total-chapters') || '',
			chapterTitle: shell.getAttribute('data-chapter-title'),
			chapterUrl: shell.getAttribute('data-chapter-url'),
			updatedAt: Date.now(),
			scrollPct: 0
		};

		writeJSON(KEYS.LAST_READ, record);

		if (storyId) {
			var storyProg = readJSON(KEYS.STORY_PROGRESS, {});
			var prevEntry = storyProg[storyId];
			// Restore previous scroll % if returning to the exact same chapter
			if (prevEntry && String(prevEntry.chapterId) === String(chapterId) && prevEntry.scrollPct > 0.05 && prevEntry.scrollPct < 0.92) {
				setTimeout(function () {
					var maxScroll = document.documentElement.scrollHeight - window.innerHeight;
					if (maxScroll > 200) {
						window.scrollTo({ top: Math.round(maxScroll * prevEntry.scrollPct), behavior: 'smooth' });
					}
				}, 180);
			}
			storyProg[storyId] = record;
			writeJSON(KEYS.STORY_PROGRESS, storyProg);
		}

		if (chapterId) {
			var readMap = readJSON(KEYS.READ_CHAPTERS, {});
			readMap[chapterId] = Date.now();
			writeJSON(KEYS.READ_CHAPTERS, readMap);
		}

		// Scroll Progress Bar + Smart Topbar Auto-Hide + Scroll Position Persistence
		var progressBar = document.getElementById('reader-progress-bar');
		var topbar = document.querySelector('.reader-topbar');
		var lastScrollY = window.scrollY || 0;
		var saveTimer = null;
		window.addEventListener('scroll', function () {
			var scrollTop = window.scrollY || document.documentElement.scrollTop;
			var docHeight = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
			var pct = Math.min(1, Math.max(0, scrollTop / docHeight));
			if (progressBar) {
				progressBar.style.width = (pct * 100).toFixed(1) + '%';
			}

			if (topbar && (!drawer || drawer.hidden)) {
				if (scrollTop < 64) {
					topbar.classList.remove('is-hidden');
				} else if (scrollTop - lastScrollY > 12 && scrollTop > 110) {
					topbar.classList.add('is-hidden');
				} else if (lastScrollY - scrollTop > 10) {
					topbar.classList.remove('is-hidden');
				}
			}
			lastScrollY = scrollTop;

			clearTimeout(saveTimer);
			saveTimer = setTimeout(function () {
				record.scrollPct = Number(pct.toFixed(3));
				writeJSON(KEYS.LAST_READ, record);
				if (storyId) {
					var sp = readJSON(KEYS.STORY_PROGRESS, {});
					sp[storyId] = record;
					writeJSON(KEYS.STORY_PROGRESS, sp);
				}
			}, 350);
		}, { passive: true });

		// Keyboard Arrow Navigation (Left / Right)
		var prevUrl = shell.getAttribute('data-prev-url');
		var nextUrl = shell.getAttribute('data-next-url');
		document.addEventListener('keydown', function (e) {
			var tag = (e.target && e.target.tagName) ? e.target.tagName.toLowerCase() : '';
			if (tag === 'input' || tag === 'textarea' || tag === 'select' || (e.target && e.target.isContentEditable)) {
				return;
			}
			if (e.key === 'ArrowLeft' && prevUrl) {
				window.location.href = prevUrl;
			} else if (e.key === 'ArrowRight' && nextUrl) {
				window.location.href = nextUrl;
			}
		});
	}

	/* ------------------------------------------------------------------
	 * 6. My Library Page Renderer (/library/)
	 * ------------------------------------------------------------------ */
	function renderLibraryPage() {
		var container = document.getElementById('my-library-mount');
		if (!container) return;

		var lib = getLibrary();
		var progressMap = readJSON(KEYS.STORY_PROGRESS, {});
		var items = Object.keys(lib).map(function (k) { return lib[k]; });
		items.sort(function (a, b) { return (b.savedAt || 0) - (a.savedAt || 0); });

		// Also render Reading History
		var historyContainer = document.getElementById('my-history-mount');
		if (historyContainer) {
			var histItems = Object.keys(progressMap).map(function (k) { return progressMap[k]; });
			histItems.sort(function (a, b) { return (b.updatedAt || 0) - (a.updatedAt || 0); });
			if (histItems.length === 0) {
				historyContainer.innerHTML = '<p class="muted-note">Chapters you read will automatically appear here so you never lose your spot.</p>';
			} else {
				historyContainer.innerHTML = histItems.map(function (h) {
					var pct = h.scrollPct ? Math.round(h.scrollPct * 100) : 0;
					return (
						'<div class="library-row">' +
							'<div class="library-row__info">' +
								'<a class="library-row__title" href="' + escapeAttr(h.storyUrl || '#') + '">' + escapeHTML(h.storyTitle || 'Story') + '</a>' +
								'<span class="library-row__sub">Last read: ' + escapeHTML(h.chapterTitle || ('Chapter ' + h.chapterNum)) + (pct > 0 ? ' (' + pct + '%)' : '') + '</span>' +
							'</div>' +
							'<div class="library-row__actions">' +
								'<a class="btn btn--primary btn--sm" href="' + escapeAttr(h.chapterUrl || '#') + '">Resume →</a>' +
							'</div>' +
						'</div>'
					);
				}).join('');
			}
		}

		if (items.length === 0) {
			container.innerHTML =
				'<div class="empty-card">' +
					'<h3>Your Personal Library is Empty</h3>' +
					'<p>Tap "+ Save to Library" on any book or chapter to build your reading shelf right in your browser.</p>' +
					'<a class="btn btn--primary" href="' + escapeAttr((window.AmeriStoryConfig && AmeriStoryConfig.homeUrl) || '/') + '">Discover Stories</a>' +
				'</div>';
			return;
		}

		container.innerHTML = items.map(function (item) {
			var prog = progressMap[item.id];
			var actionUrl = (prog && prog.chapterUrl) ? prog.chapterUrl : item.url;
			var actionLabel = (prog && prog.chapterNum) ? ('Continue Ch. ' + prog.chapterNum + ' →') : 'Open Book →';
			return (
				'<div class="library-row">' +
					'<div class="library-row__info">' +
						'<a class="library-row__title" href="' + escapeAttr(item.url) + '">' + escapeHTML(item.title) + '</a>' +
						(item.author ? '<span class="library-row__sub">By ' + escapeHTML(item.author) + '</span>' : '') +
					'</div>' +
					'<div class="library-row__actions">' +
						'<a class="btn btn--primary btn--sm" href="' + escapeAttr(actionUrl) + '">' + escapeHTML(actionLabel) + '</a>' +
						'<button type="button" class="btn btn--ghost btn--sm js-bookmark-story" data-story-id="' + escapeAttr(item.id) + '">Remove</button>' +
					'</div>' +
				'</div>'
			);
		}).join('');
	}

	function escapeHTML(str) {
		return String(str || '')
			.replace(/&/g, '&amp;')
			.replace(/</g, '&lt;')
			.replace(/>/g, '&gt;')
			.replace(/"/g, '&quot;');
	}

	function escapeAttr(str) {
		return escapeHTML(str);
	}

	/* ------------------------------------------------------------------
	 * 7. Writer Studio Live Word Counter & Story->Chapter Auto-Numbering
	 * ------------------------------------------------------------------ */
	function initWriterStudio() {
		var editor = document.getElementById('writer-chapter-content');
		var counter = document.getElementById('writer-live-wordcount');
		if (editor && counter) {
			var updateCount = function () {
				var txt = editor.value.replace(/<[^>]*>/g, ' ').trim();
				var words = txt ? txt.split(/\s+/).length : 0;
				var mins = Math.max(1, Math.ceil(words / 235));
				counter.textContent = words.toLocaleString() + ' words · ~' + mins + ' min read';
			};
			editor.addEventListener('input', updateCount);
			updateCount();
		}

		var storySelect = document.getElementById('writer-story-select');
		var chNumInput = document.getElementById('writer-chapter-num');
		if (storySelect && chNumInput) {
			storySelect.addEventListener('change', function () {
				var opt = storySelect.options[storySelect.selectedIndex];
				var nextNum = opt ? opt.getAttribute('data-next-chapter') : '';
				if (nextNum) {
					chNumInput.value = nextNum;
				}
			});
		}
	}

	/* ------------------------------------------------------------------
	 * 8. Unified Visit, Unique Reader & Location Analytics Ping
	 * ------------------------------------------------------------------ */
	function initViewTracking() {
		if (!window.AmeriStoryConfig || !AmeriStoryConfig.ajaxUrl) return;
		if (navigator.webdriver) return;

		var pageType = AmeriStoryConfig.pageType || 'other';
		var postId = AmeriStoryConfig.postId || 0;
		var storyId = AmeriStoryConfig.storyId || 0;

		// Avoid duplicate increment on page refresh in same session tab
		var sessionKey = 'ameristory_pv_' + pageType + '_' + postId + '_' + window.location.pathname;
		try {
			if (sessionStorage.getItem(sessionKey)) return;
			sessionStorage.setItem(sessionKey, '1');
		} catch (e) {}

		var todayStr = '';
		try {
			todayStr = new Intl.DateTimeFormat('en-CA', {
				timeZone: 'Asia/Ho_Chi_Minh',
				year: 'numeric',
				month: '2-digit',
				day: '2-digit'
			}).format(new Date());
		} catch (e) {
			var vnNow = new Date(Date.now() + 7 * 3600 * 1000);
			todayStr = vnNow.getUTCFullYear() + '-' + String(vnNow.getUTCMonth() + 1).padStart(2, '0') + '-' + String(vnNow.getUTCDate()).padStart(2, '0');
		}
		var monthStr = todayStr.slice(0, 7);

		var uDay = 0;
		var uMonth = 0;
		var uAll = 0;
		try {
			if (localStorage.getItem('ameristory_uv_day') !== todayStr) {
				uDay = 1;
				localStorage.setItem('ameristory_uv_day', todayStr);
			}
			if (localStorage.getItem('ameristory_uv_month') !== monthStr) {
				uMonth = 1;
				localStorage.setItem('ameristory_uv_month', monthStr);
			}
			if (!localStorage.getItem('ameristory_uv_all')) {
				uAll = 1;
				localStorage.setItem('ameristory_uv_all', '1');
			}
		} catch (e) {
			uDay = 1;
		}

		var tz = '';
		try {
			tz = Intl.DateTimeFormat().resolvedOptions().timeZone || '';
		} catch (e) {}

		var body = new URLSearchParams();
		body.append('action', 'ameristory_track_visit');
		body.append('nonce', AmeriStoryConfig.nonce);
		body.append('page_type', pageType);
		body.append('post_id', String(postId));
		body.append('story_id', String(storyId));
		body.append('u_day', String(uDay));
		body.append('u_month', String(uMonth));
		body.append('u_all', String(uAll));
		body.append('tz', tz);
		body.append('ref', document.referrer || '');
		body.append('q', window.location.search || '');

		var endpoint = AmeriStoryConfig.trackUrl || AmeriStoryConfig.ajaxUrl;
		if (!endpoint) return;

		fetch(endpoint, {
			method: 'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body: body.toString(),
			credentials: 'same-origin',
			keepalive: true
		}).catch(function () {});
	}

	document.addEventListener('DOMContentLoaded', function () {
		initSiteChrome();
		initBookmarks();
		initContinueReadingUI();
		initTableOfContents();
		initChapterReader();
		renderLibraryPage();
		initWriterStudio();
		initViewTracking();
	});
})();
