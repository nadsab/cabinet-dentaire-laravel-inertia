import {
    createContext,
    useCallback,
    useContext,
    useEffect,
    useMemo,
    useState,
} from "react";
import ar from "./ar";
import en from "./en";
import fr from "./fr";

const DEFAULT_LOCALE = "fr";
const STORAGE_KEY = "cabinet-language";
const COOKIE_KEY = "cabinet-language";

export const languages = [
    { code: "fr", label: "FR", name: "Français", dir: "ltr", intl: "fr-FR" },
    { code: "en", label: "EN", name: "English", dir: "ltr", intl: "en-US" },
    { code: "ar", label: "AR", name: "العربية", dir: "rtl", intl: "ar-MA" },
];

const translations = { fr, en, ar };
const LanguageContext = createContext(null);

function normalizeLocale(value) {
    const candidate = String(value || "").slice(0, 2).toLowerCase();

    return translations[candidate] ? candidate : DEFAULT_LOCALE;
}

function readCookie(name) {
    if (typeof document === "undefined") {
        return null;
    }

    return document.cookie
        .split("; ")
        .find((row) => row.startsWith(`${name}=`))
        ?.split("=")[1];
}

function persistLocale(locale) {
    if (typeof window === "undefined") {
        return;
    }

    localStorage.setItem(STORAGE_KEY, locale);
    document.cookie = `${COOKIE_KEY}=${locale};path=/;max-age=31536000;samesite=lax`;
}

function resolveInitialLocale(initialLocale) {
    if (typeof window === "undefined") {
        return normalizeLocale(initialLocale);
    }

    return normalizeLocale(
        localStorage.getItem(STORAGE_KEY) ||
            readCookie(COOKIE_KEY) ||
            initialLocale,
    );
}

function resolveText(dictionary, key) {
    return key.split(".").reduce((current, segment) => {
        if (!current || typeof current !== "object") {
            return undefined;
        }

        return current[segment];
    }, dictionary);
}

function interpolate(text, values) {
    return Object.entries(values).reduce(
        (result, [key, value]) =>
            result.replaceAll(`{${key}}`, String(value ?? "")),
        text,
    );
}

export function I18nProvider({ children, initialLocale = DEFAULT_LOCALE }) {
    const [locale, setLocaleState] = useState(() =>
        resolveInitialLocale(initialLocale),
    );

    const activeLanguage =
        languages.find((item) => item.code === locale) || languages[0];
    const dir = activeLanguage.dir;
    const intlLocale = activeLanguage.intl;

    useEffect(() => {
        persistLocale(locale);
        document.documentElement.lang = locale;
        document.documentElement.dir = dir;
        document.documentElement.dataset.locale = locale;
    }, [dir, locale]);

    const setLocale = useCallback((nextLocale) => {
        setLocaleState(normalizeLocale(nextLocale));
    }, []);

    const t = useCallback(
        (key, fallbackOrValues = {}, maybeValues = {}) => {
            const fallback =
                typeof fallbackOrValues === "string" ? fallbackOrValues : key;
            const values =
                typeof fallbackOrValues === "string"
                    ? maybeValues
                    : fallbackOrValues;
            const text =
                resolveText(translations[locale], key) ??
                resolveText(translations[DEFAULT_LOCALE], key) ??
                fallback;

            return typeof text === "string" ? interpolate(text, values) : fallback;
        },
        [locale],
    );

    const value = useMemo(
        () => ({
            locale,
            dir,
            intlLocale,
            languages,
            setLocale,
            t,
        }),
        [dir, intlLocale, locale, setLocale, t],
    );

    return (
        <LanguageContext.Provider value={value}>
            {children}
        </LanguageContext.Provider>
    );
}

export function useI18n() {
    const context = useContext(LanguageContext);

    if (!context) {
        throw new Error("useI18n must be used inside I18nProvider");
    }

    return context;
}
