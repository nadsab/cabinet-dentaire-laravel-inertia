export default function DashboardSectionCard({
    id,
    title,
    description = null,
    active = true,
    className = "",
    headerAction = null,
    children,
}) {
    if (!active) {
        return null;
    }

    return (
        <section
            id={id}
            className={["dashboard-panel dashboard-section-pane", className]
                .filter(Boolean)
                .join(" ")}
            data-reveal
            data-sidebar-target={id ? "true" : undefined}
        >
            <div className="dashboard-panel__header">
                <div>
                    <h2 className="dashboard-panel__title">{title}</h2>
                    {description && (
                        <p className="dashboard-panel__description">
                            {description}
                        </p>
                    )}
                </div>
                {headerAction && (
                    <div className="dashboard-panel__header-action">
                        {headerAction}
                    </div>
                )}
            </div>
            {children}
        </section>
    );
}
