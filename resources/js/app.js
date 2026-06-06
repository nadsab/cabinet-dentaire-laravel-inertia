import "bootstrap/dist/css/bootstrap.min.css";
import "../css/app.css";
import "../scss/app.scss";
import { createInertiaApp } from "@inertiajs/react";
import React from "react";
import { createRoot } from "react-dom/client";
import { ThemeProvider } from "./Components/UI/AppTheme";
import { I18nProvider } from "./i18n";
const envAppName = import.meta.env.VITE_APP_NAME;
const appName =
    !envAppName || envAppName === "Laravel" ? "Cabinet Dentaire" : envAppName;
const pages = import.meta.glob("./Pages/**/*.jsx");
createInertiaApp({
    title: (title) => (title ? `${title} - ${appName}` : appName),
    resolve: async (name) => {
        const page = pages[`./Pages/${name}.jsx`];
        if (!page) {
            throw new Error(`Page Inertia introuvable: ${name}`);
        }
        const module = await page();
        return module.default;
    },
    setup({ el, App, props }) {
        createRoot(el).render(
            React.createElement(
                I18nProvider,
                { initialLocale: props.initialPage.props.locale?.current },
                React.createElement(
                    ThemeProvider,
                    null,
                    React.createElement(App, props),
                ),
            ),
        );
    },
});
