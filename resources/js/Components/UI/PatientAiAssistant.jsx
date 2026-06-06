import { Bot, ChevronDown, Loader2, Send, Sparkles } from "lucide-react";
import { useEffect, useRef, useState } from "react";
import { useI18n } from "../../i18n";

function csrfToken() {
    return document
        .querySelector('meta[name="csrf-token"]')
        ?.getAttribute("content");
}

export default function PatientAiAssistant() {
    const { locale, t } = useI18n();
    const initialMessage = t("assistant.initial");
    const quickQuestions = [
        t("assistant.quick.appointment"),
        t("assistant.quick.deposit"),
        t("assistant.quick.cancel"),
        t("assistant.quick.prescription"),
        t("assistant.quick.review"),
        t("assistant.quick.reminders"),
    ];
    const [messages, setMessages] = useState([
        { from: "assistant", text: initialMessage, isInitial: true },
    ]);
    const [draft, setDraft] = useState("");
    const [isLoading, setIsLoading] = useState(false);
    const [isOpen, setIsOpen] = useState(false);
    const messagesEndRef = useRef(null);

    useEffect(() => {
        if (isOpen) {
            messagesEndRef.current?.scrollIntoView({ block: "nearest" });
        }
    }, [messages, isLoading, isOpen]);

    useEffect(() => {
        setMessages((current) =>
            current.length === 1 && current[0]?.isInitial
                ? [{ from: "assistant", text: initialMessage, isInitial: true }]
                : current,
        );
    }, [initialMessage]);

    const ask = async (question) => {
        const message = question.trim();

        if (!message || isLoading) {
            return;
        }

        setMessages((current) => [...current, { from: "user", text: message }]);
        setDraft("");
        setIsLoading(true);

        try {
            const response = await fetch("/assistant/cabinet", {
                method: "POST",
                headers: {
                    Accept: "application/json",
                    "Content-Type": "application/json",
                    "X-CSRF-TOKEN": csrfToken() || "",
                },
                body: JSON.stringify({ message, locale }),
            });
            const payload = await response.json().catch(() => ({}));

            if (!response.ok) {
                throw new Error(payload.answer || t("assistant.unavailable"));
            }

            setMessages((current) => [
                ...current,
                {
                    from: "assistant",
                    text: payload.answer || t("assistant.fallback"),
                },
            ]);
        } catch (error) {
            setMessages((current) => [
                ...current,
                {
                    from: "assistant",
                    tone: "error",
                    text: error.message || t("assistant.error"),
                },
            ]);
        } finally {
            setIsLoading(false);
        }
    };

    const submit = (event) => {
        event.preventDefault();
        ask(draft);
    };

    return (
        <section
            className={`patient-ai-box ${isOpen ? "is-open" : "is-compact"}`}
            aria-label={t("assistant.label")}
        >
            <button
                type="button"
                className="patient-ai-box__header"
                onClick={() => setIsOpen((current) => !current)}
                aria-expanded={isOpen}
                aria-controls="patient-ai-panel"
            >
                <span className="patient-ai-box__icon" aria-hidden="true">
                    <Bot />
                </span>
                <div>
                    <p>{t("assistant.title")}</p>
                    <span>
                        {isOpen
                            ? t("assistant.openHint")
                            : t("assistant.closedHint")}
                    </span>
                </div>
                {isOpen ? (
                    <ChevronDown aria-hidden="true" />
                ) : (
                    <Sparkles aria-hidden="true" />
                )}
            </button>

            {isOpen && (
                <div id="patient-ai-panel" className="patient-ai-box__panel">
                    <div className="patient-ai-box__messages" aria-live="polite">
                        {messages.map((message, index) => (
                            <div
                                key={`${message.from}-${index}-${message.text}`}
                                className={`patient-ai-message is-${message.from} ${
                                    message.tone === "error" ? "is-error" : ""
                                }`}
                            >
                                {message.text}
                            </div>
                        ))}
                        {isLoading && (
                            <div
                                className="patient-ai-message is-assistant is-loading"
                                role="status"
                                aria-label={t("common.loading")}
                            >
                                <span />
                                <span />
                                <span />
                            </div>
                        )}
                        <div ref={messagesEndRef} />
                    </div>

                    <div
                        className="patient-ai-box__quick"
                        aria-label={t("assistant.suggestions")}
                    >
                        {quickQuestions.map((question) => (
                            <button
                                key={question}
                                type="button"
                                onClick={() => ask(question)}
                                disabled={isLoading}
                            >
                                {question}
                            </button>
                        ))}
                    </div>

                    <form
                        className="patient-ai-box__form"
                        onSubmit={submit}
                        aria-busy={isLoading}
                    >
                        <input
                            type="text"
                            value={draft}
                            onChange={(event) => setDraft(event.target.value)}
                            placeholder={t("assistant.inputPlaceholder")}
                            aria-label={t("assistant.inputLabel")}
                            maxLength={500}
                            disabled={isLoading}
                        />
                        <button
                            type="submit"
                            aria-label={t("assistant.sendLabel")}
                            title={t("assistant.sendLabel")}
                            disabled={isLoading || draft.trim().length < 2}
                        >
                            {isLoading ? <Loader2 /> : <Send />}
                        </button>
                    </form>
                </div>
            )}
        </section>
    );
}
