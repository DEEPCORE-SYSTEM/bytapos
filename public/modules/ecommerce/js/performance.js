/**
 * Ecommerce Store - Performance & UX Utilities
 * Lazy loading, intersection observer, y optimizaciones de renderizado
 */

class EcommercePerformance {
    constructor() {
        this.imageObserver = null;
        this.elementObserver = null;
        this.init();
    }

    /**
     * Initialize all performance features
     */
    init() {
        this.setupLazyLoading();
        this.setupIntersectionObserver();
        this.setupResourceHints();
        this.optimizeImages();
    }

    /**
     * Setup lazy loading para imágenes
     */
    setupLazyLoading() {
        if (!("IntersectionObserver" in window)) {
            // Fallback para navegadores antiguos
            document.querySelectorAll("[data-src]").forEach((img) => {
                img.src = img.dataset.src;
            });
            return;
        }

        const imageObserver = new IntersectionObserver(
            (entries, observer) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        const img = entry.target;

                        // Cargar imagen
                        if (img.dataset.src) {
                            img.src = img.dataset.src;
                            img.removeAttribute("data-src");
                        }

                        // Cargar srcset
                        if (img.dataset.srcset) {
                            img.srcset = img.dataset.srcset;
                            img.removeAttribute("data-srcset");
                        }

                        // Remover skeleton
                        const skeleton = img.nextElementSibling;
                        if (
                            skeleton &&
                            skeleton.classList.contains("skeleton")
                        ) {
                            skeleton.remove();
                        }

                        img.classList.add("animate-fade-in");
                        observer.unobserve(img);
                    }
                });
            },
            {
                rootMargin: "50px", // Empezar a cargar 50px antes de que se vea
                threshold: 0.01,
            },
        );

        // Observar todas las imágenes con lazy loading
        document.querySelectorAll("img[data-src]").forEach((img) => {
            imageObserver.observe(img);
        });

        this.imageObserver = imageObserver;
    }

    /**
     * Setup Intersection Observer para animations
     */
    setupIntersectionObserver() {
        if (!("IntersectionObserver" in window)) return;

        const elementObserver = new IntersectionObserver(
            (entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        const el = entry.target;
                        const animation = el.dataset.animation;

                        if (animation) {
                            el.classList.add(`animate-${animation}`);
                        } else {
                            el.classList.add("animate-fade-in");
                        }

                        // Opcionalmente detener observar después de animar
                        if (el.dataset.animateOnce !== "false") {
                            elementObserver.unobserve(el);
                        }
                    }
                });
            },
            {
                rootMargin: "0px",
                threshold: 0.1,
            },
        );

        // Observar todos los elementos con data-animate
        document.querySelectorAll("[data-animate]").forEach((el) => {
            elementObserver.observe(el);
        });

        this.elementObserver = elementObserver;
    }

    /**
     * Optimizar carga de imágenes con srcset
     */
    optimizeImages() {
        if (!("picture" in document)) return;

        // Detectar retina display
        const isRetina = window.devicePixelRatio > 1;

        document.querySelectorAll("img[data-retina]").forEach((img) => {
            if (isRetina && img.dataset.retina) {
                img.src = img.dataset.retina;
            }
        });
    }

    /**
     * Setup resource hints para mejor performance
     */
    setupResourceHints() {
        // Detectar conexión lenta
        if ("connection" in navigator) {
            const connection = navigator.connection;
            const isSlowConnection =
                connection.effectiveType === "3g" ||
                connection.effectiveType === "4g" ||
                connection.saveData;

            if (isSlowConnection) {
                // Reducir calidad de imágenes en conexión lenta
                document.querySelectorAll("img").forEach((img) => {
                    img.loading = "lazy";
                });
            }
        }
    }

    /**
     * Registrar custom performance metrics
     */
    logPerformanceMetrics() {
        if (!("PerformanceObserver" in window)) return;

        try {
            const observer = new PerformanceObserver((list) => {
                for (const entry of list.getEntries()) {
                    console.log(
                        `[Performance] ${entry.name}: ${entry.duration.toFixed(2)}ms`,
                    );
                }
            });

            observer.observe({ entryTypes: ["measure", "navigation"] });
        } catch (e) {
            console.warn("PerformanceObserver no soportado");
        }
    }

    /**
     * Debounce utility para eventos
     */
    static debounce(func, delay) {
        let timeoutId;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeoutId);
                func(...args);
            };
            clearTimeout(timeoutId);
            timeoutId = setTimeout(later, delay);
        };
    }

    /**
     * Throttle utility para eventos
     */
    static throttle(func, limit) {
        let inThrottle;
        return function executedFunction(...args) {
            if (!inThrottle) {
                func.apply(this, args);
                inThrottle = true;
                setTimeout(() => (inThrottle = false), limit);
            }
        };
    }

    /**
     * Optimized scroll event listener
     */
    static onScroll(callback, delay = 150) {
        window.addEventListener("scroll", this.throttle(callback, delay), {
            passive: true,
        });
    }

    /**
     * Optimized resize event listener
     */
    static onResize(callback, delay = 250) {
        window.addEventListener("resize", this.debounce(callback, delay), {
            passive: true,
        });
    }

    /**
     * Prefetch URLs
     */
    static prefetchUrl(url) {
        const link = document.createElement("link");
        link.rel = "prefetch";
        link.href = url;
        document.head.appendChild(link);
    }

    /**
     * Preload resource
     */
    static preloadResource(url, as = "script") {
        const link = document.createElement("link");
        link.rel = "preload";
        link.href = url;
        link.as = as;
        document.head.appendChild(link);
    }

    /**
     * DNS prefetch
     */
    static dnsPrefetch(domain) {
        const link = document.createElement("link");
        link.rel = "dns-prefetch";
        link.href = domain;
        document.head.appendChild(link);
    }
}

