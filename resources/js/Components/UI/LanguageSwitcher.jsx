import { Languages } from "lucide-react";
import { useI18n } from "../../i18n";

export default function LanguageSwitcher({ compact = false }) {
    const { languages, locale, setLocale, t } = useI18n();

    if (compact) {
        return (
            <div
                className="language-switcher is-compact"
                aria-label={t("common.language")}
            >
                <Languages aria-hidden="true" />
                <div className="language-switcher__options" role="group">
                    {languages.map((language) => (
                        <button
                            key={language.code}
                            type="button"
                            className={
                                language.code === locale
                                    ? "is-active"
                                    : undefined
                            }
                            onClick={() => setLocale(language.code)}
                            aria-pressed={language.code === locale}
                            title={language.name}
                        >
                            {language.label}
                        </button>
                    ))}
                </div>
            </div>
        );
    }

    return (
        <div className="language-switcher" aria-label={t("common.language")}>
            <Languages aria-hidden="true" />
            <div className="language-switcher__options" role="group">
                {languages.map((language) => (
                    <button
                        key={language.code}
                        type="button"
                        className={
                            language.code === locale ? "is-active" : undefined
                        }
                        onClick={() => setLocale(language.code)}
                        aria-pressed={language.code === locale}
                        title={language.name}
                    >
                        {language.label}
                    </button>
                ))}
            </div>
        </div>
    );
}
