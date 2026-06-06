import { Moon, Sun } from "lucide-react";
import { useI18n } from "../../i18n";
import { useTheme } from "./AppTheme";

export default function ThemeToggle({ className = "app-icon-button" }) {
    const { isDark, toggleTheme } = useTheme();
    const { t } = useI18n();
    const label = isDark
        ? t("common.enableLightTheme")
        : t("common.enableDarkTheme");

    return (
        <button
            type="button"
            className={className}
            onClick={toggleTheme}
            aria-label={label}
            title={isDark ? t("common.lightTheme") : t("common.darkTheme")}
        >
            {isDark ? <Sun /> : <Moon />}
        </button>
    );
}