// ========== STORE UX ENHANCEMENTS ==========

class StoreUXEnhancements {
    constructor() {
        this.cartBadge = document.querySelector("[data-cart-count]");
        this.init();
    }

    init() {
        this.setupCartNotifications();
        this.setupProductFilters();
        this.setupMobileMenu();
        this.setupSearchOptimization();
    }

    /**
     * Mejora de notificaciones de carrito
     */
    setupCartNotifications() {
        document.addEventListener("cart-updated", (e) => {
            const count = e.detail.count;

            if (this.cartBadge) {
                this.cartBadge.textContent = count;
                this.cartBadge.classList.add("animate-scale-in");

                setTimeout(() => {
                    this.cartBadge.classList.remove("animate-scale-in");
                }, 300);
            }
        });
    }

    /**
     * Optimizaciones en filtros de productos
     */
    setupProductFilters() {
        const filterForm = document.querySelector("[data-filter-form]");
        if (!filterForm) return;

        // Debounce search input
        const searchInput = filterForm.querySelector('input[name="q"]');
        if (searchInput) {
            let searchTimeout;
            searchInput.addEventListener(
                "input",
                EcommercePerformance.debounce((e) => {
                    // Trigger filter update
                    const event = new Event("filter-change", { bubbles: true });
                    filterForm.dispatchEvent(event);
                }, 500),
            );
        }

        // Range sliders with smooth updates
        const rangeInputs = filterForm.querySelectorAll('input[type="range"]');
        rangeInputs.forEach((input) => {
            input.addEventListener(
                "input",
                EcommercePerformance.throttle(() => {
                    const event = new Event("filter-change", { bubbles: true });
                    filterForm.dispatchEvent(event);
                }, 300),
            );
        });
    }

    /**
     * Mobile menu improvements
     */
    setupMobileMenu() {
        const menuToggle = document.querySelector("[data-mobile-menu-toggle]");
        const mobileMenu = document.querySelector("[data-mobile-menu]");

        if (!menuToggle || !mobileMenu) return;

        menuToggle.addEventListener("click", () => {
            const isOpen = mobileMenu.classList.contains("open");

            if (isOpen) {
                mobileMenu.classList.remove("open", "animate-slide-left");
                mobileMenu.classList.add("animate-slide-right");
            } else {
                mobileMenu.classList.remove("animate-slide-right");
                mobileMenu.classList.add("open", "animate-slide-left");
            }
        });

        // Cerrar menu al hacer click en enlace
        mobileMenu.querySelectorAll("a").forEach((link) => {
            link.addEventListener("click", () => {
                mobileMenu.classList.remove("open", "animate-slide-left");
            });
        });
    }

    /**
     * Optimizaciones en búsqueda
     */
    setupSearchOptimization() {
        const searchInput = document.querySelector("[data-search-input]");
        if (!searchInput) return;

        // Autocomplete suggestions
        searchInput.addEventListener(
            "input",
            EcommercePerformance.debounce((e) => {
                const query = e.target.value.trim();

                if (query.length < 2) {
                    // Hide suggestions
                    return;
                }

                // Trigger search suggestions
                const event = new CustomEvent("search-query", {
                    detail: { query },
                    bubbles: true,
                });
                document.dispatchEvent(event);
            }, 300),
        );
    }
}

// ========== ANALYTICS & TRACKING ==========

class EcommerceAnalytics {
    /**
     * Track product view
     */
    static trackProductView(productId, productName) {
        if (typeof gtag !== "undefined") {
            gtag("event", "view_item", {
                items: [
                    {
                        item_id: productId,
                        item_name: productName,
                        item_category: "product",
                    },
                ],
            });
        }
    }

    /**
     * Track add to cart
     */
    static trackAddToCart(productId, productName, value, currency = "USD") {
        if (typeof gtag !== "undefined") {
            gtag("event", "add_to_cart", {
                currency: currency,
                value: value,
                items: [
                    {
                        item_id: productId,
                        item_name: productName,
                        price: value,
                        quantity: 1,
                    },
                ],
            });
        }
    }

    /**
     * Track checkout
     */
    static trackCheckout(items, value, currency = "USD") {
        if (typeof gtag !== "undefined") {
            gtag("event", "begin_checkout", {
                currency: currency,
                value: value,
                items: items,
            });
        }
    }
}

// ========== INITIALIZATION ==========

// Inicializar performance cuando el DOM esté listo
document.addEventListener("DOMContentLoaded", () => {
    // Inicializar performance optimizations
    const perf = new EcommercePerformance();

    // Inicializar UX enhancements
    const ux = new StoreUXEnhancements();

    // Log performance metrics si está disponible
    if (document.querySelector("[data-enable-metrics]")) {
        perf.logPerformanceMetrics();
    }
});

// Hacer disponible globalmente
window.EcommercePerformance = EcommercePerformance;
window.StoreUXEnhancements = StoreUXEnhancements;
window.EcommerceAnalytics = EcommerceAnalytics;
