import { AlertTriangle, X } from "lucide-react";
import { useEffect, useRef } from "react";
import { useI18n } from "../../i18n";

export default function ConfirmDialog({
    open,
    title,
    message,
    consequence,
    confirmLabel,
    cancelLabel,
    tone = "danger",
    loading = false,
    onConfirm,
    onCancel,
}) {
    const { t } = useI18n();
    const confirmButtonRef = useRef(null);

    useEffect(() => {
        if (!open) {
            return undefined;
        }

        const focusTimer = window.setTimeout(() => {
            confirmButtonRef.current?.focus();
        }, 40);

        const handleKeyDown = (event) => {
            if (event.key === "Escape" && !loading) {
                onCancel?.();
            }
        };

        window.addEventListener("keydown", handleKeyDown);

        return () => {
            window.clearTimeout(focusTimer);
            window.removeEventListener("keydown", handleKeyDown);
        };
    }, [loading, onCancel, open]);

    if (!open) {
        return null;
    }

    const closeDialog = () => {
        if (!loading) {
            onCancel?.();
        }
    };

    return (
        <div
            className="confirm-dialog"
            role="presentation"
            onMouseDown={(event) => {
                if (event.target === event.currentTarget) {
                    closeDialog();
                }
            }}
        >
            <section
                className={`confirm-dialog__panel is-${tone}`}
                role="dialog"
                aria-modal="true"
                aria-labelledby="confirm-dialog-title"
                aria-describedby="confirm-dialog-message"
                onMouseDown={(event) => event.stopPropagation()}
            >
                <div className="confirm-dialog__header">
                    <span className="confirm-dialog__icon" aria-hidden="true">
                        <AlertTriangle size={18} />
                    </span>
                    <div className="confirm-dialog__heading">
                        <p className="confirm-dialog__eyebrow">
                            {t("confirmDialog.eyebrow")}
                        </p>
                        <h2
                            id="confirm-dialog-title"
                            className="confirm-dialog__title"
                        >
                            {title || t("confirmDialog.title")}
                        </h2>
                    </div>
                    <button
                        type="button"
                        className="confirm-dialog__close"
                        onClick={closeDialog}
                        aria-label={t("confirmDialog.close")}
                        disabled={loading}
                    >
                        <X size={16} />
                    </button>
                </div>

                <p id="confirm-dialog-message" className="confirm-dialog__message">
                    {message}
                </p>

                {consequence && (
                    <p className="confirm-dialog__consequence">
                        {consequence}
                    </p>
                )}

                <div className="confirm-dialog__actions">
                    <button
                        type="button"
                        className="confirm-dialog__button confirm-dialog__button--secondary"
                        onClick={closeDialog}
                        disabled={loading}
                    >
                        {cancelLabel || t("confirmDialog.cancel")}
                    </button>
                    <button
                        ref={confirmButtonRef}
                        type="button"
                        className="confirm-dialog__button confirm-dialog__button--primary"
                        onClick={onConfirm}
                        disabled={loading}
                    >
                        {confirmLabel || t("confirmDialog.confirm")}
                    </button>
                </div>
            </section>
        </div>
    );
}
