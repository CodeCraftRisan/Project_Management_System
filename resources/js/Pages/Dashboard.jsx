import { Link } from "@inertiajs/react";
import {
  ArrowUpRightIcon,
  UsersIcon,
  FolderIcon,
  CubeIcon,
  ExclamationTriangleIcon,
} from "@heroicons/react/24/outline";
import { Page, money } from "@/Components/Operations";

export default function Dashboard(props) {
  const { auth, overview: stats, activeTasks } = props;
  const series = [
    ["Pending", "Pending"],
    ["Progress", "In progress"],
    ["Completed", "Completed"],
  ].map(([key, label]) => ({
    label,
    count: props[(stats ? "total" : "my") + key + "Tasks"],
  }));
  const total = series.reduce((n, x) => n + x.count, 0);
  const complete = total ? Math.round((100 * series[2].count) / total) : 0;
  return (
    <Page
      title="Overview"
      caption={`Welcome back, ${auth.user.name.split(" ")[0]}. Here’s your ${stats ? "operations" : "task"} summary.`}
      action={
        <Link
          className="primary"
          href={route(stats ? "reports.index" : "task.myTasks")}
        >
          {stats ? "View reports" : "My tasks"}
          <ArrowUpRightIcon />
        </Link>
      }
    >
      {stats && (
        <div className="metrics">
          {[
            [
              "Active employees",
              stats.employees,
              UsersIcon,
              "employees.index",
              { status: "active" },
            ],
            ["Open projects", stats.projects, FolderIcon, "project.index", {}],
            ["Inventory items", stats.items, CubeIcon, "inventory.index", {}],
            [
              "Low stock",
              stats.low,
              ExclamationTriangleIcon,
              "inventory.index",
              { stock: "low" },
            ],
          ].map(([label, value, Icon, key, params]) => (
            <Link
              key={label}
              className="panel metric"
              href={route(key, params)}
            >
              <span>
                <Icon />
              </span>
              <div>
                {label}
                <strong>{value}</strong>
              </div>
            </Link>
          ))}
        </div>
      )}
      <div className="columns">
        <section className="panel pad">
          <h2>{stats ? "Team progress" : "My progress"}</h2>
          <div className="progress">
            <div
              role="img"
              aria-label={complete + " percent complete"}
              className="ring"
              style={{ "--percent": complete + "%" }}
            >
              <div>
                <b>{complete}%</b>
                <p>Complete</p>
              </div>
            </div>
            <div className="bars">
              {series.map(({ label, count }) => (
                <div key={label}>
                  <div className="bar">
                    <span>{label}</span>
                    <b>{count}</b>
                  </div>
                  <div className="track">
                    <span
                      style={{
                        width: (total ? (count / total) * 100 : 0) + "%",
                      }}
                    />
                  </div>
                </div>
              ))}
            </div>
          </div>
        </section>
        <section className="panel pad">
          <div className="bar">
            <h2>My active tasks</h2>
            <Link href={route("task.myTasks")}>View all</Link>
          </div>
          {!activeTasks.data.length && (
            <p className="empty">No pending assignments.</p>
          )}
          {activeTasks.data.map((task) => (
            <Link
              className="line"
              key={task.id}
              href={route("task.show", task.id)}
            >
              <div>
                <strong>{task.name}</strong>
                <p>{task.project.name}</p>
              </div>
              <span className={task.priority === "high" ? "pill warn" : "pill"}>
                {task.due_date || "No deadline"}
              </span>
            </Link>
          ))}
        </section>
        {stats && (
          <>
            <section className="panel pad">
              <div className="bar">
                <h2>Stock on hand</h2>
                <Link href={route("inventory.index")}>Inventory</Link>
              </div>
              <div className="balance">
                <p>Estimated value at current unit cost</p>
                <b>{money(stats.value)}</b>
              </div>
              <h3>Reorder list</h3>
              {!stats.alerts.length && (
                <p className="empty">No items at the reorder point.</p>
              )}
              {stats.alerts.map((item) => (
                <Link
                  className="line"
                  key={item.id}
                  href={route("inventory.index", { q: item.sku })}
                >
                  <div>
                    <strong>{item.name}</strong>
                    <p>{item.sku}</p>
                  </div>
                  <span className="pill warn">
                    {item.quantity} {item.unit} left
                  </span>
                </Link>
              ))}
            </section>
            <section className="panel pad">
              <div className="bar">
                <h2>Recent stock movements</h2>
                <Link href={route("reports.index")}>Ledger</Link>
              </div>
              {!stats.recent.length && (
                <p className="empty">Receive stock to start the ledger.</p>
              )}
              {stats.recent.map((row) => (
                <div className="line" key={row.id}>
                  <div>
                    <strong>{row.item.name}</strong>
                    <p>
                      {row.reference} · {row.user.name}
                    </p>
                  </div>
                  <span
                    className={row.direction === "in" ? "pill" : "pill warn"}
                  >
                    {row.direction === "in" ? "+" : "−"}
                    {row.quantity} {row.item.unit}
                  </span>
                </div>
              ))}
            </section>
          </>
        )}
      </div>
    </Page>
  );
}
