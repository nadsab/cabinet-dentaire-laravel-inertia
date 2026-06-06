import AnimatedNumber from "../UI/AnimatedNumber";

export default function DashboardMetricCard({ label, value }) {
    const percentMatch =
        typeof value === "string" && value.match(/^(\d+(?:\.\d+)?)%$/);
    const isNumeric = typeof value === "number" || percentMatch;
    const numericValue = percentMatch ? Number(percentMatch[1]) : value;

    return (
        <article className="dashboard-metric" data-reveal>
            <p className="dashboard-metric__label">{label}</p>
            <p className="dashboard-metric__value">
                {isNumeric ? (
                    <AnimatedNumber
                        value={numericValue}
                        suffix={percentMatch ? "%" : ""}
                        decimals={
                            typeof numericValue === "number" &&
                            numericValue % 1 !== 0
                                ? 1
                                : 0
                        }
                    />
                ) : (
                    value
                )}
            </p>
        </article>
    );
}
