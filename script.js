document.addEventListener('DOMContentLoaded', () => {

    // === Mobile Navigation & Dropdowns ===
    const hamburger = document.querySelector('.hamburger');
    const navMenu = document.querySelector('.nav-menu');
    
    if (hamburger && navMenu) {
        hamburger.addEventListener('click', (e) => {
            e.stopPropagation();
            navMenu.classList.toggle('active');
        });

        // Close nav when a non-dropdown link is clicked (mobile)
        navMenu.querySelectorAll('a').forEach(link => {
            link.addEventListener('click', () => {
                if (window.innerWidth <= 992) {
                    if (link.parentElement && link.parentElement.classList.contains('dropdown')) {
                        return;
                    }
                    navMenu.classList.remove('active');
                }
            });
        });

        // Close nav when clicking outside
        document.addEventListener('click', (e) => {
            if (navMenu.classList.contains('active') && !navMenu.contains(e.target) && !hamburger.contains(e.target)) {
                navMenu.classList.remove('active');
            }
        });
    }

    const dropdowns = document.querySelectorAll('.dropdown');
    dropdowns.forEach(dropdown => {
        const trigger = dropdown.querySelector(':scope > a');
        if (!trigger) return;
        trigger.addEventListener('click', function(e) {
            // For mobile/tablet view, toggle dropdown on click without closing navMenu
            if (window.innerWidth <= 992) {
                e.preventDefault();
                e.stopPropagation();
                const isOpen = dropdown.classList.contains('open');
                dropdowns.forEach(other => {
                    if (other !== dropdown) {
                        other.classList.remove('open');
                        const otherContent = other.querySelector('.dropdown-content');
                        if (otherContent) otherContent.style.display = '';
                    }
                });
                dropdown.classList.toggle('open', !isOpen);
                const content = dropdown.querySelector('.dropdown-content');
                if (content) content.style.display = '';
            }
        });
    });

    window.addEventListener('resize', () => {
        if (window.innerWidth > 992) {
            if (navMenu) navMenu.classList.remove('active');
            dropdowns.forEach(d => {
                d.classList.remove('open');
                const content = d.querySelector('.dropdown-content');
                if (content) content.style.display = '';
            });
        }
    });

    // === Home Banner Slider logic ===
    let slides = [];
    const mainBannerSection = document.getElementById('mainBannerSection') || document.querySelector('.main-banner');
    const prevBtn = document.getElementById('prevBtn');
    const nextBtn = document.getElementById('nextBtn');
    const bannerDotsContainer = document.getElementById('bannerDots');
    let currentSlide = 0;
    let slideInterval;
    let hoverBound = false;

    function loadSlideMedia(slideEl) {
        if (!slideEl) return;
        const imgEl = slideEl.querySelector('.slide-img');
        if (imgEl && imgEl.dataset.src && !imgEl.getAttribute('src')) {
            imgEl.setAttribute('src', imgEl.dataset.src);
        }
    }

    function updateBannerDots() {
        if (!bannerDotsContainer) return;
        const dots = bannerDotsContainer.querySelectorAll('.banner-dot');
        dots.forEach((d, idx) => d.classList.toggle('active', idx === currentSlide));
    }

    function renderBannerDots() {
        if (!bannerDotsContainer) return;
        if (slides.length <= 1) {
            bannerDotsContainer.style.display = 'none';
            bannerDotsContainer.innerHTML = '';
            return;
        }
        bannerDotsContainer.style.display = 'flex';
        bannerDotsContainer.innerHTML = Array.from(slides).map((_, idx) =>
            `<button type="button" class="banner-dot ${idx === currentSlide ? 'active' : ''}" aria-label="Slide ${idx + 1}" data-slide-index="${idx}"></button>`
        ).join('');
        bannerDotsContainer.querySelectorAll('.banner-dot').forEach(dot => {
            dot.addEventListener('click', () => {
                const targetIdx = parseInt(dot.getAttribute('data-slide-index'), 10);
                if (!isNaN(targetIdx)) {
                    showSlide(targetIdx);
                    resetSlideInterval();
                }
            });
        });
    }

    function showSlide(index) {
        if (slides.length === 0) return;
        slides.forEach(slide => slide.classList.remove('active'));
        if (index >= slides.length) {
            currentSlide = 0;
        } else if (index < 0) {
            currentSlide = slides.length - 1;
        } else {
            currentSlide = index;
        }

        const activeSlide = slides[currentSlide];
        loadSlideMedia(activeSlide);
        // Preload next slide for zero flicker
        if (slides.length > 1) {
            loadSlideMedia(slides[(currentSlide + 1) % slides.length]);
        }

        if (activeSlide) {
            activeSlide.classList.add('active');
        }
        updateBannerDots();
    }

    function autoSlide() {
        showSlide(currentSlide + 1);
    }

    function startSlideIter() {
        clearInterval(slideInterval);
        if (slides.length > 1) {
            slideInterval = setInterval(autoSlide, 5000);
        }
    }

    function resetSlideInterval() {
        clearInterval(slideInterval);
        startSlideIter();
    }

    function initHomeSlider() {
        slides = document.querySelectorAll('.slide');
        if (slides.length > 0) {
            currentSlide = 0;
            loadSlideMedia(slides[0]);
            if (slides.length > 1) {
                loadSlideMedia(slides[1]);
            }
            renderBannerDots();
            startSlideIter();
            const homeSliderEl = document.getElementById('homeSlider');
            if (homeSliderEl && !homeSliderEl.dataset.lightboxBound) {
                homeSliderEl.dataset.lightboxBound = '1';
                homeSliderEl.addEventListener('click', (e) => {
                    const img = e.target.closest('.slide-img');
                    if (img && typeof window.openPhotoLightbox === 'function') {
                        window.openPhotoLightbox(img.currentSrc || img.src, img.alt || 'Department Photo');
                    }
                });
            }
            if (mainBannerSection && !hoverBound) {
                hoverBound = true;
                mainBannerSection.addEventListener('mouseenter', () => clearInterval(slideInterval));
                mainBannerSection.addEventListener('mouseleave', () => startSlideIter());
            }
        }
    }

    if (nextBtn) {
        nextBtn.addEventListener('click', () => {
            showSlide(currentSlide + 1);
            resetSlideInterval();
        });
    }
    if (prevBtn) {
        prevBtn.addEventListener('click', () => {
            showSlide(currentSlide - 1);
            resetSlideInterval();
        });
    }

    function loadHomepageSlider() {
        const homeSlider = document.getElementById('homeSlider');
        if (!homeSlider) return;

        fetch('manage_slides.php')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success' && data.slides && data.slides.length > 0) {
                homeSlider.innerHTML = data.slides.map((s, index) => {
                    const activeClass = index === 0 ? 'active' : '';
                    const safeUrl = escapeHtmlStr(s.image_url);
                    if (index === 0) {
                        return `
                            <div class="slide ${activeClass}">
                                <img class="slide-img" src="${safeUrl}" alt="NWP Engineering Slide ${index + 1}">
                            </div>
                        `;
                    }
                    return `
                        <div class="slide ${activeClass}">
                            <img class="slide-img" data-src="${safeUrl}" alt="NWP Engineering Slide ${index + 1}">
                        </div>
                    `;
                }).join('');

                const controlsContainer = document.querySelector('.banner-controls');
                if (data.slides.length === 1 && controlsContainer) {
                    controlsContainer.style.display = 'none';
                } else if (controlsContainer) {
                    controlsContainer.style.display = 'flex';
                }
            }
            initHomeSlider();
        })
        .catch(err => {
            console.error("Failed to load database slider, falling back to static slides:", err);
            initHomeSlider();
        });
    }

    loadHomepageSlider();

    // === Tab Switching Logic scoped to parent containers ===
    document.querySelectorAll('.announcement-tabs').forEach(tabContainer => {
        const btns = tabContainer.querySelectorAll('.tab-btn');
        btns.forEach(btn => {
            btn.addEventListener('click', function() {
                btns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                
                const tab = this.getAttribute('data-tab');
                const containerId = tabContainer.id;
                if (containerId === 'announcementTabs') {
                    renderAnnouncements(tab);
                } else if (containerId === 'newsTabs') {
                    renderNews(tab);
                } else if (containerId === 'coursesTabs') {
                    renderCourses(tab);
                } else if (containerId === 'linksTabs') {
                    renderLinks(tab);
                }
            });
        });
    });

    // === Projects Modal Logic ===
    const projectsModal = document.getElementById('projectsModal');
    const closeProjectsModal = document.getElementById('closeProjectsModal');
    
    if(closeProjectsModal && projectsModal) {
        closeProjectsModal.addEventListener('click', () => {
            projectsModal.classList.remove('active');
        });
        window.addEventListener('click', (e) => {
            if (e.target === projectsModal) projectsModal.classList.remove('active');
        });
    }

    // === Completed Projects Modal Logic ===
    const completedProjectsModal = document.getElementById('completedProjectsModal');
    const closeCompletedProjectsModal = document.getElementById('closeCompletedProjectsModal');
    
    if(closeCompletedProjectsModal && completedProjectsModal) {
        closeCompletedProjectsModal.addEventListener('click', () => {
            completedProjectsModal.classList.remove('active');
        });
        window.addEventListener('click', (e) => {
            if (e.target === completedProjectsModal) completedProjectsModal.classList.remove('active');
        });
    }

    window.openCompletedProjectsModal = function() {
        if (completedProjectsModal) {
            completedProjectsModal.classList.add('active');
            renderProjectsContent();
        }
    };

    window.openProjectsTab = function(tabId) {
        const panes = document.querySelectorAll('.projects-pane');
        const tabBtns = document.querySelectorAll('.projects-tab-btn');
        panes.forEach(p => p.style.display = 'none');
        tabBtns.forEach(b => b.classList.remove('active'));
        
        const activePane = document.getElementById(`ptab-${tabId}`);
        const activeBtn = document.querySelector(`.projects-tab-btn[data-tab="${tabId}"]`);
        if(activePane) activePane.style.display = 'block';
        if(activeBtn) activeBtn.classList.add('active');
        if (projectsModal) projectsModal.classList.add('active');
    };

    document.querySelectorAll('.projects-tab-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            openProjectsTab(btn.dataset.tab);
        });
    });

    // === Downloads Modal Logic ===
    const downloadsModal = document.getElementById('downloadsModal');
    const closeDownloadsModal = document.getElementById('closeDownloadsModal');
    
    if(closeDownloadsModal && downloadsModal) {
        closeDownloadsModal.addEventListener('click', () => {
            downloadsModal.classList.remove('active');
        });
        window.addEventListener('click', (e) => {
            if (e.target === downloadsModal) downloadsModal.classList.remove('active');
        });
    }

    window.openDownloadsTab = function(tabId) {
        const panes = document.querySelectorAll('.downloads-pane');
        const tabBtns = document.querySelectorAll('.downloads-tab-btn');
        panes.forEach(p => p.style.display = 'none');
        tabBtns.forEach(b => b.classList.remove('active'));
        
        const activePane = document.getElementById(`dtab-${tabId}`);
        const activeBtn = document.querySelector(`.downloads-tab-btn[data-tab="${tabId}"]`);
        if(activePane) activePane.style.display = 'block';
        if(activeBtn) activeBtn.classList.add('active');
        if (downloadsModal) downloadsModal.classList.add('active');
    };

    document.querySelectorAll('.downloads-tab-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            openDownloadsTab(btn.dataset.tab);
        });
    });

    // === About Us Modal Logic ===
    const aboutUsModal = document.getElementById('aboutUsModal');
    const closeAboutModal = document.getElementById('closeAboutModal');
    
    if(closeAboutModal && aboutUsModal) {
        closeAboutModal.addEventListener('click', () => {
            aboutUsModal.classList.remove('active');
        });
        
        window.addEventListener('click', (e) => {
            if (e.target === aboutUsModal) {
                aboutUsModal.classList.remove('active');
            }
        });
    }

    window.openAboutUsTab = function(tabId) {
        const panes = document.querySelectorAll('.about-pane');
        const tabBtns = document.querySelectorAll('.about-tab-btn');
        
        panes.forEach(pane => pane.style.display = 'none');
        tabBtns.forEach(btn => btn.classList.remove('active'));
        
        const activePane = document.getElementById(`tab-${tabId}`);
        const activeBtn = document.querySelector(`.about-tab-btn[data-tab="${tabId}"]`);
        
        if(activePane) activePane.style.display = 'block';
        if(activeBtn) activeBtn.classList.add('active');
        
        if (aboutUsModal) {
            aboutUsModal.classList.add('active');
        }
    };
    
    document.querySelectorAll('.about-tab-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            openAboutUsTab(btn.dataset.tab);
        });
    });

    // === JSON Translations Logic ===
    let activeLanguage = localStorage.getItem('selectedLanguage') || 'en';
    document.documentElement.setAttribute('lang', activeLanguage);
    window.setLanguage = setLanguage;

    function setLanguage(lang) {
        if (typeof translationsData === 'undefined' || !translationsData[lang]) return;

        activeLanguage = lang;
        localStorage.setItem('selectedLanguage', lang);
        document.documentElement.setAttribute('lang', lang);

        document.querySelectorAll('#langSwitcher a').forEach(a => {
            if (a.getAttribute('data-lang') === lang) {
                a.classList.add('active');
            } else {
                a.classList.remove('active');
            }
        });

        const vocab = translationsData[lang];

        document.querySelectorAll('[data-i18n]').forEach(el => {
            const key = el.getAttribute('data-i18n');
            if (vocab[key]) {
                el.innerText = vocab[key];
            }
        });

        document.querySelectorAll('[data-i18n-placeholder]').forEach(el => {
            const key = el.getAttribute('data-i18n-placeholder');
            if (vocab[key]) {
                el.setAttribute('placeholder', vocab[key]);
            }
        });

        // Update dynamic content when language changes
        try {
            if (typeof applySiteSettings === 'function') {
                applySiteSettings();
            }
        } catch (e) {
            console.error("Error applying site settings:", e);
        }
        try {
            if (typeof renderProjectsContent === 'function') {
                renderProjectsContent();
            }
        } catch (e) {
            console.error("Error rendering projects content:", e);
        }
        try {
            if (typeof populateDynamicData === 'function') {
                populateDynamicData(lang);
            }
        } catch (e) {
            console.error("Error populating dynamic data:", e);
        }
        try {
            if (typeof renderAnnouncements === 'function') {
                const activeAnnTab = document.querySelector('#announcementTabs .tab-btn.active')?.getAttribute('data-tab') || 'internal';
                renderAnnouncements(activeAnnTab);
            }
        } catch (e) {
            console.error("Error rendering announcements:", e);
        }
        try {
            if (typeof renderNews === 'function') {
                const activeNewsTab = document.querySelector('#newsTabs .tab-btn.active')?.getAttribute('data-tab') || 'dept-news';
                renderNews(activeNewsTab);
            }
        } catch (e) {
            console.error("Error rendering news:", e);
        }
        try {
            if (typeof renderCourses === 'function') {
                const activeCourseTab = document.querySelector('#coursesTabs .tab-btn.active')?.getAttribute('data-tab') || 'upcoming';
                renderCourses(activeCourseTab);
            }
        } catch (e) {
            console.error("Error rendering courses:", e);
        }
        try {
            if (typeof renderLinks === 'function') {
                const activeLinkTab = document.querySelector('#linksTabs .tab-btn.active')?.getAttribute('data-tab') || 'govt-links';
                renderLinks(activeLinkTab);
            }
        } catch (e) {
            console.error("Error rendering links:", e);
        }
        try {
            if (typeof renderDownloadsList === 'function') {
                renderDownloadsList();
            }
        } catch (e) {
            console.error("Error rendering downloads:", e);
        }
        try {
            if (typeof renderProcurementsList === 'function') {
                renderProcurementsList();
            }
        } catch (e) {
            console.error("Error rendering procurements:", e);
        }
        try {
            if (typeof renderGalleryList === 'function') {
                renderGalleryList();
            }
        } catch (e) {
            console.error("Error rendering gallery:", e);
        }
        try {
            if (typeof renderStaffTable === 'function') {
                renderStaffTable();
            }
        } catch (e) {
            console.error("Error rendering staff:", e);
        }
        try {
            if (typeof renderRtiOfficersList === 'function' && window.globalRtiOfficersList) {
                renderRtiOfficersList(window.globalRtiOfficersList);
            }
        } catch (e) {
            console.error("Error rendering RTI officers:", e);
        }
        try {
            if (typeof renderCitizenCharter === 'function') {
                renderCitizenCharter(lang);
            }
        } catch (e) {
            console.error("Error rendering Citizen Charter:", e);
        }
        try {
            if (typeof renderMapDivisionCard === 'function' && window.activeMapSlug) {
                renderMapDivisionCard(window.activeMapSlug, lang);
            }
        } catch (e) {
            console.error("Error rendering map division card:", e);
        }
    }
 
    // Load translations dynamically from JSON
    fetch('translations.json?v=20')
        .then(res => res.json())
        .then(data => {
            try {
                if (typeof translationsData !== 'undefined') {
                    for (let lang in data) {
                        if (translationsData[lang]) {
                            Object.assign(translationsData[lang], data[lang]);
                        } else {
                            translationsData[lang] = data[lang];
                        }
                    }
                }
            } catch (e) {
                console.error("Error merging translations JSON:", e);
            }
            setLanguage(activeLanguage);
        })
        .catch(err => {
            console.warn("Could not fetch translations.json, using fallback translationsData", err);
            setLanguage(activeLanguage);
        });

    const langLinks = document.querySelectorAll('#langSwitcher a[data-lang]');
    langLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const selectedLang = link.getAttribute('data-lang');
            setLanguage(selectedLang);
        });
    });

    // === Global Search Bar Logic ===
    const searchInputs = document.querySelectorAll('.search-bar input');
    const searchBtns = document.querySelectorAll('.search-bar button');

    function executeSearch(query) {
        query = query.toLowerCase().trim();
        if (!query) return;

        const divisionKeywords = {
            "head": "head-office", "office": "head-office",
            "kurunegala": "kurunegala", "kuliyapitiya": "kuliyapitiya",
            "maho": "maho", "ridigama": "ridigama", "wariyapola": "wariyapola",
            "puttalam": "puttalam", "wennappuwa": "wennappuwa"
        };

        for (let key in divisionKeywords) {
            if (query.includes(key)) {
                window.location.href = `division.html?id=${divisionKeywords[key]}`;
                return;
            }
        }

        if (query.includes("division") || query.includes("divisions")) {
            window.location.href = "index.html";
            return;
        }

        let currentPath = window.location.pathname.toLowerCase();
        let isHome = currentPath.endsWith('index.html') || currentPath.endsWith('/') || !currentPath.includes('.html');

        const goToHomeAndScroll = (hash) => {
            if (isHome) {
                const el = document.querySelector(hash);
                if (el) { 
                    el.scrollIntoView({ behavior: 'smooth' }); 
                    return; 
                }
            }
            window.location.href = `index.html${hash}`;
        };

        if (query.includes("charter") || query.includes("citizen") || query.includes("complaint") || query.includes("redressal") || query.includes("පුරවැසි") || query.includes("ප්‍රඥප්තිය") || query.includes("சாசனம்")) {
            if (isHome && typeof openAboutUsTab === 'function') {
                openAboutUsTab('citizen');
            } else {
                window.location.href = "index.html?open=citizen";
            }
        } else if (query.includes("vision") || query.includes("mission") || query.includes("about")) {
            goToHomeAndScroll("#vision");
        } else if (query.includes("news") || query.includes("latest")) {
            goToHomeAndScroll("#news");
        } else if (query.includes("announcement") || query.includes("event") || query.includes("exam") || query.includes("vacancy") || query.includes("training") || query.includes("course")) {
            if (isHome) { window.scrollTo({ top: 500, behavior: 'smooth' }); } 
            else { window.location.href = "index.html"; }
        } else if (query.includes("download") || query.includes("format") || query.includes("circular") || query.includes("rate") || query.includes("right to information")) {
            alert("Please navigate to the 'Downloads' section in the top menu bar.");
        } else if (query.includes("contact") || query.includes("address") || query.includes("phone") || query.includes("email") || query.includes("location") || query.includes("map")) {
            goToHomeAndScroll("#contact");
        } else if (query.includes("services") || query.includes("service") || query.includes("investigation") || query.includes("engineering") || query.includes("construction") || query.includes("maintenance")) {
            if (isHome) { 
                openServicesTab('investigations'); 
            } else { 
                window.location.href = "index.html?open=services"; 
            }
        } else if (query.includes("procurement") || query.includes("tender")) {
            if (isHome) {
                openServicesTab('engineering'); // Bid docs & procurement are in engineering services tab
            } else {
                window.location.href = "index.html?open=services";
            }
        } else {
            alert(`No exact match found for "${query}". Try searching for a specific division (e.g. 'Kurunegala'), 'news', or 'contact'.`);
        }
    }

    searchBtns.forEach((btn, index) => {
        btn.addEventListener('click', () => {
            if (searchInputs[index]) executeSearch(searchInputs[index].value);
        });
    });

    searchInputs.forEach((input) => {
        input.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                executeSearch(input.value);
            }
        });
    });

    // === Services Modal Logic ===
    const servicesModal = document.getElementById('servicesModal');
    const closeServicesModal = document.getElementById('closeServicesModal');
    
    if(closeServicesModal && servicesModal) {
        closeServicesModal.addEventListener('click', () => {
            servicesModal.classList.remove('active');
        });
        window.addEventListener('click', (e) => {
            if (e.target === servicesModal) servicesModal.classList.remove('active');
        });
    }

    window.openServicesTab = function(tabId) {
        const panes = document.querySelectorAll('.services-pane');
        const tabBtns = document.querySelectorAll('.services-tab-btn');
        panes.forEach(p => p.style.display = 'none');
        tabBtns.forEach(b => b.classList.remove('active'));
        
        const activePane = document.getElementById(`stab-${tabId}`);
        const activeBtn = document.querySelector(`.services-tab-btn[data-tab="${tabId}"]`);
        if(activePane) activePane.style.display = 'block';
        if(activeBtn) activeBtn.classList.add('active');
        if (servicesModal) servicesModal.classList.add('active');
    };

    document.querySelectorAll('.services-tab-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            openServicesTab(btn.dataset.tab);
        });
    });

    // === Check URL params to open modals on load ===
    const urlParams = new URLSearchParams(window.location.search);
    const openParam = urlParams.get('open');
    if (openParam === 'services' && typeof openServicesTab === 'function') {
        openServicesTab('investigations');
    } else if (openParam === 'procurement' && typeof openProcurementsModal === 'function') {
        openProcurementsModal();
    } else if (openParam && ['overview', 'orgchart', 'objectives', 'achievements', 'citizen', 'staff'].includes(openParam) && typeof openAboutUsTab === 'function') {
        openAboutUsTab(openParam);
    } else if (openParam && openParam.startsWith('dl-') && typeof openDownloadsTab === 'function') {
        openDownloadsTab(openParam.replace('dl-', ''));
    }

    // === Premium Email Link Helper (Event Delegation) ===
    document.addEventListener('click', function(e) {
        const link = e.target.closest('a[href^="mailto:"]');
        if (!link) return;
        
        e.preventDefault();
        const email = link.getAttribute('href').replace('mailto:', '');
        
        // Remove existing email popup if open
        const existingPopup = document.getElementById('emailHelperPopup');
        if (existingPopup) existingPopup.remove();
        
        // Create popup menu
        const popup = document.createElement('div');
        popup.id = 'emailHelperPopup';
        popup.style.cssText = `
            position: absolute;
            background: white;
            border: 1px solid #cbd5e1;
            box-shadow: 0 10px 25px rgba(0,0,0,0.15);
            border-radius: 8px;
            padding: 6px 0;
            z-index: 2500;
            min-width: 220px;
            font-size: 0.85rem;
            display: flex;
            flex-direction: column;
            font-family: inherit;
        `;
        
        // Position the popup near the link
        const rect = link.getBoundingClientRect();
        popup.style.top = `${window.scrollY + rect.bottom + 5}px`;
        popup.style.left = `${window.scrollX + rect.left}px`;
        
        // Options HTML
        popup.innerHTML = `
            <a href="https://mail.google.com/mail/?view=cm&fs=1&to=${encodeURIComponent(email)}" target="_blank" style="padding: 10px 15px; color: #1e293b; display: flex; align-items: center; gap: 10px; text-decoration: none; transition: 0.2s;"><i class="fab fa-google" style="color: #ea4335; font-size: 1rem;"></i> Open in Gmail</a>
            <a href="https://compose.mail.yahoo.com/?to=${encodeURIComponent(email)}" target="_blank" style="padding: 10px 15px; color: #1e293b; display: flex; align-items: center; gap: 10px; text-decoration: none; transition: 0.2s;"><i class="fab fa-yahoo" style="color: #6001d2; font-size: 1rem;"></i> Open in Yahoo Mail</a>
            <a href="#" id="popupCopyBtn" style="padding: 10px 15px; color: #1e293b; display: flex; align-items: center; gap: 10px; text-decoration: none; transition: 0.2s;"><i class="fas fa-copy" style="color: #64748b; font-size: 1rem;"></i> Copy Email Address</a>
            <a href="mailto:${email}" style="padding: 10px 15px; color: #1e293b; display: flex; align-items: center; gap: 10px; border-top: 1px solid #e2e8f0; text-decoration: none; transition: 0.2s;"><i class="fas fa-envelope" style="color: #1d4ed8; font-size: 1rem;"></i> Use Default Mail App</a>
        `;
        
        document.body.appendChild(popup);
        
        // Hover styles for options
        const popupLinks = popup.querySelectorAll('a');
        popupLinks.forEach(pLink => {
            pLink.addEventListener('mouseenter', () => pLink.style.background = '#f1f5f9');
            pLink.addEventListener('mouseleave', () => pLink.style.background = 'transparent');
        });
        
        // Copy action
        const copyBtn = popup.querySelector('#popupCopyBtn');
        copyBtn.addEventListener('click', function(eBtn) {
            eBtn.preventDefault();
            navigator.clipboard.writeText(email).then(() => {
                copyBtn.innerHTML = '<i class="fas fa-check" style="color: #10b981; font-size: 1rem;"></i> Address Copied!';
                setTimeout(() => {
                    popup.remove();
                }, 1000);
            });
        });
        
        // Close popup on click outside
        const closeHandler = function(eWindow) {
            if (!popup.contains(eWindow.target) && eWindow.target !== link && !link.contains(eWindow.target)) {
                popup.remove();
                document.removeEventListener('click', closeHandler);
            }
        };
        setTimeout(() => {
            document.addEventListener('click', closeHandler);
        }, 50);
    });

    // === Dynamic CMS Loading ===
    let siteSettings = {};
    let globalProjects = [];
    let globalDownloads = [];
    let globalStaff = [];
    let globalProcurements = [];
    let globalGallery = [];

    function pickLang(obj, baseField, lang) {
        if (!obj) return '';
        const useLang = lang || activeLanguage || 'en';
        const suffixVal = obj[`${baseField}_${useLang}`];
        if (suffixVal !== undefined && suffixVal !== null && String(suffixVal).trim() !== '') {
            return String(suffixVal);
        }
        if (obj[baseField] && typeof obj[baseField] === 'object') {
            return obj[baseField][useLang] || obj[baseField].en || '';
        }
        const enVal = obj[`${baseField}_en`];
        if (enVal !== undefined && enVal !== null && String(enVal).trim() !== '') {
            return String(enVal);
        }
        const plainVal = obj[baseField];
        return plainVal !== undefined && plainVal !== null ? String(plainVal) : '';
    }

    function buildSafeFileUrl(fileUrl, title, forceDownload) {
        if (!fileUrl || typeof fileUrl !== 'string') return '';
        const clean = fileUrl.trim();
        if (clean === '' || clean === '#') return '';
        const norm = clean.replace(/\\/g, '/').replace(/^\/+/, '');
        if (norm.startsWith('uploads/')) {
            let url = 'download_file.php?file=' + encodeURIComponent(norm);
            if (forceDownload) url += '&download=1';
            if (title) url += '&name=' + encodeURIComponent(title);
            return url;
        }
        return clean;
    }

    function isPdfFileUrl(url) {
        if (!url || typeof url !== 'string') return false;
        const trimmed = url.trim();
        if (trimmed === '' || trimmed === '#') return false;
        return /\.pdf(\?.*)?$/i.test(trimmed);
    }

    function getPdfImagesBtnLabel(lang) {
        if (lang === 'si') return 'පින්තූර ලෙස ගන්න';
        if (lang === 'ta') return 'படங்களாகப் பதிவிறக்க';
        return 'Save as Pictures';
    }

    function renderDownloadsList() {
        const rateBooksList = document.getElementById('rate_books-list');
        const typePlansList = document.getElementById('type_plans-list');
        const progressReportsList = document.getElementById('progress_reports-list');
        const rtiList = document.getElementById('rti-list');
        const lang = activeLanguage || 'en';
        const lblDownload = lang === 'si' ? 'භාගත කරන්න' : (lang === 'ta' ? 'பதிவிறக்க' : 'Download');
        const lblNotUploaded = lang === 'si' ? 'ගොනුව උඩුගත කර නොමැත' : (lang === 'ta' ? 'கோப்பு பதிவேற்றப்படவில்லை' : 'File Not Uploaded');
        const lblSaveAsPics = getPdfImagesBtnLabel(lang);

        const renderCategory = (listEl, catName) => {
            if (!listEl) return;
            const filtered = globalDownloads.filter(d => d.category === catName);

            if (filtered.length > 0) {
                listEl.innerHTML = filtered.map(d => {
                    const title = pickLang(d, 'title', lang);
                    const desc = pickLang(d, 'description', lang) || d.desc || '';
                    const safeTitle = escapeHtmlStr(title);
                    const dlHref = buildSafeFileUrl(d.file_url, title, true);
                    const previewHref = buildSafeFileUrl(d.file_url, '', false);
                    const hasFile = dlHref !== '';
                    const dlBtnHtml = hasFile
                        ? `<a href="${escapeHtmlStr(dlHref)}" class="dl-btn" style="text-decoration:none;"><i class="fas fa-cloud-download-alt"></i> ${escapeHtmlStr(lblDownload)}</a>`
                        : `<span style="font-size:0.8rem; color:#64748b; background:#f1f5f9; border:1px solid #cbd5e1; padding:7px 12px; border-radius:6px; white-space:nowrap;"><i class="fas fa-clock"></i> ${escapeHtmlStr(lblNotUploaded)}</span>`;
                    const pdfBtnHtml = (hasFile && isPdfFileUrl(d.file_url))
                        ? `<button type="button" class="dl-img-btn" data-pdf-images-url="${escapeHtmlStr(previewHref)}" data-pdf-images-title="${safeTitle}"><i class="fas fa-images"></i> ${escapeHtmlStr(lblSaveAsPics)}</button>`
                        : '';
                    return `
                        <div class="download-item">
                            <div class="download-info">
                                <div class="icon-box"><i class="fas ${d.icon_class || 'fa-file-alt'}"></i></div>
                                <div class="dl-text">
                                    <strong>${safeTitle}</strong>
                                    <p>${escapeHtmlStr(desc)}</p>
                                </div>
                            </div>
                            <div class="dl-actions-group">
                                ${dlBtnHtml}
                                ${pdfBtnHtml}
                            </div>
                        </div>
                    `;
                }).join('');
            } else {
                listEl.innerHTML = '<p style="padding:10px; color:#64748b;">No files available in this category.</p>';
            }
        };

        renderCategory(rateBooksList, 'rate_books');
        renderCategory(typePlansList, 'type_plans');
        renderCategory(progressReportsList, 'progress_reports');
        renderCategory(rtiList, 'rti');
    }

    function fetchDownloads() {
        fetch('manage_downloads.php')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                globalDownloads = data.downloads || [];
                renderDownloadsList();
            }
        })
        .catch(err => console.error("Downloads load failed:", err));
    }

    function fetchRtiOfficers() {
        const container = document.getElementById('rti-officers-container');
        if (!container) return;

        fetch('manage_rti_officers.php')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                renderRtiOfficersList(data.officers);
            }
        })
        .catch(err => console.error("Error loading RTI officers:", err));
    }

    window.globalRtiOfficersList = [];
    function renderRtiOfficersList(officers) {
        const container = document.getElementById('rti-officers-container');
        if (!container || !officers) return;
        
        window.globalRtiOfficersList = officers;
        const lang = activeLanguage;

        if (officers.length === 0) {
            container.innerHTML = '<p style="padding:10px; color:#64748b; font-style:italic; grid-column: 1 / -1;">No RTI officers details available at the moment.</p>';
            return;
        }

        container.innerHTML = officers.map(o => {
            const name = o['name_' + lang] || o.name_en;
            const designation = o['designation_' + lang] || o.designation_en;
            const address = o['address_' + lang] || o.address_en;
            
            let roleLabel = '';
            if (o.role_type === 'designated') {
                roleLabel = (typeof translationsData !== 'undefined' && translationsData[lang] && translationsData[lang]['lbl_rti_designated'])
                    ? translationsData[lang]['lbl_rti_designated']
                    : (lang === 'si' ? 'නම් කළ නිලධාරියා' : (lang === 'ta' ? 'குறிக்கப்பட்ட அதிகாரி' : 'Designated Officer'));
            } else {
                roleLabel = (typeof translationsData !== 'undefined' && translationsData[lang] && translationsData[lang]['lbl_rti_information'])
                    ? translationsData[lang]['lbl_rti_information']
                    : (lang === 'si' ? 'තොරතුරු නිලධාරි' : (lang === 'ta' ? 'தகவல் அதிகாரி' : 'Information Officer'));
            }

            return `
                <div class="officer-card" style="padding: 20px; text-align: left; background: #ffffff; border-radius: 8px; border: 1px solid #d5dde8;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 12px; flex-wrap: wrap; gap: 8px;">
                        <span style="background: ${o.role_type === 'designated' ? 'var(--accent-gold)' : 'var(--primary-blue)'}; color: ${o.role_type === 'designated' ? 'var(--portal-dark)' : 'white'}; padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase;">
                            ${roleLabel}
                        </span>
                    </div>
                    <h4 style="font-size: 1.15rem; color: var(--portal-blue); font-weight: 700; margin-bottom: 5px;">${name}</h4>
                    <p style="font-size: 0.85rem; color: #475569; font-weight: 600; text-transform: uppercase; margin-bottom: 15px; letter-spacing: 0.5px;">${designation}</p>
                    
                    <div style="display: flex; flex-direction: column; gap: 8px; font-size: 0.9rem; color: #334155;">
                        <div><i class="fas fa-phone-alt" style="color: var(--accent-gold); width: 20px;"></i> ${o.phone}</div>
                        <div><i class="fas fa-envelope" style="color: var(--accent-gold); width: 20px;"></i> <a href="mailto:${o.email}" style="color: var(--primary-light); text-decoration: none;">${o.email}</a></div>
                        ${address ? `<div><i class="fas fa-map-marker-alt" style="color: var(--accent-gold); width: 20px;"></i> ${address}</div>` : ''}
                    </div>
                </div>
            `;
        }).join('');
    }

    function renderStaffTable() {
        const staffBody = document.getElementById('aboutStaffTableBody');
        if (!staffBody || !globalStaff || globalStaff.length === 0) return;
        const lang = activeLanguage || 'en';
        const sortedOfficers = [...globalStaff].sort((a, b) => parseInt(a.id) - parseInt(b.id));
        let index = 1;
        staffBody.innerHTML = sortedOfficers.map(o => {
            const nameVal = (lang !== 'en' && o['name_' + lang]) ? o['name_' + lang] : (o.name || o.name_en || '');
            const titleVal = (lang !== 'en' && o['title_' + lang]) ? o['title_' + lang] : (o.title || o.title_en || '');
            return `
                <tr>
                    <td>${index++}</td>
                    <td><strong>${escapeHtmlStr(nameVal)}</strong></td>
                    <td>${escapeHtmlStr(titleVal)}</td>
                    <td>${escapeHtmlStr(o.division || 'Head Office')}</td>
                    <td>
                        ${o.email ? `<a href="mailto:${escapeHtmlStr(o.email)}"><i class="far fa-envelope"></i> ${escapeHtmlStr(o.email)}</a>` : 'N/A'}
                    </td>
                </tr>
            `;
        }).join('');
    }

    function fetchStaff() {
        const staffBody = document.getElementById('aboutStaffTableBody');
        if (!staffBody) return;

        fetch('manage_officers.php')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success' && data.officers.length > 0) {
                globalStaff = data.officers;
                renderStaffTable();
            }
        })
        .catch(err => console.error("Staff load failed:", err));
    }

    let globalAchievements = [];
    function fetchAchievements() {
        fetch('manage_achievements.php')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                globalAchievements = data.achievements;
                renderAchievements();
            }
        })
        .catch(err => console.error("Error loading achievements:", err));
    }

    function renderAchievements() {
        const container = document.getElementById('achievementsListContainer');
        if (!container) return;
        const lang = activeLanguage;

        if (globalAchievements.length === 0) {
            container.innerHTML = '<p style="padding:15px; color:#64748b; font-style:italic;">No achievements available at the moment.</p>';
            return;
        }

        container.innerHTML = globalAchievements.map(a => {
            const title = a['title_' + lang] || a.title_en;
            const desc = a['description_' + lang] || a.description_en;
            const icon = a.icon_class || 'fa-trophy';
            return `
                <div class="achievement-highlight-box" style="margin-top: 0;">
                    <i class="fas ${icon} highlight-trophy-icon"></i>
                    <div>
                        <h4 style="color: var(--primary-blue); font-weight: 700; margin-bottom: 5px; font-size: 1.2rem; text-align: left;">${title}</h4>
                        <p style="font-size: 1.05rem; line-height: 1.7; color: #475569; margin: 0; font-style: italic; text-align: justify !important;">${desc}</p>
                    </div>
                </div>
            `;
        }).join('');
    }

    function loadSiteSettings() {
        fetch('manage_settings.php?increment=1')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                siteSettings = data.settings;
                applySiteSettings();
            }
        })
        .catch(err => console.error("Error loading settings:", err));

        fetchProjects();
        fetchDownloads();
        fetchStaff();
        fetchAnnouncements();
        fetchNews();
        fetchCourses();
        fetchLinks();
        fetchAchievements();
        fetchRtiOfficers();
        fetchLiveDivisions();
        fetchLiveCitizenCharter();
    }

    function applySiteSettings() {
        const lang = activeLanguage;
        // About Us Modal fields
        const overviewEl = document.getElementById('aboutOverviewText');
        const objectivesEl = document.getElementById('aboutObjectivesText');

        if (overviewEl && siteSettings.about_overview) overviewEl.innerText = siteSettings.about_overview[lang] || siteSettings.about_overview.en;
        if (objectivesEl && siteSettings.about_objectives) objectivesEl.innerText = siteSettings.about_objectives[lang] || siteSettings.about_objectives.en;

        // Homepage Vision & Mission panels (editable from Admin -> Settings)
        const homeVisionEl = document.getElementById('homeVisionText');
        const homeMissionEl = document.getElementById('homeMissionText');
        if (homeVisionEl && siteSettings.vision_text) {
            const vTxt = siteSettings.vision_text[lang] || siteSettings.vision_text.en;
            if (vTxt && vTxt.trim()) homeVisionEl.innerText = vTxt.trim();
        }
        if (homeMissionEl && siteSettings.mission_text) {
            const mTxt = siteSettings.mission_text[lang] || siteSettings.mission_text.en;
            if (mTxt && mTxt.trim()) homeMissionEl.innerText = mTxt.trim();
        }

        // Divisions Map Image (editable from Admin -> Divisions -> Divisions Map Image)
        const mapImgUrl = siteSettings.divisions_map_url ? (siteSettings.divisions_map_url[lang] || siteSettings.divisions_map_url.en) : '';
        const finalMapImgUrl = (mapImgUrl && mapImgUrl !== '#') ? mapImgUrl : 'divisional_map.jpg?v=2';
        const homeMapImg = document.getElementById('homeDivisionsMapImg');
        const lbMapImg = document.getElementById('lightboxDivisionsMapImg');
        if (homeMapImg) homeMapImg.src = finalMapImgUrl;
        if (lbMapImg) lbMapImg.src = finalMapImgUrl;

        // Organization Chart Image & Caption (editable from Admin -> Organization Chart)
        const defaultOrgChart = 'DEPARTMENT ORGANISATION CHRT 1-Model.jpg (1).jpeg';
        let finalOrgChart = defaultOrgChart;
        if (siteSettings.org_chart_url) {
            const langChart = siteSettings.org_chart_url[lang];
            const enChart = siteSettings.org_chart_url.en;
            if (langChart && langChart.trim() !== '' && langChart !== '#') {
                finalOrgChart = langChart.trim();
            } else if (enChart && enChart.trim() !== '' && enChart !== '#') {
                finalOrgChart = enChart.trim();
            }
        }
        const orgChartTitle = (typeof translationsData !== 'undefined' && translationsData[lang] && translationsData[lang]['nav_about_orgchart'])
            ? translationsData[lang]['nav_about_orgchart']
            : 'Organization Chart';
        const orgChartImgEl = document.getElementById('orgChartImg');
        const orgChartLinkEl = document.getElementById('orgChartFullLink');
        if (orgChartImgEl) {
            orgChartImgEl.src = finalOrgChart;
            orgChartImgEl.setAttribute('data-lightbox-src', finalOrgChart);
            orgChartImgEl.setAttribute('data-lightbox-title', orgChartTitle);
        }
        if (orgChartLinkEl) {
            orgChartLinkEl.href = encodeURI(finalOrgChart);
        }
        const orgChartCaptionEl = document.getElementById('orgChartCaption');
        if (orgChartCaptionEl) {
            const capText = siteSettings.org_chart_caption
                ? (siteSettings.org_chart_caption[lang] || siteSettings.org_chart_caption.en || '')
                : '';
            if (capText && capText.trim() !== '') {
                orgChartCaptionEl.innerText = capText.trim();
                orgChartCaptionEl.style.display = 'block';
            } else {
                orgChartCaptionEl.innerText = '';
                orgChartCaptionEl.style.display = 'none';
            }
        }

        renderAchievements();

        // Footer fields (preserve official Head Office details against legacy placeholders)
        const addrEl = document.getElementById('footerContactAddress');
        const phoneEl = document.getElementById('footerContactPhone');
        const faxEl = document.getElementById('footerContactFax');
        const emailEl = document.getElementById('footerContactEmail');
        const mapEl = document.getElementById('footerContactMap');

        const officialHO = (typeof OFFICIAL_DIVISIONS_DATA !== 'undefined' && OFFICIAL_DIVISIONS_DATA['head-office']) ? OFFICIAL_DIVISIONS_DATA['head-office'] : null;

        if (addrEl) {
            const dbAddr = siteSettings.contact_address ? (siteSettings.contact_address[lang] || siteSettings.contact_address.en) : '';
            const isLegacyAddr = !dbAddr || /^Department of Engineering, NWP, Kurunegala$/i.test(dbAddr.trim());
            const finalAddr = (!isLegacyAddr && dbAddr) ? dbAddr : (officialHO ? (officialHO.address[lang] || officialHO.address.en) : addrEl.innerText);
            addrEl.innerHTML = `<i class="fas fa-map-marker-alt"></i> <span>${finalAddr}</span>`;
        }
        if (phoneEl) {
            const dbPhone = siteSettings.contact_phone ? (siteSettings.contact_phone[lang] || siteSettings.contact_phone.en) : '';
            const isLegacyPhone = !dbPhone || dbPhone.trim() === '+94 37 222 0000';
            const finalPhone = (!isLegacyPhone && dbPhone) ? dbPhone : (officialHO ? officialHO.phone : '037-2222057');
            const cleanTel = finalPhone.replace(/[^0-9+]/g, '');
            phoneEl.innerHTML = `<i class="fas fa-phone"></i> <a href="tel:${cleanTel}">${finalPhone}</a>`;
        }
        if (faxEl) {
            const dbFax = siteSettings.contact_fax ? (siteSettings.contact_fax[lang] || siteSettings.contact_fax.en) : '';
            const finalFax = dbFax || (officialHO ? officialHO.fax : '037-2223186');
            faxEl.innerHTML = `<i class="fas fa-fax"></i> <span>${finalFax}</span>`;
        }
        if (emailEl) {
            const dbEmail = siteSettings.contact_email ? (siteSettings.contact_email[lang] || siteSettings.contact_email.en) : '';
            const isLegacyEmail = !dbEmail || /@nwpeng\.gov\.lk$/i.test(dbEmail.trim());
            const finalEmail = (!isLegacyEmail && dbEmail) ? dbEmail : (officialHO ? officialHO.email : 'info@engdept.nw.gov.lk');
            emailEl.innerHTML = `<i class="fas fa-envelope"></i> <a href="mailto:${finalEmail}">${finalEmail}</a>`;
        }
        if (mapEl && siteSettings.contact_map_url) mapEl.src = siteSettings.contact_map_url[lang] || siteSettings.contact_map_url.en;

        // News Bar Ticker & Scroll Bar Config
        const defaultScrollCfg = {
            enabled: true,
            speed: 5,
            direction: 'left',
            pauseOnHover: true,
            bgColor: '#122340',
            bgColor2: '#1e3a8a',
            textColor: '#ffffff',
            icon: 'fa-bullhorn',
            iconColor: '#fbbf24',
            fontSize: '1.05rem',
            linkUrl: '',
            annSpeed: 2,
            newsSpeed: 2
        };
        let scrollCfg = Object.assign({}, defaultScrollCfg);
        if (siteSettings.scroll_bar_config && siteSettings.scroll_bar_config.en) {
            try {
                const parsed = JSON.parse(siteSettings.scroll_bar_config.en);
                if (parsed && typeof parsed === 'object') {
                    scrollCfg = Object.assign({}, defaultScrollCfg, parsed);
                }
            } catch (e) {}
        }

        const isValidHexColor = (c) => typeof c === 'string' && /^#[0-9a-fA-F]{6}$/.test(c.trim());
        const allowedFontSizes = ['0.9rem', '0.95rem', '1.05rem', '1.15rem', '1.25rem'];
        const allowedIcons = ['none', 'fa-bullhorn', 'fa-bell', 'fa-star', 'fa-circle-info', 'fa-triangle-exclamation', 'fa-newspaper', 'fa-bolt'];

        const welcomeStripBar = document.getElementById('welcomeStripBar');
        const homeScrollMarquee = document.getElementById('homeScrollMarquee');
        const newsBarIcon = document.getElementById('newsBarIcon');
        const newsBarTextEl = document.getElementById('newsBarText');

        if (welcomeStripBar) {
            welcomeStripBar.style.display = (scrollCfg.enabled === false) ? 'none' : '';
            const bg1 = isValidHexColor(scrollCfg.bgColor) ? scrollCfg.bgColor.trim() : defaultScrollCfg.bgColor;
            const bg2 = isValidHexColor(scrollCfg.bgColor2) ? scrollCfg.bgColor2.trim() : defaultScrollCfg.bgColor2;
            const txtCol = isValidHexColor(scrollCfg.textColor) ? scrollCfg.textColor.trim() : defaultScrollCfg.textColor;
            const fSize = allowedFontSizes.includes(scrollCfg.fontSize) ? scrollCfg.fontSize : defaultScrollCfg.fontSize;

            welcomeStripBar.style.background = `linear-gradient(135deg, ${bg1}, ${bg2})`;
            welcomeStripBar.style.color = txtCol;
            welcomeStripBar.style.fontSize = fSize;
        }

        if (homeScrollMarquee) {
            const speed = Math.min(15, Math.max(1, parseInt(scrollCfg.speed, 10) || 5));
            const dir = (scrollCfg.direction === 'right') ? 'right' : 'left';
            homeScrollMarquee.setAttribute('scrollamount', String(speed));
            homeScrollMarquee.setAttribute('direction', dir);
            if (scrollCfg.pauseOnHover !== false) {
                homeScrollMarquee.onmouseenter = function () { if (typeof this.stop === 'function') this.stop(); };
                homeScrollMarquee.onmouseleave = function () { if (typeof this.start === 'function') this.start(); };
            } else {
                homeScrollMarquee.onmouseenter = null;
                homeScrollMarquee.onmouseleave = null;
            }
        }

        if (newsBarIcon) {
            const ico = allowedIcons.includes(scrollCfg.icon) ? scrollCfg.icon : defaultScrollCfg.icon;
            const icoCol = isValidHexColor(scrollCfg.iconColor) ? scrollCfg.iconColor.trim() : defaultScrollCfg.iconColor;
            if (ico === 'none') {
                newsBarIcon.style.display = 'none';
            } else {
                newsBarIcon.style.display = '';
                newsBarIcon.className = `fas ${ico}`;
                newsBarIcon.style.color = icoCol;
            }
        }

        if (newsBarTextEl) {
            const txtCol = isValidHexColor(scrollCfg.textColor) ? scrollCfg.textColor.trim() : defaultScrollCfg.textColor;
            newsBarTextEl.style.color = txtCol;
            if (siteSettings.news_bar && (siteSettings.news_bar[lang] || siteSettings.news_bar.en)) {
                const rawText = siteSettings.news_bar[lang] || siteSettings.news_bar.en;
                const rawLink = typeof scrollCfg.linkUrl === 'string' ? scrollCfg.linkUrl.trim() : '';
                const isSafeUrl = rawLink !== '' &&
                    !/^(javascript|data|vbscript):/i.test(rawLink) &&
                    (/^https?:\/\//i.test(rawLink) || rawLink.startsWith('#') || /^[a-zA-Z0-9_.\-/]+(\?[^\s]*)?$/.test(rawLink));

                newsBarTextEl.textContent = '';
                if (isSafeUrl) {
                    const a = document.createElement('a');
                    a.href = rawLink;
                    a.textContent = rawText;
                    a.style.color = 'inherit';
                    a.style.textDecoration = 'underline';
                    if (/^https?:\/\//i.test(rawLink)) {
                        a.target = '_blank';
                        a.rel = 'noopener noreferrer';
                    }
                    newsBarTextEl.appendChild(a);
                } else {
                    newsBarTextEl.textContent = rawText;
                }
            }
        }

        const applyVerticalMarqueeSpeed = (el, val) => {
            if (!el) return;
            const parsed = parseInt(val, 10);
            const spd = isNaN(parsed) ? 2 : Math.min(10, Math.max(0, parsed));
            el.setAttribute('scrollamount', String(spd));
            if (spd === 0) {
                if (typeof el.stop === 'function') el.stop();
                el.onmouseenter = null;
                el.onmouseleave = null;
            } else {
                if (typeof el.start === 'function') el.start();
                el.onmouseenter = function () { if (typeof this.stop === 'function') this.stop(); };
                el.onmouseleave = function () { if (typeof this.start === 'function') this.start(); };
            }
        };
        applyVerticalMarqueeSpeed(document.getElementById('announcementsMarquee'), scrollCfg.annSpeed);
        applyVerticalMarqueeSpeed(document.getElementById('newsList'), scrollCfg.newsSpeed);

        // RTI Application Form Download Link
        const rtiDownloadContainer = document.getElementById('rti-application-download-container');
        const rtiDownloadLink = document.getElementById('rti-application-download-link');
        const rtiImagesBtn = document.getElementById('rti-application-images-btn');
        const rtiImagesLabel = document.getElementById('rti-application-images-label');
        if (rtiDownloadContainer && rtiDownloadLink && siteSettings.rti_application_form) {
            const currentFileUrl = siteSettings.rti_application_form[lang] || siteSettings.rti_application_form.en;
            const rtiTitle = (typeof translationsData !== 'undefined' && translationsData[lang] && translationsData[lang]['lbl_rti_application_title'])
                ? translationsData[lang]['lbl_rti_application_title']
                : 'Official RTI Application Form (RTI 01)';
            const rtiDlUrl = buildSafeFileUrl(currentFileUrl, rtiTitle, true);
            const rtiPreviewUrl = buildSafeFileUrl(currentFileUrl, '', false);
            if (rtiDlUrl !== '') {
                rtiDownloadLink.href = rtiDlUrl;
                rtiDownloadContainer.style.display = 'block';
                if (rtiImagesBtn) {
                    if (isPdfFileUrl(currentFileUrl)) {
                        rtiImagesBtn.setAttribute('data-pdf-images-url', rtiPreviewUrl);
                        rtiImagesBtn.setAttribute('data-pdf-images-title', rtiTitle);
                        rtiImagesBtn.style.display = 'inline-flex';
                        if (rtiImagesLabel) rtiImagesLabel.textContent = getPdfImagesBtnLabel(lang);
                    } else {
                        rtiImagesBtn.style.display = 'none';
                    }
                }
            } else {
                rtiDownloadContainer.style.display = 'none';
                if (rtiImagesBtn) rtiImagesBtn.style.display = 'none';
            }
        }

        // Home page banner logic (single image overrides slider - disabled in favor of dynamic slider)

        // Dynamic Services Modal population
        const populateServiceList = (elId, rawText) => {
            const listEl = document.getElementById(elId);
            if (!listEl) return;
            if (!rawText) {
                listEl.innerHTML = '';
                return;
            }
            const lines = rawText.split('\n').map(l => l.trim()).filter(l => l.length > 0);
            listEl.innerHTML = lines.map(line => `
                <li><i class="fas fa-check-circle" style="color:var(--primary-light);"></i> <span>${line}</span></li>
            `).join('');
        };

        populateServiceList('servicesInvestigationsList', siteSettings.service_inv_list ? (siteSettings.service_inv_list[lang] || siteSettings.service_inv_list.en) : '');
        populateServiceList('servicesEngineeringList', siteSettings.service_eng_list ? (siteSettings.service_eng_list[lang] || siteSettings.service_eng_list.en) : '');
        populateServiceList('servicesConstructionList', siteSettings.service_const_list ? (siteSettings.service_const_list[lang] || siteSettings.service_const_list.en) : '');
        populateServiceList('servicesOperationList', siteSettings.service_op_list ? (siteSettings.service_op_list[lang] || siteSettings.service_op_list.en) : '');
        populateServiceList('servicesInstitutionalList', siteSettings.service_inst_list ? (siteSettings.service_inst_list[lang] || siteSettings.service_inst_list.en) : '');

        const engDescEl = document.getElementById('servicesEngineeringDesc');
        if (engDescEl && siteSettings.service_eng_desc) {
            engDescEl.innerText = siteSettings.service_eng_desc[lang] || siteSettings.service_eng_desc.en;
        }

        const constDescEl = document.getElementById('servicesConstructionDesc');
        if (constDescEl && siteSettings.service_const_desc) {
            constDescEl.innerText = siteSettings.service_const_desc[lang] || siteSettings.service_const_desc.en;
        }

        // Visitor Counter formatting and display
        const visitorCountEl = document.getElementById('visitorCountBadge');
        if (visitorCountEl && siteSettings.visitor_count) {
            const countStr = siteSettings.visitor_count.en || '0';
            const paddedCount = countStr.padStart(6, '0');
            const formattedCount = paddedCount.split('').join(' ');
            visitorCountEl.innerText = formattedCount;
        }
    }



    // === Procurement Notices Modal Logic ===
    const procurementsModal = document.getElementById('procurementsModal');
    const closeProcurementsModal = document.getElementById('closeProcurementsModal');
    const procurementsList = document.getElementById('procurementsList');

    window.openProcurementsModal = function() {
        if (procurementsModal) procurementsModal.classList.add('active');
        fetchProcurements();
    };

    if (closeProcurementsModal && procurementsModal) {
        closeProcurementsModal.addEventListener('click', () => procurementsModal.classList.remove('active'));
        window.addEventListener('click', (e) => {
            if (e.target === procurementsModal) procurementsModal.classList.remove('active');
        });
    }

    function renderProcurementsList() {
        if (!procurementsList) return;
        const lang = activeLanguage || 'en';
        const lblPublished = lang === 'si' ? 'පළ කළ දිනය' : (lang === 'ta' ? 'வெளியிடப்பட்ட திகதி' : 'Published');
        const lblExpires = lang === 'si' ? 'කල් ඉකුත් වන දිනය' : (lang === 'ta' ? 'காலாவதியாகும் திகதி' : 'Expires');
        const lblExpiredOn = lang === 'si' ? 'කල් ඉකුත් වූ දිනය' : (lang === 'ta' ? 'காலாவதியான திகதி' : 'Expired on');
        const lblActive = lang === 'si' ? 'ක්‍රියාත්මකයි' : (lang === 'ta' ? 'செயலில்' : 'ACTIVE');
        const lblExpired = lang === 'si' ? 'කල් ඉකුත්' : (lang === 'ta' ? 'காலாவதியானது' : 'EXPIRED');
        const lblViewNotice = lang === 'si' ? 'දැන්වීම බලන්න' : (lang === 'ta' ? 'அறிவிப்பைப் பார்க்க' : 'View Notice');
        const lblNoActive = lang === 'si' ? 'දැනට ක්‍රියාත්මක ප්‍රසම්පාදන දැන්වීම් නොමැත.' : (lang === 'ta' ? 'தற்போது செயலில் உள்ள கொள்முதல் அறிவிப்புகள் இல்லை.' : 'No active procurement notices available.');
        const lblExpiredSection = lang === 'si' ? 'කල් ඉකුත් වූ දැන්වීම්' : (lang === 'ta' ? 'காலாவதியான அறிவிப்புகள்' : 'Expired Notices');

        const activeNotices = globalProcurements.filter(p => p.status === 'active');
        const expiredNotices = globalProcurements.filter(p => p.status !== 'active');

        const buildNoticeCard = (p, isExpired) => {
            const title = pickLang(p, 'title', lang);
            const expDate = p.expiry_date || '';
            const badgeColor = isExpired ? '#b91c1c' : '#15803d';
            const badgeBg = isExpired ? '#fee2e2' : '#dcfce7';
            const dateLabel = isExpired ? lblExpiredOn : lblExpires;
            const lblNotUploaded = lang === 'si' ? 'ගොනුව උඩුගත කර නොමැත' : (lang === 'ta' ? 'கோப்பு பதிவேற்றப்படவில்லை' : 'File Not Uploaded');
            const safeTitle = escapeHtmlStr(title);
            const viewHref = buildSafeFileUrl(p.file_url, title, false);
            const hasFile = viewHref !== '';
            const viewBtnHtml = hasFile
                ? `<a href="${escapeHtmlStr(viewHref)}" class="dl-btn" target="_blank" rel="noopener" style="text-decoration:none;"><i class="fas fa-cloud-download-alt"></i> ${escapeHtmlStr(lblViewNotice)}</a>`
                : `<span style="font-size:0.8rem; color:#64748b; background:#f1f5f9; border:1px solid #cbd5e1; padding:7px 12px; border-radius:6px; white-space:nowrap;"><i class="fas fa-clock"></i> ${escapeHtmlStr(lblNotUploaded)}</span>`;
            const pdfBtnHtml = (hasFile && isPdfFileUrl(p.file_url))
                ? `<button type="button" class="dl-img-btn" data-pdf-images-url="${escapeHtmlStr(viewHref)}" data-pdf-images-title="${safeTitle}"><i class="fas fa-images"></i> ${escapeHtmlStr(getPdfImagesBtnLabel(lang))}</button>`
                : '';
            return `
                <div class="download-item" style="${isExpired ? 'opacity:0.8; background:#f8fafc;' : ''}">
                    <div class="download-info">
                        <div class="icon-box"><i class="fas fa-file-pdf"></i></div>
                        <div class="dl-text">
                            <strong>${safeTitle}</strong>
                            <p>${escapeHtmlStr(lblPublished)}: ${escapeHtmlStr(p.publish_date)}${expDate ? ` | ${escapeHtmlStr(dateLabel)}: ${escapeHtmlStr(expDate)}` : ''} | <span style="display:inline-block; padding:2px 8px; border-radius:4px; font-size:0.75rem; font-weight:700; background:${badgeBg}; color:${badgeColor};">${escapeHtmlStr(isExpired ? lblExpired : lblActive)}</span></p>
                        </div>
                    </div>
                    <div class="dl-actions-group">
                        ${viewBtnHtml}
                        ${pdfBtnHtml}
                    </div>
                </div>
            `;
        };

        let html = '';
        if (activeNotices.length > 0) {
            html += activeNotices.map(p => buildNoticeCard(p, false)).join('');
        } else {
            html += `<p style="padding:18px; text-align:center; color:#64748b; background:#f8fafc; border-radius:8px; border:1px solid #e2e8f0;">${escapeHtmlStr(lblNoActive)}</p>`;
        }

        if (expiredNotices.length > 0) {
            html += `
                <details style="margin-top:16px; border:1px solid #e2e8f0; border-radius:8px; padding:10px 14px; background:#f8fafc;">
                    <summary style="cursor:pointer; font-weight:600; color:#475569; font-size:0.92rem;">
                        <i class="fas fa-clock-rotate-left" style="margin-right:6px; color:#991b1b;"></i> ${escapeHtmlStr(lblExpiredSection)} (${expiredNotices.length})
                    </summary>
                    <div style="margin-top:12px; display:grid; gap:10px;">
                        ${expiredNotices.map(p => buildNoticeCard(p, true)).join('')}
                    </div>
                </details>
            `;
        }

        procurementsList.innerHTML = html;
    }

    function fetchProcurements() {
        if (!procurementsList) return;
        procurementsList.innerHTML = '<p style="padding:20px; text-align:center; color:#64748b;">Loading procurement notices...</p>';

        fetch('manage_procurements.php')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                globalProcurements = data.procurements || [];
                renderProcurementsList();
            } else {
                procurementsList.innerHTML = '<p style="padding:20px; text-align:center; color:#64748b;">No active procurement notices available.</p>';
            }
        })
        .catch(err => {
            console.error("Tenders load failed:", err);
            procurementsList.innerHTML = '<p style="padding:20px; text-align:center; color:#dc2626;">Failed to load notices. Please try again.</p>';
        });
    }

    // === Gallery Modal Logic (Event / Topic Albums) ===
    const galleryModal = document.getElementById('galleryModal');
    const closeGalleryModal = document.getElementById('closeGalleryModal');
    const galleryGrid = document.getElementById('galleryGrid');
    const galleryEventDetailView = document.getElementById('galleryEventDetailView');
    let activeGalleryAlbumId = null;

    window.openGalleryModal = function() {
        activeGalleryAlbumId = null;
        if (galleryModal) galleryModal.classList.add('active');
        fetchGallery();
    };

    window.openGalleryAlbum = function(albumId) {
        activeGalleryAlbumId = albumId;
        renderGalleryList();
    };

    window.closeGalleryAlbum = function() {
        activeGalleryAlbumId = null;
        renderGalleryList();
    };

    if (closeGalleryModal && galleryModal) {
        closeGalleryModal.addEventListener('click', () => galleryModal.classList.remove('active'));
        window.addEventListener('click', (e) => {
            if (e.target === galleryModal) galleryModal.classList.remove('active');
        });
    }

    function renderGalleryList() {
        if (!galleryGrid) return;
        const lang = activeLanguage || 'en';
        const lblPhotos = lang === 'si' ? 'ඡායාරූප' : (lang === 'ta' ? 'புகைப்படங்கள்' : 'Photos');
        const lblPhoto = lang === 'si' ? 'ඡායාරූපය' : (lang === 'ta' ? 'புகைப்படம்' : 'Photo');
        const lblViewPhotos = lang === 'si' ? 'ඡායාරූප බලන්න' : (lang === 'ta' ? 'புகைப்படங்களைப் பார்க்க' : 'View Photos');
        const lblBackAll = lang === 'si' ? 'සියලු වැඩසටහන් වෙත' : (lang === 'ta' ? 'அனைத்து நிகழ்வுகளுக்கும்' : 'Back to All Events');
        const lblEmpty = lang === 'si' ? 'ඡායාරූප ගැලරියේ දැනට වැඩසටහන් නොමැත.' : (lang === 'ta' ? 'நிகழ்வு புகைப்படங்கள் இல்லை.' : 'No event photo albums available in gallery.');

        // Show single Event Album photos view if selected
        if (activeGalleryAlbumId !== null && galleryEventDetailView) {
            const album = globalGallery.find(item => String(item.id) === String(activeGalleryAlbumId));
            if (album) {
                const title = pickLang(album, 'title', lang);
                const desc = pickLang(album, 'description', lang);
                const photos = (Array.isArray(album.photos) && album.photos.length > 0)
                    ? album.photos
                    : (album.image_url ? [album.image_url] : []);
                const safeTitle = escapeHtmlStr(title);

                galleryGrid.style.display = 'none';
                galleryEventDetailView.style.display = 'block';
                galleryEventDetailView.innerHTML = `
                    <div class="gallery-album-header">
                        <div class="gallery-album-header-top">
                            <button type="button" class="gallery-back-btn" onclick="closeGalleryAlbum()">
                                <i class="fas fa-arrow-left"></i> ${escapeHtmlStr(lblBackAll)}
                            </button>
                            <span class="gallery-count-badge-inline">
                                <i class="fas fa-images"></i> ${photos.length} ${escapeHtmlStr(photos.length === 1 ? lblPhoto : lblPhotos)}
                            </span>
                        </div>
                        <h3 class="gallery-album-title">${safeTitle}</h3>
                        ${album.event_date ? `<div class="gallery-album-date"><i class="far fa-calendar-alt"></i> ${escapeHtmlStr(album.event_date)}</div>` : ''}
                        ${desc ? `<p class="gallery-album-desc">${escapeHtmlStr(desc)}</p>` : ''}
                    </div>
                    <div class="gallery-album-photos-grid">
                        ${photos.map((pUrl, idx) => {
                            const safeUrl = escapeHtmlStr(pUrl);
                            const imgTitle = `${safeTitle} (${idx + 1}/${photos.length})`;
                            return `
                                <div class="gallery-photo-box" data-lightbox-src="${safeUrl}" data-lightbox-title="${imgTitle}">
                                    <img src="${safeUrl}" alt="${imgTitle}" class="gallery-photo-img" loading="lazy">
                                </div>
                            `;
                        }).join('')}
                    </div>
                `;
                return;
            }
            activeGalleryAlbumId = null;
        }

        if (galleryEventDetailView) {
            galleryEventDetailView.style.display = 'none';
            galleryEventDetailView.innerHTML = '';
        }
        galleryGrid.style.display = 'grid';

        if (globalGallery.length > 0) {
            galleryGrid.innerHTML = globalGallery.map(g => {
                const title = pickLang(g, 'title', lang);
                const desc = pickLang(g, 'description', lang);
                const photos = (Array.isArray(g.photos) && g.photos.length > 0)
                    ? g.photos
                    : (g.image_url ? [g.image_url] : []);
                const count = g.photo_count || photos.length;
                const safeCover = escapeHtmlStr(photos[0] || g.image_url || '');
                const safeTitle = escapeHtmlStr(title);

                return `
                    <div class="officer-card gallery-album-card" onclick="openGalleryAlbum(${g.id})">
                        <div class="gallery-photo-box gallery-cover-wrap">
                            <img src="${safeCover}" alt="${safeTitle}" class="gallery-photo-img" loading="lazy">
                            <span class="gallery-count-badge">
                                <i class="fas fa-images"></i> ${count} ${escapeHtmlStr(count === 1 ? lblPhoto : lblPhotos)}
                            </span>
                        </div>
                        <h4 style="font-size:1.05rem; margin-bottom:4px; text-align:left; color:var(--primary-blue);">${safeTitle}</h4>
                        ${g.event_date ? `<div style="font-size:0.76rem; color:#64748b; margin-bottom:6px; text-align:left;"><i class="far fa-calendar-alt" style="color:var(--accent-gold); margin-right:4px;"></i> ${escapeHtmlStr(g.event_date)}</div>` : ''}
                        ${desc ? `<p style="font-size:0.85rem; color:#64748b; text-align:left; line-height:1.45; margin-bottom:10px;">${escapeHtmlStr(desc)}</p>` : ''}
                        <div style="margin-top:auto; padding-top:6px; text-align:left;">
                            <span class="read-more">${escapeHtmlStr(lblViewPhotos)}</span>
                        </div>
                    </div>
                `;
            }).join('');
        } else {
            galleryGrid.innerHTML = `<p style="padding:20px; text-align:center; color:#64748b; grid-column: 1 / -1;">${escapeHtmlStr(lblEmpty)}</p>`;
        }
    }

    function fetchGallery() {
        if (!galleryGrid) return;
        galleryGrid.innerHTML = '<p style="padding:20px; text-align:center; color:#64748b; grid-column: 1 / -1;">Loading gallery...</p>';

        fetch('manage_gallery.php')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                globalGallery = data.gallery || [];
                renderGalleryList();
            } else {
                galleryGrid.innerHTML = '<p style="padding:20px; text-align:center; color:#64748b; grid-column: 1 / -1;">No photos available in gallery.</p>';
            }
        })
        .catch(err => {
            console.error("Gallery load failed:", err);
            galleryGrid.innerHTML = '<p style="padding:20px; text-align:center; color:#dc2626; grid-column: 1 / -1;">Failed to load gallery.</p>';
        });
    }

    // === Dynamic Projects Integration ===
    function fetchProjects() {
        fetch('manage_projects.php')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                globalProjects = data.projects;
                renderProjectsContent();
            }
        })
        .catch(err => console.error("Projects load failed:", err));
    }

    function renderProjectsContent() {
        const lang = activeLanguage;
        
        const summaryPane = document.getElementById('ptab-summary');
        const keyPane = document.getElementById('ptab-key-projects');
        const completedContainer = document.getElementById('completedProjectsListContainer');

        const getProjectImagesHtml = (imageUrl) => {
            if (!imageUrl) return '';
            let images = [];
            if (imageUrl.startsWith('[')) {
                try {
                    images = JSON.parse(imageUrl);
                } catch (e) {
                    images = [imageUrl];
                }
            } else if (imageUrl.includes(',')) {
                images = imageUrl.split(',');
            } else {
                images = [imageUrl];
            }
            images = images.filter(img => img.trim() !== '');
            if (images.length === 0) return '';
            
            if (images.length === 1) {
                const safeImg = escapeHtmlStr(images[0]);
                return `<img src="${safeImg}" data-lightbox-src="${safeImg}" data-lightbox-title="Project Photo" style="width: 120px; height: 90px; object-fit: contain; background: #f1f5f9; padding: 2px; border-radius: 8px; border:1px solid #cbd5e1; cursor: zoom-in;" alt="Project Photo">`;
            }
            
            // Render multiple images in a neat 2x2 thumbnail grid within the same visual boundary
            return `
                <div style="display: grid; grid-template-columns: repeat(2, 60px); gap: 6px; width: 126px;">
                    ${images.map(img => {
                        const safeImg = escapeHtmlStr(img);
                        return `<img src="${safeImg}" data-lightbox-src="${safeImg}" data-lightbox-title="Project Photo" style="width: 60px; height: 42px; object-fit: contain; background: #f1f5f9; padding: 1px; border-radius: 4px; border:1px solid #cbd5e1; cursor: zoom-in;" alt="Project Photo">`;
                    }).join('')}
                </div>
            `;
        };

        const getProjectGalleryHtml = (p) => {
            const parseProjectImages = (imgField) => {
                if (!imgField || imgField === 'NULL' || imgField === '') return [];
                try {
                    if (imgField.trim().startsWith('[')) {
                        const parsed = JSON.parse(imgField);
                        if (Array.isArray(parsed)) return parsed;
                    }
                } catch (e) {
                    console.error("Error parsing images JSON", e);
                }
                return [imgField];
            };

            const beforeImages = parseProjectImages(p.image_before);
            const afterImages = parseProjectImages(p.image_after);
            const hasBefore = beforeImages.length > 0;
            const hasAfter = afterImages.length > 0;
            let galleryType = p.gallery_type || 'none';
            
            if (galleryType === 'none' && (hasBefore || hasAfter)) {
                galleryType = 'renovation';
            }
            
            if (galleryType === 'none') return '';
            
            const beforeText = lang === 'si' ? 'ප්‍රතිසංස්කරණයට පෙර' : (lang === 'ta' ? 'புதுப்பிப்பதற்கு முன்' : 'Before Renovation');
            const afterText = lang === 'si' ? 'ප්‍රතිසංස්කරණයට පසු' : (lang === 'ta' ? 'புதுப்பித்த பின்' : 'After Renovation');
            const eventText = lang === 'si' ? 'ඡායාරූප' : (lang === 'ta' ? 'புகைப்படங்கள்' : 'Photos');

            if (galleryType === 'renovation' && (hasBefore || hasAfter)) {
                return `
                    <div class="${hasBefore && hasAfter ? 'before-after-grid' : ''}" style="margin-top: 12px; border-top: 1px dashed #e2e8f0; padding-top: 10px; width: 100%;">
                        ${hasBefore ? `
                            <div>
                                <span style="font-size: 0.7rem; font-weight: 700; color: rgb(239, 68, 68); text-transform: uppercase; display: block; margin-bottom: 5px;">${beforeText}</span>
                                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 8px;">
                                    ${beforeImages.map(img => {
                                        const safeImg = escapeHtmlStr(img);
                                        return `<img src="${safeImg}" data-lightbox-src="${safeImg}" data-lightbox-title="${escapeHtmlStr(beforeText)}" style="width: 100%; height: 95px; object-fit: contain; background: #f1f5f9; padding: 3px; border-radius: 6px; border: 1px solid #cbd5e1; cursor: zoom-in;" alt="${escapeHtmlStr(beforeText)}">`;
                                    }).join('')}
                                </div>
                            </div>
                        ` : ''}
                        ${hasAfter ? `
                            <div>
                                <span style="font-size: 0.7rem; font-weight: 700; color: rgb(34, 197, 94); text-transform: uppercase; display: block; margin-bottom: 5px;">${afterText}</span>
                                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 8px;">
                                    ${afterImages.map(img => {
                                        const safeImg = escapeHtmlStr(img);
                                        return `<img src="${safeImg}" data-lightbox-src="${safeImg}" data-lightbox-title="${escapeHtmlStr(afterText)}" style="width: 100%; height: 95px; object-fit: contain; background: #f1f5f9; padding: 3px; border-radius: 6px; border: 1px solid #cbd5e1; cursor: zoom-in;" alt="${escapeHtmlStr(afterText)}">`;
                                    }).join('')}
                                </div>
                            </div>
                        ` : ''}
                    </div>
                `;
            } else if (galleryType === 'event' && hasBefore) {
                return `
                    <div style="margin-top: 12px; border-top: 1px dashed #e2e8f0; padding-top: 10px; width: 100%;">
                        <span style="font-size: 0.7rem; font-weight: 700; color: rgb(59, 130, 246); text-transform: uppercase; display: block; margin-bottom: 5px;">${eventText}</span>
                        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(110px, 1fr)); gap: 8px;">
                            ${beforeImages.map(img => {
                                const safeImg = escapeHtmlStr(img);
                                return `<img src="${safeImg}" data-lightbox-src="${safeImg}" data-lightbox-title="${escapeHtmlStr(eventText)}" style="width: 100%; height: 95px; object-fit: contain; background: #f1f5f9; padding: 3px; border-radius: 6px; border: 1px solid #cbd5e1; cursor: zoom-in;" alt="${escapeHtmlStr(eventText)}">`;
                            }).join('')}
                        </div>
                    </div>
                `;
            }
            return '';
        };

        // Summary Projects
        const summaryProjects = globalProjects.filter(p => p.category === 'summary');
        if (summaryPane) {
            summaryPane.innerHTML = `
                <h2 class="content-title">Project Summary</h2>
                ${summaryProjects.length > 0 ? summaryProjects.map(p => `
                    <div style="background:#ffffff; padding:16px; border-radius:8px; margin-bottom:14px; border:1px solid #d5dde8;">
                        <h3 style="color:var(--portal-blue); font-weight:600; margin-bottom:5px;">${p['title_' + lang] || p.title_en}</h3>
                        <p>${p['description_' + lang] || p.description_en}</p>
                        ${p.financial_details ? `<strong style="color:var(--accent-gold); display:block; margin-top:5px;">${p.financial_details}</strong>` : ''}
                    </div>
                `).join('') : '<p>Total project counts and financial summaries for the current year.</p>'}
            `;
        }

        // Key Projects
        const keyProjects = globalProjects.filter(p => p.category === 'key');
        if (keyPane) {
            keyPane.innerHTML = `
                <h2 class="content-title">Key Ongoing Projects</h2>
                <div class="officers-grid" style="grid-template-columns: 1fr; gap: 20px;">
                    ${keyProjects.length > 0 ? keyProjects.map(p => `
                        <div class="download-item" style="align-items: flex-start; gap: 20px; flex-direction: row; text-align: left; padding:15px;">
                            ${getProjectImagesHtml(p.image_url)}
                            <div class="dl-text" style="flex:1;">
                                <strong style="color:var(--portal-blue);">${p['title_' + lang] || p.title_en}</strong>
                                <p style="margin: 5px 0; line-height:1.4;">${p['description_' + lang] || p.description_en}</p>
                                ${p.financial_details ? `<span style="font-weight: 600; color: var(--accent-gold); font-size:0.9rem;">${p.financial_details}</span>` : ''}
                                ${getProjectGalleryHtml(p)}
                            </div>
                        </div>
                    `).join('') : '<p>Major infrastructure and building projects currently in progress.</p>'}
                </div>
            `;
        }

        // Completed Projects
        const completedProjects = globalProjects.filter(p => p.category === 'completed');
        if (completedContainer) {
            completedContainer.innerHTML = completedProjects.length > 0 ? completedProjects.map(p => `
                <div class="download-item" style="align-items: flex-start; gap: 20px; flex-direction: row; text-align: left; padding:15px; margin-bottom: 15px; background: white; border: 1px solid rgba(18, 35, 64, 0.08); border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.02);">
                    ${getProjectImagesHtml(p.image_url)}
                    <div class="dl-text" style="flex:1;">
                        <strong style="color:var(--portal-blue); font-size:1.15rem; display:block; margin-bottom:5px;">${p['title_' + lang] || p.title_en}</strong>
                        <p style="margin: 5px 0; line-height:1.5; color:#475569;">${p['description_' + lang] || p.description_en}</p>
                        ${p.financial_details ? `<span style="font-weight: 600; color: var(--accent-gold); font-size:0.9rem; display:block; margin-top:5px;">${p.financial_details}</span>` : ''}
                        ${getProjectGalleryHtml(p)}
                    </div>
                </div>
            `).join('') : '<p style="color:#64748b; font-style:italic;">No completed projects available at the moment.</p>';
        }
    }

    // === CMS Announcements, News, Courses, Links Loaders ===
    let globalAnnouncements = [];
    function fetchAnnouncements() {
        fetch('manage_announcements.php')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                globalAnnouncements = data.announcements;
                const activeTab = document.querySelector('#announcementTabs .tab-btn.active')?.getAttribute('data-tab') || 'internal';
                renderAnnouncements(activeTab);
            }
        })
        .catch(err => console.error("Error fetching announcements:", err));
    }
    function renderAnnouncements(category) {
        const list = document.getElementById('announcementsList');
        if (!list) return;
        const lang = activeLanguage || 'en';
        const filtered = globalAnnouncements.filter(a => a.category === category);
        if (filtered.length > 0) {
            list.innerHTML = filtered.map(a => {
                const title = pickLang(a, 'title', lang);
                const badge = pickLang(a, 'badge', lang);
                return `
                    <li>
                        <a href="${a.url || '#'}">
                            <i class="fas fa-caret-right"></i> ${escapeHtmlStr(title)}
                            ${badge ? `<span class="badge">${escapeHtmlStr(badge)}</span>` : ''}
                        </a>
                    </li>
                `;
            }).join('');
        } else {
            list.innerHTML = '<li style="color:#64748b; font-style:italic; padding-left:10px; list-style:none;">No announcements available.</li>';
        }
    }

    let globalNews = [];
    function fetchNews() {
        fetch('manage_news.php')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                // Filter out news older than 3 months from the public website
                const threeMonthsAgo = new Date();
                threeMonthsAgo.setMonth(threeMonthsAgo.getMonth() - 3);
                threeMonthsAgo.setHours(0, 0, 0, 0);

                globalNews = data.news.filter(n => {
                    if (!n.news_date) return false;
                    const parts = n.news_date.split('-');
                    const newsDate = new Date(parts[0], parts[1] - 1, parts[2]);
                    return newsDate >= threeMonthsAgo;
                });

                const activeTab = document.querySelector('#newsTabs .tab-btn.active')?.getAttribute('data-tab') || 'dept-news';
                renderNews(activeTab);
            }
        })
        .catch(err => console.error("Error fetching news:", err));
    }
    function renderNews(category) {
        const list = document.getElementById('newsList');
        if (!list) return;
        const lang = activeLanguage || 'en';
        const filtered = globalNews.filter(n => n.category === category);
        if (filtered.length > 0) {
            list.innerHTML = filtered.map(n => {
                const title = pickLang(n, 'title', lang);
                const content = pickLang(n, 'content', lang);
                return `
                    <div class="news-card">
                        ${n.image_url ? `<img src="${n.image_url}" alt="News Image" loading="lazy" onclick="openNewsModal(${n.id})">` : ''}
                        <div class="news-info">
                            <h4>${escapeHtmlStr(title)}</h4>
                            <span class="news-date"><i class="far fa-calendar-alt"></i> ${escapeHtmlStr(n.news_date)}</span>
                            <p>${escapeHtmlStr(content)}</p>
                            <a href="#" class="read-more" onclick="openNewsModal(${n.id}); return false;">View more »</a>
                        </div>
                    </div>
                `;
            }).join('');
        } else {
            list.innerHTML = '<div style="color:#64748b; padding:20px; text-align:center; font-style:italic;">No news articles available.</div>';
        }
    }

    // === News Details Modal ===
    const newsDetailsModal = document.getElementById('newsDetailsModal');
    const closeNewsDetailsModal = document.getElementById('closeNewsDetailsModal');
    
    if (closeNewsDetailsModal && newsDetailsModal) {
        closeNewsDetailsModal.addEventListener('click', () => {
            newsDetailsModal.classList.remove('active');
        });
        window.addEventListener('click', (e) => {
            if (e.target === newsDetailsModal) newsDetailsModal.classList.remove('active');
        });
    }

    window.openNewsModal = function(id) {
        const n = globalNews.find(item => item.id == id);
        if (!n) return;

        const titleEl = document.getElementById('newsModalTitle');
        const catEl = document.getElementById('newsModalCategory');
        const dateEl = document.getElementById('newsModalDate');
        const contentEl = document.getElementById('newsModalContent');
        const imgContainer = document.getElementById('newsModalImageContainer');
        const imgEl = document.getElementById('newsModalImage');

        // Before/After Elements
        const baContainer = document.getElementById('newsModalBeforeAfterContainer');
        const beforeWrapper = document.getElementById('newsModalBeforeWrapper');
        const afterWrapper = document.getElementById('newsModalAfterWrapper');
        const beforeImagesEl = document.getElementById('newsModalBeforeImages');
        const afterImagesEl = document.getElementById('newsModalAfterImages');

        const useLang = activeLanguage || 'en';
        if (titleEl) titleEl.innerText = pickLang(n, 'title', useLang);
        if (catEl) catEl.innerText = n.category === 'dept-news' ? 'Department News' : 'Provincial News';
        if (dateEl) dateEl.innerHTML = `<i class="far fa-calendar-alt" style="color:var(--accent-gold); margin-right:5px;"></i> ${n.news_date}`;
        if (contentEl) contentEl.innerText = pickLang(n, 'content', useLang);

        if (imgEl && imgContainer) {
            if (n.image_url) {
                imgEl.src = n.image_url;
                imgContainer.style.display = 'block';
            } else {
                imgContainer.style.display = 'none';
            }
        }

        // Parse helper
        function parseImages(imgField) {
            if (!imgField || imgField === 'NULL' || imgField === '') return [];
            try {
                if (imgField.trim().startsWith('[')) {
                    const parsed = JSON.parse(imgField);
                    if (Array.isArray(parsed)) return parsed;
                }
            } catch (e) {
                console.error("Error parsing images JSON", e);
            }
            return [imgField];
        }

        // Handle Photos logic based on gallery_type
        const beforeImages = parseImages(n.image_before);
        const afterImages = parseImages(n.image_after);
        const hasBefore = beforeImages.length > 0;
        const hasAfter = afterImages.length > 0;
        
        let galleryType = n.gallery_type || 'none';
        if (galleryType === 'none' && (hasBefore || hasAfter)) {
            galleryType = 'renovation';
        }

        if (baContainer && beforeWrapper && afterWrapper && beforeImagesEl && afterImagesEl) {
            if (galleryType === 'renovation' && (hasBefore || hasAfter)) {
                baContainer.style.display = 'grid';
                
                if (hasBefore && hasAfter) {
                    baContainer.style.gridTemplateColumns = '';
                    beforeWrapper.style.display = 'flex';
                    afterWrapper.style.display = 'flex';
                } else if (hasBefore) {
                    baContainer.style.gridTemplateColumns = '1fr';
                    beforeWrapper.style.display = 'flex';
                    afterWrapper.style.display = 'none';
                } else {
                    baContainer.style.gridTemplateColumns = '1fr';
                    beforeWrapper.style.display = 'none';
                    afterWrapper.style.display = 'flex';
                }

                // Restore Labels to Before/After Renovation with translation support
                const beforeLabel = beforeWrapper.querySelector('span');
                const afterLabel = afterWrapper.querySelector('span');
                
                const beforeText = (typeof translationsData !== 'undefined' && translationsData[activeLanguage] && translationsData[activeLanguage]['news_before']) 
                    ? translationsData[activeLanguage]['news_before'] 
                    : (activeLanguage === 'si' ? 'ප්‍රතිසංස්කරණයට පෙර' : (activeLanguage === 'ta' ? 'புதுப்பிப்பதற்கு முன்' : 'Before Renovation'));
                
                const afterText = (typeof translationsData !== 'undefined' && translationsData[activeLanguage] && translationsData[activeLanguage]['news_after']) 
                    ? translationsData[activeLanguage]['news_after'] 
                    : (activeLanguage === 'si' ? 'ප්‍රතිසංස්කරණයට පසු' : (activeLanguage === 'ta' ? 'புதுப்பித்த பின்' : 'After Renovation'));

                if (beforeLabel) {
                    beforeLabel.innerText = beforeText;
                    beforeLabel.style.background = 'rgba(239, 68, 68, 0.1)';
                    beforeLabel.style.color = 'rgb(239, 68, 68)';
                    beforeLabel.style.border = '1px solid rgba(239, 68, 68, 0.2)';
                }
                if (afterLabel) {
                    afterLabel.innerText = afterText;
                    afterLabel.style.background = 'rgba(34, 197, 94, 0.1)';
                    afterLabel.style.color = 'rgb(34, 197, 94)';
                    afterLabel.style.border = '1px solid rgba(34, 197, 94, 0.2)';
                }

                // Populate Before images
                if (hasBefore) {
                    beforeImagesEl.style.gridTemplateColumns = beforeImages.length > 1 ? 'repeat(auto-fit, minmax(min(220px, 100%), 1fr))' : '1fr';
                    beforeImagesEl.innerHTML = beforeImages.map(imgSrc => {
                        const safeSrc = escapeHtmlStr(imgSrc);
                        return `
                        <div class="modal-photo-card" data-lightbox-src="${safeSrc}" data-lightbox-title="${escapeHtmlStr(beforeText)}">
                            <img src="${safeSrc}" class="modal-photo-img" alt="${escapeHtmlStr(beforeText)}" loading="lazy">
                        </div>
                    `;
                    }).join('');
                } else {
                    beforeImagesEl.innerHTML = '';
                }

                // Populate After images
                if (hasAfter) {
                    afterImagesEl.style.gridTemplateColumns = afterImages.length > 1 ? 'repeat(auto-fit, minmax(min(220px, 100%), 1fr))' : '1fr';
                    afterImagesEl.innerHTML = afterImages.map(imgSrc => {
                        const safeSrc = escapeHtmlStr(imgSrc);
                        return `
                        <div class="modal-photo-card" data-lightbox-src="${safeSrc}" data-lightbox-title="${escapeHtmlStr(afterText)}">
                            <img src="${safeSrc}" class="modal-photo-img" alt="${escapeHtmlStr(afterText)}" loading="lazy">
                        </div>
                    `;
                    }).join('');
                } else {
                    afterImagesEl.innerHTML = '';
                }
            } else if (galleryType === 'event' && hasBefore) {
                baContainer.style.display = 'grid';
                baContainer.style.gridTemplateColumns = '1fr';
                beforeWrapper.style.display = 'flex';
                afterWrapper.style.display = 'none';

                // Set Label to Event Photos
                const beforeLabel = beforeWrapper.querySelector('span');
                const eventText = activeLanguage === 'si' ? 'සිදුවීම් ඡායාරූප' : (activeLanguage === 'ta' ? 'நிகழ்வு புகைப்படங்கள்' : 'Event Photos');
                
                if (beforeLabel) {
                    beforeLabel.innerText = eventText;
                    beforeLabel.style.background = 'rgba(59, 130, 246, 0.1)';
                    beforeLabel.style.color = 'rgb(59, 130, 246)';
                    beforeLabel.style.border = '1px solid rgba(59, 130, 246, 0.2)';
                }

                // Populate Event images (stored in image_before)
                beforeImagesEl.style.gridTemplateColumns = beforeImages.length > 1 ? 'repeat(auto-fit, minmax(min(220px, 100%), 1fr))' : '1fr';
                beforeImagesEl.innerHTML = beforeImages.map(imgSrc => {
                    const safeSrc = escapeHtmlStr(imgSrc);
                    return `
                    <div class="modal-photo-card" data-lightbox-src="${safeSrc}" data-lightbox-title="${escapeHtmlStr(eventText)}">
                        <img src="${safeSrc}" class="modal-photo-img" alt="${escapeHtmlStr(eventText)}" loading="lazy">
                    </div>
                `;
                }).join('');
            } else {
                baContainer.style.display = 'none';
                beforeImagesEl.innerHTML = '';
                afterImagesEl.innerHTML = '';
            }
        }

        if (newsDetailsModal) {
            newsDetailsModal.classList.add('active');
        }
    };

    let globalCourses = [];
    function fetchCourses() {
        fetch('manage_courses.php')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                globalCourses = data.courses;
                const activeTab = document.querySelector('#coursesTabs .tab-btn.active')?.getAttribute('data-tab') || 'upcoming';
                renderCourses(activeTab);
            }
        })
        .catch(err => console.error("Error fetching courses:", err));
    }
    function renderCourses(category) {
        const list = document.getElementById('coursesList');
        if (!list) return;
        const lang = activeLanguage || 'en';
        const lblValidUntil = lang === 'si' ? 'වලංගු අවසන් දිනය' : (lang === 'ta' ? 'காலாவதி' : 'Valid until');
        const filtered = globalCourses.filter(c => c.category === category);
        if (filtered.length > 0) {
            list.innerHTML = filtered.map(c => {
                const title = pickLang(c, 'title', lang);
                const loc = pickLang(c, 'location', lang);
                const expPart = c.expiry_date ? ` | ${lblValidUntil}: ${escapeHtmlStr(c.expiry_date)}` : '';
                return `
                    <li>
                        <div class="course-item" onclick="if('${c.url}' !== '#') window.open('${c.url}', '_blank');" style="cursor: ${c.url !== '#' ? 'pointer' : 'default'};">
                            <div class="course-icon"><i class="fas ${c.icon_class || 'fa-graduation-cap'}"></i></div>
                            <div class="course-info">
                                <strong>${escapeHtmlStr(title)}</strong>
                                <span><i class="far fa-calendar-alt"></i> ${escapeHtmlStr(c.event_date)} | ${escapeHtmlStr(loc)}${expPart}</span>
                            </div>
                        </div>
                    </li>
                `;
            }).join('');
        } else {
            list.innerHTML = '<li style="color:#64748b; padding:20px; text-align:center; font-style:italic; list-style:none;">No courses or events available.</li>';
        }
    }

    let globalLinks = [];
    function fetchLinks() {
        fetch('manage_links.php')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                globalLinks = data.links;
                const activeTab = document.querySelector('#linksTabs .tab-btn.active')?.getAttribute('data-tab') || 'govt-links';
                renderLinks(activeTab);
            }
        })
        .catch(err => console.error("Error fetching links:", err));
    }
    function renderLinks(category) {
        const list = document.getElementById('linksList');
        if (!list) return;
        const lang = activeLanguage || 'en';
        const filtered = globalLinks.filter(l => l.category === category);
        if (filtered.length > 0) {
            list.innerHTML = filtered.map(l => {
                const title = pickLang(l, 'title', lang);
                return `
                    <li style="display: flex; align-items: center; gap: 10px; margin-bottom: 12px;">
                        ${l.image_url ? `<img src="${l.image_url}" alt="Icon" loading="lazy" style="width: 25px; height: 25px; object-fit: contain;" onerror="this.style.display='none'">` : '<i class="fas fa-external-link-alt" style="color:var(--portal-light-blue);"></i>'}
                        <a href="${l.url}" target="_blank" style="text-decoration:none; color:var(--text-dark); font-weight:500;">${escapeHtmlStr(title)}</a>
                    </li>
                `;
            }).join('');
        } else {
            list.innerHTML = '<li style="color:#64748b; padding:10px; font-style:italic; list-style:none;">No links configured.</li>';
        }
    }

    // === Interactive First-Page Divisions Map & Directory ===
    window.activeMapSlug = 'head-office';

    function escapeHtmlStr(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function getTrLabel(key, lang, fallback) {
        if (typeof translationsData !== 'undefined' && translationsData[lang] && translationsData[lang][key]) {
            return translationsData[lang][key];
        }
        return fallback;
    }

    window.renderMapDivisionCard = function(slug, lang) {
        const cardEl = document.getElementById('mapDivisionDetailCard');
        if (!cardEl || typeof OFFICIAL_DIVISIONS_DATA === 'undefined') return;

        const targetSlug = OFFICIAL_DIVISIONS_DATA[slug] ? slug : 'head-office';
        window.activeMapSlug = targetSlug;
        const div = OFFICIAL_DIVISIONS_DATA[targetSlug];
        const useLang = lang || activeLanguage || 'en';

        // Sync active state on pins & pills
        document.querySelectorAll('#interactiveMapStage .map-pin').forEach(pin => {
            pin.classList.toggle('active', pin.getAttribute('data-slug') === targetSlug);
        });
        document.querySelectorAll('#mapDivPills .map-div-pill').forEach(pill => {
            pill.classList.toggle('active', pill.getAttribute('data-slug') === targetSlug);
        });

        const divName = div.name[useLang] || div.name.en;
        const divAddress = div.address[useLang] || div.address.en;
        const staffRoles = div.keyStaffRoles[useLang] || div.keyStaffRoles.en;
        const lblTel = getTrLabel('lbl_phone', useLang, 'Phone');
        const lblFax = getTrLabel('lbl_fax', useLang, 'Fax');
        const lblEmail = getTrLabel('lbl_email', useLang, 'Email Address');
        const lblStaff = getTrLabel('lbl_key_staff_roles', useLang, 'Key Staff');
        const lblViewPage = getTrLabel('btn_view_division', useLang, 'View Division Page');
        const cleanTel = (div.phone || '').replace(/[^0-9+]/g, '');

        cardEl.innerHTML = `
            <div class="map-detail-header">
                <div class="map-detail-title-wrap">
                    <span class="map-detail-badge" style="background: ${escapeHtmlStr(div.color)};"></span>
                    <h4>${escapeHtmlStr(divName)}</h4>
                </div>
                <a href="division.html?id=${encodeURIComponent(targetSlug)}" class="map-detail-go-btn">
                    <span>${escapeHtmlStr(lblViewPage)}</span> <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            <p class="map-detail-address"><i class="fas fa-map-marker-alt"></i> ${escapeHtmlStr(divAddress)}</p>
            <div class="map-detail-meta-grid">
                <div class="map-detail-meta-item">
                    <span class="meta-lbl"><i class="fas fa-phone-alt"></i> ${escapeHtmlStr(lblTel)}</span>
                    <a href="tel:${escapeHtmlStr(cleanTel)}" class="meta-val">${escapeHtmlStr(div.phone)}</a>
                </div>
                ${div.fax ? `
                <div class="map-detail-meta-item">
                    <span class="meta-lbl"><i class="fas fa-fax"></i> ${escapeHtmlStr(lblFax)}</span>
                    <span class="meta-val">${escapeHtmlStr(div.fax)}</span>
                </div>` : ''}
                <div class="map-detail-meta-item">
                    <span class="meta-lbl"><i class="fas fa-envelope"></i> ${escapeHtmlStr(lblEmail)}</span>
                    <a href="mailto:${escapeHtmlStr(div.email)}" class="meta-val">${escapeHtmlStr(div.email)}</a>
                </div>
                <div class="map-detail-meta-item map-detail-staff-item">
                    <span class="meta-lbl"><i class="fas fa-user-tie"></i> ${escapeHtmlStr(lblStaff)}</span>
                    <span class="meta-val">${escapeHtmlStr(staffRoles)}</span>
                </div>
            </div>
        `;
    };

    const LEGACY_MAP_PHONES = new Set([
        '+94 37 222 4501', '+94 37 222 4502', '+94 37 223 1011', '+94 37 223 1012',
        '+94 37 228 1240', '+94 37 228 1241', '+94 37 227 5001', '+94 37 227 5002',
        '+94 37 225 1100', '+94 37 225 1101', '+94 37 226 8000', '+94 37 226 8001',
        '+94 32 226 5214', '+94 32 226 5215', '+94 32 225 3000', '+94 32 225 3001'
    ]);

    function fetchLiveDivisions() {
        if (typeof OFFICIAL_DIVISIONS_DATA === 'undefined') return;
        fetch('manage_divisions.php')
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success' && Array.isArray(data.divisions)) {
                data.divisions.forEach(row => {
                    const slug = row.slug;
                    if (!slug || !OFFICIAL_DIVISIONS_DATA[slug]) return;
                    const div = OFFICIAL_DIVISIONS_DATA[slug];

                    if (row.name_en) {
                        div.name = {
                            en: row.name_en,
                            si: row.name_si || row.name_en,
                            ta: row.name_ta || row.name_en
                        };
                    }
                    const isLegacyAddrEn = !row.address_en || /Dambulla Road|Madampe Road|Station Road|Kandy Road|Chilaw Road|Colombo Road|Negombo Road|Engineering Division, North Western Province/i.test(row.address_en);
                    if (!isLegacyAddrEn && row.address_en) {
                        div.address = {
                            en: row.address_en,
                            si: row.address_si || row.address_en,
                            ta: row.address_ta || row.address_en
                        };
                    }
                    const isLegacyPhone = !row.phone || LEGACY_MAP_PHONES.has(row.phone.trim());
                    if (!isLegacyPhone && row.phone) div.phone = row.phone.trim();

                    const isLegacyFax = !row.fax || LEGACY_MAP_PHONES.has(row.fax.trim());
                    if (!isLegacyFax && row.fax !== undefined) div.fax = row.fax.trim();

                    const isLegacyEmail = !row.email || /@nwpeng\.gov\.lk$/i.test(row.email.trim());
                    if (!isLegacyEmail && row.email) div.email = row.email.trim();

                    if (row.key_staff_en && row.key_staff_en.trim() !== '') {
                        div.keyStaffRoles = {
                            en: row.key_staff_en,
                            si: row.key_staff_si || row.key_staff_en,
                            ta: row.key_staff_ta || row.key_staff_en
                        };
                    }
                });
                if (window.activeMapSlug) {
                    renderMapDivisionCard(window.activeMapSlug, activeLanguage);
                }
            }
        })
        .catch(() => { /* fallback gracefully to OFFICIAL_DIVISIONS_DATA */ });
    }

    function initInteractiveDivisionsMap() {
        const stage = document.getElementById('interactiveMapStage');
        const pills = document.getElementById('mapDivPills');
        if (!stage && !pills) return;

        if (stage) {
            stage.querySelectorAll('.map-pin').forEach(pin => {
                pin.addEventListener('click', () => {
                    const slug = pin.getAttribute('data-slug');
                    renderMapDivisionCard(slug, activeLanguage);
                });
            });
        }
        if (pills) {
            pills.querySelectorAll('.map-div-pill').forEach(pill => {
                pill.addEventListener('click', () => {
                    const slug = pill.getAttribute('data-slug');
                    renderMapDivisionCard(slug, activeLanguage);
                });
            });
        }
        renderMapDivisionCard(window.activeMapSlug, activeLanguage);
    }

    const mapLightboxModal = document.getElementById('mapLightboxModal');
    window.openMapLightbox = function() {
        if (mapLightboxModal) mapLightboxModal.classList.add('active');
    };
    window.closeMapLightbox = function() {
        if (mapLightboxModal) mapLightboxModal.classList.remove('active');
    };
    if (mapLightboxModal) {
        window.addEventListener('click', (e) => {
            if (e.target === mapLightboxModal) mapLightboxModal.classList.remove('active');
        });
    }

    const photoLightboxModal = document.getElementById('photoLightboxModal');
    const photoLightboxImg = document.getElementById('photoLightboxImg');
    const photoLightboxTitle = document.getElementById('photoLightboxTitle');

    window.openPhotoLightbox = function(src, title) {
        if (!src) return;
        if (!photoLightboxModal || !photoLightboxImg) {
            window.open(src, '_blank');
            return;
        }
        photoLightboxImg.src = src;
        if (photoLightboxTitle) {
            photoLightboxTitle.textContent = title || 'Photo Preview';
        }
        photoLightboxModal.classList.add('active');
        clearInterval(slideInterval);
    };

    window.closePhotoLightbox = function() {
        if (photoLightboxModal) {
            photoLightboxModal.classList.remove('active');
        }
        if (photoLightboxImg) {
            photoLightboxImg.src = '';
        }
        if (slides && slides.length > 1) {
            startSlideIter();
        }
    };

    if (photoLightboxModal) {
        window.addEventListener('click', (e) => {
            if (e.target === photoLightboxModal) {
                window.closePhotoLightbox();
            }
        });
    }

    // === PDF Pages to Pictures (Client-Side PDF.js Converter) ===
    const pdfImagesModal = document.getElementById('pdfImagesModal');
    const pdfImagesModalTitle = document.getElementById('pdfImagesModalTitle');
    const pdfImagesToolbar = document.getElementById('pdfImagesToolbar');
    const pdfPageCountBadge = document.getElementById('pdfPageCountBadge');
    const pdfImagesStatus = document.getElementById('pdfImagesStatus');
    const pdfPagesGrid = document.getElementById('pdfPagesGrid');
    const pdfOriginalDownloadLink = document.getElementById('pdfOriginalDownloadLink');
    const pdfLblAllPng = document.getElementById('pdfLblAllPng');
    const pdfLblAllJpg = document.getElementById('pdfLblAllJpg');
    const pdfLblOrigPdf = document.getElementById('pdfLblOrigPdf');

    let pdfRenderRunId = 0;
    let renderedPdfPages = [];

    function ensurePdfJsLoaded() {
        if (window.pdfjsLib) {
            window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
            return Promise.resolve(window.pdfjsLib);
        }
        if (window.__nwpPdfJsPromise) return window.__nwpPdfJsPromise;
        window.__nwpPdfJsPromise = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js';
            script.async = true;
            script.onload = () => {
                if (window.pdfjsLib) {
                    window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
                    resolve(window.pdfjsLib);
                } else {
                    window.__nwpPdfJsPromise = null;
                    reject(new Error('PDF.js failed to initialize.'));
                }
            };
            script.onerror = () => {
                window.__nwpPdfJsPromise = null;
                reject(new Error('Could not load PDF renderer library.'));
            };
            document.head.appendChild(script);
        });
        return window.__nwpPdfJsPromise;
    }

    function clearRenderedPdfBlobs() {
        renderedPdfPages.forEach(item => {
            if (item.pngBlobUrl) URL.revokeObjectURL(item.pngBlobUrl);
            if (item.jpgBlobUrl) URL.revokeObjectURL(item.jpgBlobUrl);
        });
        renderedPdfPages = [];
    }

    function sanitizeFileBaseName(raw) {
        const cleaned = String(raw || 'document')
            .replace(/[^a-zA-Z0-9_-]+/g, '_')
            .replace(/^_+|_+$/g, '')
            .slice(0, 60);
        return cleaned || 'document';
    }

    function canvasToBlobPromise(canvas, mime, quality) {
        return new Promise((resolve, reject) => {
            canvas.toBlob(blob => {
                if (blob) resolve(blob);
                else reject(new Error('Image conversion failed.'));
            }, mime, quality);
        });
    }

    window.closePdfImagesModal = function() {
        pdfRenderRunId++;
        if (pdfImagesModal) pdfImagesModal.classList.remove('active');
        clearRenderedPdfBlobs();
        if (pdfPagesGrid) pdfPagesGrid.innerHTML = '';
        if (pdfImagesStatus) pdfImagesStatus.textContent = '';
        if (pdfImagesToolbar) pdfImagesToolbar.style.display = 'none';
    };

    window.downloadAllPdfPages = function(format) {
        const fmt = (format === 'jpg') ? 'jpg' : 'png';
        if (!renderedPdfPages.length) return;
        renderedPdfPages.forEach((item, idx) => {
            setTimeout(() => {
                const a = document.createElement('a');
                a.href = (fmt === 'jpg') ? item.jpgBlobUrl : item.pngBlobUrl;
                a.download = `${item.baseName}_page_${item.pageNum}.${fmt}`;
                document.body.appendChild(a);
                a.click();
                document.body.removeChild(a);
            }, idx * 240);
        });
    };

    window.openPdfAsImages = async function(pdfUrl, docTitle) {
        if (!pdfUrl || !pdfImagesModal) return;
        const lang = activeLanguage || 'en';
        const lblLoading = lang === 'si' ? 'PDF පිටු පින්තූර බවට හරවමින් පවතී...' : (lang === 'ta' ? 'PDF பக்கங்கள் படங்களாக மாற்றப்படுகின்றன...' : 'Loading and converting PDF pages to pictures...');
        const lblPage = lang === 'si' ? 'පිටුව' : (lang === 'ta' ? 'பக்கம்' : 'Page');
        const lblPages = lang === 'si' ? 'පිටු' : (lang === 'ta' ? 'பக்கங்கள்' : 'Pages');
        const lblAllPng = lang === 'si' ? 'සියල්ල ගන්න (PNG)' : (lang === 'ta' ? 'அனைத்தும் (PNG)' : 'Download All (PNG)');
        const lblAllJpg = lang === 'si' ? 'සියල්ල ගන්න (JPG)' : (lang === 'ta' ? 'அனைத்தும் (JPG)' : 'Download All (JPG)');
        const lblOrigPdf = lang === 'si' ? 'මුල් PDF ගොනුව' : (lang === 'ta' ? 'மூல PDF' : 'Original PDF');
        const lblErr = lang === 'si' ? 'මෙම PDF ගොනුව පින්තූර බවට හැරවීමට නොහැකි විය. කරුණාකර මුල් PDF ගොනුව භාගත කරන්න.' : (lang === 'ta' ? 'இந்த PDF கோப்பைப் படங்களாக மாற்ற முடியவில்லை. மூல PDF கோப்பைப் பதிவிறக்கவும்.' : 'Unable to convert this PDF to pictures. Please download the original PDF directly.');

        const runId = ++pdfRenderRunId;
        clearRenderedPdfBlobs();
        if (pdfPagesGrid) pdfPagesGrid.innerHTML = '';
        if (pdfImagesToolbar) pdfImagesToolbar.style.display = 'none';
        if (pdfImagesModalTitle) pdfImagesModalTitle.textContent = docTitle || 'PDF Pages as Pictures';
        if (pdfOriginalDownloadLink) pdfOriginalDownloadLink.href = pdfUrl;
        if (pdfLblAllPng) pdfLblAllPng.textContent = lblAllPng;
        if (pdfLblAllJpg) pdfLblAllJpg.textContent = lblAllJpg;
        if (pdfLblOrigPdf) pdfLblOrigPdf.textContent = lblOrigPdf;
        if (pdfImagesStatus) {
            pdfImagesStatus.style.display = 'block';
            pdfImagesStatus.innerHTML = `<i class="fas fa-spinner fa-spin" style="margin-right:8px; color:var(--primary-blue);"></i> ${escapeHtmlStr(lblLoading)}`;
        }
        pdfImagesModal.classList.add('active');

        try {
            const pdfjs = await ensurePdfJsLoaded();
            if (runId !== pdfRenderRunId) return;

            const loadingTask = pdfjs.getDocument(pdfUrl);
            const pdfDoc = await loadingTask.promise;
            if (runId !== pdfRenderRunId) return;

            const totalPages = pdfDoc.numPages;
            const fileNameFromUrl = pdfUrl.split('?')[0].split('/').pop().replace(/\.pdf$/i, '');
            const baseName = sanitizeFileBaseName(docTitle || fileNameFromUrl);

            if (pdfPageCountBadge) {
                pdfPageCountBadge.innerHTML = `<i class="fas fa-file-lines"></i> ${totalPages} ${escapeHtmlStr(totalPages === 1 ? lblPage : lblPages)}`;
            }
            if (pdfImagesToolbar) pdfImagesToolbar.style.display = 'flex';

            for (let pageNum = 1; pageNum <= totalPages; pageNum++) {
                if (runId !== pdfRenderRunId) return;
                if (pdfImagesStatus) {
                    pdfImagesStatus.innerHTML = `<i class="fas fa-spinner fa-spin" style="margin-right:8px; color:var(--primary-blue);"></i> ${escapeHtmlStr(lblPage)} ${pageNum} / ${totalPages}...`;
                }

                const page = await pdfDoc.getPage(pageNum);
                const unscaled = page.getViewport({ scale: 1 });
                let renderScale = 2.0;
                if (unscaled.width * renderScale > 2200) {
                    renderScale = Math.max(1.0, 2200 / unscaled.width);
                }
                const viewport = page.getViewport({ scale: renderScale });

                const canvas = document.createElement('canvas');
                canvas.width = Math.floor(viewport.width);
                canvas.height = Math.floor(viewport.height);
                const ctx = canvas.getContext('2d', { alpha: false });
                ctx.fillStyle = '#ffffff';
                ctx.fillRect(0, 0, canvas.width, canvas.height);

                await page.render({ canvasContext: ctx, viewport }).promise;
                if (runId !== pdfRenderRunId) return;

                const [pngBlob, jpgBlob] = await Promise.all([
                    canvasToBlobPromise(canvas, 'image/png'),
                    canvasToBlobPromise(canvas, 'image/jpeg', 0.92)
                ]);
                if (runId !== pdfRenderRunId) return;

                const pngBlobUrl = URL.createObjectURL(pngBlob);
                const jpgBlobUrl = URL.createObjectURL(jpgBlob);
                renderedPdfPages.push({ pageNum, pngBlobUrl, jpgBlobUrl, baseName });

                if (pdfPagesGrid) {
                    const card = document.createElement('div');
                    card.className = 'pdf-page-card';
                    const pageLabelFull = `${lblPage} ${pageNum} / ${totalPages}`;
                    const safeCardTitle = escapeHtmlStr(`${docTitle || 'PDF'} - ${pageLabelFull}`);
                    card.innerHTML = `
                        <div class="pdf-page-card-head">
                            <span>${escapeHtmlStr(pageLabelFull)}</span>
                            <span class="pdf-page-dim">${canvas.width} &times; ${canvas.height} px</span>
                        </div>
                        <div class="pdf-page-preview-wrap" data-lightbox-src="${pngBlobUrl}" data-lightbox-title="${safeCardTitle}">
                            <img src="${pngBlobUrl}" alt="${safeCardTitle}" class="pdf-page-preview-img" loading="lazy">
                        </div>
                        <div class="pdf-page-card-actions">
                            <a href="${pngBlobUrl}" download="${escapeHtmlStr(baseName)}_page_${pageNum}.png" class="pdf-dl-btn primary sm">
                                <i class="fas fa-download"></i> PNG
                            </a>
                            <a href="${jpgBlobUrl}" download="${escapeHtmlStr(baseName)}_page_${pageNum}.jpg" class="pdf-dl-btn secondary sm">
                                <i class="fas fa-file-image"></i> JPG
                            </a>
                        </div>
                    `;
                    pdfPagesGrid.appendChild(card);
                }
            }

            if (runId === pdfRenderRunId && pdfImagesStatus) {
                pdfImagesStatus.style.display = 'none';
            }
        } catch (err) {
            console.error('PDF-to-image conversion failed:', err);
            if (runId === pdfRenderRunId && pdfImagesStatus) {
                const safePdf = escapeHtmlStr(pdfUrl);
                pdfImagesStatus.innerHTML = `
                    <div style="color:#991b1b; padding:14px; background:#fee2e2; border:1px solid #fecaca; border-radius:8px;">
                        <p style="margin-bottom:10px;"><i class="fas fa-triangle-exclamation"></i> ${escapeHtmlStr(lblErr)}</p>
                        <a href="${safePdf}" target="_blank" rel="noopener" class="pdf-dl-btn primary sm"><i class="fas fa-file-pdf"></i> ${escapeHtmlStr(lblOrigPdf)}</a>
                    </div>
                `;
            }
        }
    };

    if (pdfImagesModal) {
        window.addEventListener('click', (e) => {
            if (e.target === pdfImagesModal) {
                window.closePdfImagesModal();
            }
        });
    }

    document.addEventListener('click', (e) => {
        const pdfTrigger = e.target.closest('[data-pdf-images-url]');
        if (!pdfTrigger) return;
        const url = pdfTrigger.getAttribute('data-pdf-images-url');
        const title = pdfTrigger.getAttribute('data-pdf-images-title') || 'PDF Document';
        if (url) {
            window.openPdfAsImages(url, title);
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            if (photoLightboxModal && photoLightboxModal.classList.contains('active')) {
                window.closePhotoLightbox();
                return;
            }
            if (pdfImagesModal && pdfImagesModal.classList.contains('active')) {
                window.closePdfImagesModal();
                return;
            }
            if (mapLightboxModal && mapLightboxModal.classList.contains('active')) {
                window.closeMapLightbox();
            }
        }
    });

    document.addEventListener('click', (e) => {
        const trigger = e.target.closest('[data-lightbox-src]');
        if (!trigger) return;
        const src = trigger.getAttribute('data-lightbox-src');
        const title = trigger.getAttribute('data-lightbox-title') || 'Photo Preview';
        if (src) {
            window.openPhotoLightbox(src, title);
        }
    });

    // === Citizens' Charter Renderer (Services 01-08 + Final Page Standards/Complaints) ===
    window.switchCitizenCharterTab = function(tabKey) {
        document.querySelectorAll('#ccSubtabs .cc-subtab-btn').forEach(btn => {
            btn.classList.toggle('active', btn.getAttribute('data-cctab') === tabKey);
        });
        ['services', 'standards', 'downloads'].forEach(k => {
            const pane = document.getElementById(`cc-pane-${k}`);
            if (pane) pane.style.display = (k === tabKey) ? 'block' : 'none';
        });
    };

    window.filterCitizenCharterServices = function() {
        const searchEl = document.getElementById('ccServiceSearch');
        const q = searchEl ? searchEl.value.trim().toLowerCase() : '';
        renderCitizenCharterServicesTable(activeLanguage, q);
    };

    let liveCitizenCharterData = null;

    function getActiveCitizenCharterData(lang) {
        const source = liveCitizenCharterData || (typeof CITIZEN_CHARTER_DATA !== 'undefined' ? CITIZEN_CHARTER_DATA : null);
        if (!source) return null;
        return source[lang] || source.en || null;
    }

    function fetchLiveCitizenCharter() {
        fetch('manage_citizen_charter.php')
        .then(res => res.json())
        .then(data => {
            if (data.status !== 'success') return;
            const hasServices = Array.isArray(data.services) && data.services.length > 0;
            const hasConfig = data.config && (data.config.en || data.config.si || data.config.ta);
            if (!hasServices && !hasConfig) return;

            const base = (typeof CITIZEN_CHARTER_DATA !== 'undefined') ? CITIZEN_CHARTER_DATA : { en: {}, si: {}, ta: {} };
            const merged = {};

            ['en', 'si', 'ta'].forEach(l => {
                const baseLang = base[l] || base.en || {};
                const cloned = {
                    ...baseLang,
                    headers: { ...(baseLang.headers || {}) },
                    finalPage: baseLang.finalPage ? {
                        ...baseLang.finalPage,
                        standardsItems: [...(baseLang.finalPage.standardsItems || [])],
                        complaintOfficers: (baseLang.finalPage.complaintOfficers || []).map(o => ({ ...o })),
                        suggestionsPoints: [...(baseLang.finalPage.suggestionsPoints || [])],
                        director: { ...(baseLang.finalPage.director || {}) }
                    } : {},
                    services: baseLang.services || []
                };

                // Merge saved DB config for this language (falling back to EN config if partial)
                const cfgObj = (data.config && data.config[l]) ? data.config[l] : (data.config && data.config.en ? data.config.en : null);
                if (cfgObj && typeof cfgObj === 'object') {
                    if (cfgObj.deptTitle) cloned.deptTitle = cfgObj.deptTitle;
                    if (cfgObj.charterTitle) cloned.charterTitle = cfgObj.charterTitle;
                    if (cfgObj.updatedDate) cloned.updatedDate = cfgObj.updatedDate;
                    if (cfgObj.introPledge) cloned.introPledge = cfgObj.introPledge;
                    if (cfgObj.finalPage && typeof cfgObj.finalPage === 'object') {
                        cloned.finalPage = {
                            ...cloned.finalPage,
                            ...cfgObj.finalPage
                        };
                    }
                }

                // Group flat DB rows by service_no
                if (hasServices) {
                    const groups = [];
                    const groupMap = {};
                    data.services.forEach(row => {
                        const sNo = String(row.service_no || '');
                        if (!groupMap[sNo]) {
                            const g = {
                                no: sNo,
                                title: pickLang(row, 'service_title', l),
                                officers: pickLang(row, 'officers', l),
                                subServices: []
                            };
                            groupMap[sNo] = g;
                            groups.push(g);
                        }
                        const docsRaw = pickLang(row, 'docs', l);
                        const docsArr = docsRaw ? docsRaw.split(/\r?\n/).map(s => s.trim()).filter(Boolean) : [];
                        groupMap[sNo].subServices.push({
                            code: row.sub_code || sNo,
                            name: pickLang(row, 'sub_name', l),
                            docs: docsArr,
                            standard: pickLang(row, 'standard', l),
                            laws: pickLang(row, 'laws', l) || '-'
                        });
                    });
                    cloned.services = groups;
                }

                merged[l] = cloned;
            });

            liveCitizenCharterData = merged;
            renderCitizenCharter(activeLanguage);
        })
        .catch(() => { /* fallback gracefully to CITIZEN_CHARTER_DATA */ });
    }

    function renderCitizenCharterServicesTable(lang, searchQuery) {
        const tableContainer = document.getElementById('ccServicesTableContainer');
        const data = getActiveCitizenCharterData(lang);
        if (!tableContainer || !data) return;
        const h = data.headers;
        const q = (searchQuery || '').trim().toLowerCase();

        const rowsHtml = [];
        data.services.forEach(svc => {
            const matchedSubs = svc.subServices.filter(sub => {
                if (!q) return true;
                const hay = [
                    svc.no, svc.title, svc.officers,
                    sub.code, sub.name, sub.standard, sub.laws,
                    ...(sub.docs || [])
                ].join(' ').toLowerCase();
                return hay.includes(q);
            });

            if (matchedSubs.length === 0) return;

            const rowCount = matchedSubs.length;
            matchedSubs.forEach((sub, idx) => {
                const showMainService = (idx === 0);
                const docsListHtml = (sub.docs && sub.docs.length > 0)
                    ? `<ul class="cc-doc-list">${sub.docs.map(d => `<li>${escapeHtmlStr(d)}</li>`).join('')}</ul>`
                    : '-';
                const showSubName = sub.name && sub.code.includes('.');

                rowsHtml.push(`
                    <tr>
                        ${showMainService ? `<td rowspan="${rowCount}" class="cc-col-no"><span>${escapeHtmlStr(svc.no)}</span></td>` : ''}
                        ${showMainService ? `<td rowspan="${rowCount}" class="cc-col-service"><strong>${escapeHtmlStr(svc.title)}</strong></td>` : ''}
                        <td class="cc-col-sub">
                            ${showSubName ? `<div class="cc-sub-title"><span class="cc-sub-code">${escapeHtmlStr(sub.code)}</span> ${escapeHtmlStr(sub.name)}</div>` : ''}
                            ${docsListHtml}
                        </td>
                        <td class="cc-col-std"><span class="cc-standard-badge">${escapeHtmlStr(sub.standard)}</span></td>
                        <td class="cc-col-law">${escapeHtmlStr(sub.laws || '-')}</td>
                        ${showMainService ? `<td rowspan="${rowCount}" class="cc-col-officers">${escapeHtmlStr(svc.officers)}</td>` : ''}
                    </tr>
                `);
            });
        });

        if (rowsHtml.length === 0) {
            tableContainer.innerHTML = `<div class="cc-empty-state"><i class="fas fa-search"></i> No matching services found.</div>`;
            return;
        }

        tableContainer.innerHTML = `
            <table class="cc-table">
                <thead>
                    <tr>
                        <th>${escapeHtmlStr(h.serNo)}</th>
                        <th>${escapeHtmlStr(h.service)}</th>
                        <th>${escapeHtmlStr(h.documents)}</th>
                        <th>${escapeHtmlStr(h.standard)}</th>
                        <th>${escapeHtmlStr(h.laws)}</th>
                        <th>${escapeHtmlStr(h.officers)}</th>
                    </tr>
                </thead>
                <tbody>
                    ${rowsHtml.join('')}
                </tbody>
            </table>
        `;
    }

    window.renderCitizenCharter = function(lang) {
        const useLang = lang || activeLanguage || 'en';
        const data = getActiveCitizenCharterData(useLang);
        if (!data) return;

        const deptEl = document.getElementById('ccDeptSubtitle');
        const dateEl = document.getElementById('ccUpdatedBadge');
        const pledgeEl = document.getElementById('ccIntroPledge');
        const stdContainer = document.getElementById('ccStandardsContainer');

        if (deptEl) deptEl.innerText = data.deptTitle;
        if (dateEl) dateEl.innerHTML = `<i class="far fa-calendar-check"></i> ${escapeHtmlStr(data.updatedDate)}`;
        if (pledgeEl) pledgeEl.innerHTML = `<i class="fas fa-quote-left"></i> <span>${escapeHtmlStr(data.introPledge)}</span>`;

        const searchEl = document.getElementById('ccServiceSearch');
        renderCitizenCharterServicesTable(useLang, searchEl ? searchEl.value : '');

        if (stdContainer && data.finalPage) {
            const fp = data.finalPage;
            const lblTel = getTrLabel('lbl_phone', useLang, 'Telephone');
            const lblFax = getTrLabel('lbl_fax', useLang, 'Fax');
            const lblEmail = getTrLabel('lbl_email', useLang, 'Email');

            stdContainer.innerHTML = `
                <div class="cc-card">
                    <h4><i class="fas fa-handshake-angle"></i> ${escapeHtmlStr(fp.expectationTitle)}</h4>
                    <p>${escapeHtmlStr(fp.expectationText)}</p>
                </div>

                <div class="cc-card">
                    <h4><i class="fas fa-award"></i> ${escapeHtmlStr(fp.standardsTitle)}</h4>
                    <ul class="cc-standards-list">
                        ${fp.standardsItems.map(item => `<li><i class="fas fa-check-circle"></i> <span>${escapeHtmlStr(item)}</span></li>`).join('')}
                    </ul>
                </div>

                <div class="cc-card">
                    <h4><i class="fas fa-headset"></i> ${escapeHtmlStr(fp.complaintsTitle)}</h4>
                    <p style="margin-bottom: 16px;">${escapeHtmlStr(fp.complaintsIntro)}</p>
                    <div class="cc-officers-grid">
                        ${fp.complaintOfficers.map(off => `
                            <div class="cc-officer-box">
                                <div class="cc-officer-role">${escapeHtmlStr(off.role)}</div>
                                <div class="cc-officer-line"><i class="fas fa-map-marker-alt"></i> <span>${escapeHtmlStr(off.address)}</span></div>
                                <div class="cc-officer-line"><i class="fas fa-phone-alt"></i> <span>${escapeHtmlStr(lblTel)}: <a href="tel:${escapeHtmlStr(off.phone.replace(/[^0-9+]/g, ''))}">${escapeHtmlStr(off.phone)}</a></span></div>
                                <div class="cc-officer-line"><i class="fas fa-fax"></i> <span>${escapeHtmlStr(lblFax)}: ${escapeHtmlStr(off.fax)}</span></div>
                                <div class="cc-officer-line"><i class="fas fa-envelope"></i> <span>${escapeHtmlStr(lblEmail)}: <a href="mailto:${escapeHtmlStr(off.email)}">${escapeHtmlStr(off.email)}</a></span></div>
                            </div>
                        `).join('')}
                    </div>
                </div>

                <div class="cc-card">
                    <p style="font-weight: 600; color: var(--primary-blue); margin-bottom: 10px;">${escapeHtmlStr(fp.suggestionsIntro)}</p>
                    <div class="cc-suggestions-list">
                        ${fp.suggestionsPoints.map(pt => `<p>${escapeHtmlStr(pt)}</p>`).join('')}
                    </div>
                    <div class="cc-commitment-banner">
                        <i class="fas fa-shield-halved"></i>
                        <span>${escapeHtmlStr(fp.commitmentBanner)}</span>
                    </div>
                </div>

                <div class="cc-director-card">
                    <div class="cc-director-badge"><i class="fas fa-user-tie"></i></div>
                    <div class="cc-director-info">
                        <h5>${escapeHtmlStr(fp.director.role)}</h5>
                        <p><i class="fas fa-map-marker-alt"></i> ${escapeHtmlStr(fp.director.address)}</p>
                        <div class="cc-director-contacts">
                            <span><i class="fas fa-phone-alt"></i> ${escapeHtmlStr(lblTel)}: <a href="tel:${escapeHtmlStr(fp.director.phone.replace(/[^0-9+]/g, ''))}">${escapeHtmlStr(fp.director.phone)}</a></span>
                            <span><i class="fas fa-fax"></i> ${escapeHtmlStr(lblFax)}: ${escapeHtmlStr(fp.director.fax)}</span>
                            <span><i class="fas fa-envelope"></i> ${escapeHtmlStr(lblEmail)}: <a href="mailto:${escapeHtmlStr(fp.director.email)}">${escapeHtmlStr(fp.director.email)}</a></span>
                        </div>
                    </div>
                </div>
            `;
        }
    };

    initInteractiveDivisionsMap();
    renderCitizenCharter(activeLanguage);

    // Load initial settings
    loadSiteSettings();

    // === Star Rating for Feedback ===
    const stars = document.querySelectorAll('.fb-star');
    stars.forEach(star => {
        star.addEventListener('mouseover', function() {
            const val = parseInt(this.dataset.val);
            stars.forEach(s => {
                s.style.color = parseInt(s.dataset.val) <= val ? '#f59e0b' : '#cbd5e1';
            });
        });
        star.addEventListener('mouseout', function() {
            const selected = parseInt(document.getElementById('fbRating')?.value || 0);
            stars.forEach(s => {
                s.style.color = parseInt(s.dataset.val) <= selected ? '#f59e0b' : '#cbd5e1';
            });
        });
        star.addEventListener('click', function() {
            const val = this.dataset.val;
            document.getElementById('fbRating').value = val;
            stars.forEach(s => {
                s.style.color = parseInt(s.dataset.val) <= parseInt(val) ? '#f59e0b' : '#cbd5e1';
            });
        });
    });

});

