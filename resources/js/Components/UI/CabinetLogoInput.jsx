import { useI18n } from "../../i18n";

export default function CabinetLogoInput({
    value,
    file,
    error,
    inputId,
    placeholder,
    onPathChange,
    onFileChange,
}) {
    const { t } = useI18n();
    const currentLogo = String(value || "").trim();

    return (
        <div className="cabinet-logo-field">
            <label className="mb-2 block text-sm font-medium text-slate-700">
                {t("dashboard.logoLabel")}
            </label>

            {currentLogo && (
                <div className="cabinet-logo-field__preview">
                    <img src={currentLogo} alt="" />
                    <span>{currentLogo}</span>
                </div>
            )}

            <div className="cabinet-logo-field__control">
                <input
                    type="text"
                    value={value}
                    onChange={(event) => onPathChange(event.target.value)}
                    className="w-full rounded-md border border-slate-300 px-4 py-3 text-sm outline-none transition focus:border-teal-600 focus:ring-2 focus:ring-teal-100"
                    placeholder={placeholder}
                />
                <label className="cabinet-logo-field__button" htmlFor={inputId}>
                    {t("dashboard.browseLogo")}
                    <input
                        id={inputId}
                        type="file"
                        accept="image/png,image/jpeg,image/webp"
                        onChange={(event) =>
                            onFileChange(event.target.files?.[0] ?? null)
                        }
                    />
                </label>
            </div>

            {file && (
                <p className="mt-2 text-xs font-semibold text-slate-600">
                    {t("dashboard.selectedLogo", { name: file.name })}
                </p>
            )}
            {error && <p className="mt-2 text-xs text-red-600">{error}</p>}
            <p className="mt-2 text-xs leading-5 text-slate-500">
                {t("dashboard.logoHelp")}
            </p>
        </div>
    );
}
