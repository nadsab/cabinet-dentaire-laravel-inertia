import {
    createContext,
    useCallback,
    useContext,
    useLayoutEffect,
    useMemo,
    useState,
} from "react";

const STORAGE_KEY = "cabinet-theme";
const SWITCHING_CLASS = "is-theme-switching";
const ThemeContext = createContext(null);
let switchingTimer = null;

function normalizeTheme(value) {
    return value === "dark" ? "dark" : "light";
}

function resolveInitialTheme() {
    if (typeof window === "undefined") {
        return "light";
    }

    return normalizeTheme(localStorage.getItem(STORAGE_KEY));
}

function applyTheme(theme) {
    if (typeof window === "undefined") {
        return;
    }

    const normalizedTheme = normalizeTheme(theme);
    const root = document.documentElement;

    root.classList.add(SWITCHING_CLASS);
    root.dataset.theme = normalizedTheme;
    localStorage.setItem(STORAGE_KEY, normalizedTheme);

    if (switchingTimer) {
        window.clearTimeout(switchingTimer);
    }

    switchingTimer = window.setTimeout(() => {
        root.classList.remove(SWITCHING_CLASS);
        switchingTimer = null;
    }, 90);
}

export function ThemeProvider({ children }) {
    const [theme, setThemeState] = useState(resolveInitialTheme);

    useLayoutEffect(() => {
        applyTheme(theme);
    }, [theme]);

    const setTheme = useCallback((nextTheme) => {
        setThemeState((current) =>
            normalizeTheme(
                typeof nextTheme === "function"
                    ? nextTheme(current)
                    : nextTheme,
            ),
        );
    }, []);

    const toggleTheme = useCallback(() => {
        setTheme((current) => (current === "dark" ? "light" : "dark"));
    }, [setTheme]);

    const value = useMemo(
        () => ({
            theme,
            setTheme,
            toggleTheme,
            isDark: theme === "dark",
        }),
        [setTheme, theme, toggleTheme],
    );

    return (
        <ThemeContext.Provider value={value}>{children}</ThemeContext.Provider>
    );
}

export function useTheme() {
    const context = useContext(ThemeContext);

    if (!context) {
        throw new Error("useTheme must be used inside ThemeProvider");
    }

    return context;
}