// === Feedback Form Submit ===
function submitFeedback(e) {
    e.preventDefault();
    const name    = document.getElementById('fbName').value.trim();
    const email   = document.getElementById('fbEmail').value.trim();
    const rating  = document.getElementById('fbRating').value;
    const message = document.getElementById('fbMessage').value.trim();
    const msgBox  = document.getElementById('fbMsg');

    if (!name || !message) return;

    const formData = new FormData();
    formData.append('action', 'add');
    formData.append('name', name);
    formData.append('email', email);
    formData.append('rating', rating);
    formData.append('message', message);

    fetch('manage_feedback.php', { method: 'POST', body: formData })
        .then(r => r.json())
        .then(data => {
            msgBox.style.display = 'block';
            if (data.status === 'success') {
                msgBox.style.background = '#dcfce7';
                msgBox.style.color = '#166534';
                msgBox.innerHTML = '<i class="fas fa-check-circle"></i> ස්තූතියි! ඔබේ යෝජනාව ලැබිණි.';
                document.getElementById('feedbackForm').reset();
                document.querySelectorAll('.fb-star').forEach(s => s.style.color = '#cbd5e1');
                document.getElementById('fbRating').value = 0;
            } else {
                msgBox.style.background = '#fee2e2';
                msgBox.style.color = '#991b1b';
                msgBox.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + (data.message || 'Error sending feedback.');
            }
            setTimeout(() => { msgBox.style.display = 'none'; }, 5000);
        })
        .catch(() => {
            msgBox.style.display = 'block';
            msgBox.style.background = '#fef9c3';
            msgBox.style.color = '#854d0e';
            msgBox.innerHTML = '<i class="fas fa-info-circle"></i> ඔබේ feedback ලැබිණි. ස්තූතියි!';
            document.getElementById('feedbackForm').reset();
            document.querySelectorAll('.fb-star').forEach(s => s.style.color = '#cbd5e1');
            document.getElementById('fbRating').value = 0;
            setTimeout(() => { msgBox.style.display = 'none'; }, 5000);
        });
}

