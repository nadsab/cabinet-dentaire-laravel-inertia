import { useEffect, useMemo, useState } from "react";
import { useI18n } from "../../i18n";

export default function AnimatedNumber({
    value,
    suffix = "",
    prefix = "",
    decimals = 0,
}) {
    const { intlLocale } = useI18n();
    const [displayValue, setDisplayValue] = useState(0);
    const formatter = useMemo(
        () =>
            new Intl.NumberFormat(intlLocale, {
                minimumFractionDigits: decimals,
                maximumFractionDigits: decimals,
            }),
        [decimals, intlLocale],
    );
    const formattedValue = `${prefix}${formatter.format(displayValue)}${suffix}`;

    useEffect(() => {
        const targetValue = Number(value) || 0;

        if (window.matchMedia("(prefers-reduced-motion: reduce)").matches) {
            setDisplayValue(targetValue);
            return undefined;
        }

        let animationFrame = 0;
        const start = performance.now();
        const from = displayValue;
        const duration = 650;

        const tick = (now) => {
            const progress = Math.min((now - start) / duration, 1);
            const easedProgress = 1 - Math.pow(1 - progress, 3);

            setDisplayValue(from + (targetValue - from) * easedProgress);

            if (progress < 1) {
                animationFrame = window.requestAnimationFrame(tick);
            }
        };

        animationFrame = window.requestAnimationFrame(tick);

        return () => window.cancelAnimationFrame(animationFrame);
    }, [value]);

    return <span>{formattedValue}</span>;
}
