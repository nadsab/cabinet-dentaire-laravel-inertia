export function revealOnScroll(selector = "[data-reveal]") {
    if (typeof window === "undefined") {
        return () => {};
    }

    const elements = Array.from(document.querySelectorAll(selector));

    if (elements.length === 0) {
        return () => {};
    }

    const revealAll = () => {
        elements.forEach((element) => element.classList.add("is-visible"));
    };

    if (
        window.matchMedia("(prefers-reduced-motion: reduce)").matches ||
        !("IntersectionObserver" in window)
    ) {
        revealAll();
        return () => {};
    }

    const observer = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) {
                    return;
                }

                entry.target.classList.add("is-visible");
                observer.unobserve(entry.target);
            });
        },
        {
            rootMargin: "0px 0px -8% 0px",
            threshold: 0.08,
        },
    );

    elements.forEach((element) => {
        element.classList.add("is-reveal-ready");
        observer.observe(element);
    });

    return () => observer.disconnect();
}
