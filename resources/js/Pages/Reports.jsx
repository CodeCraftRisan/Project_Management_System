import { Link, useForm } from "@inertiajs/react";
import { ArrowDownTrayIcon } from "@heroicons/react/24/outline";
import { Field, Grid, Page, money } from "@/Components/Operations";

export default function Reports({
  entries,
  items,
  filters,
  amounts,
  timezone,
}) {
  const form = useForm({
    from: filters.from || "",
    to: filters.to || "",
    direction: filters.direction || "",
    item_id: filters.item_id || "",
  });
  return (
    <Page
      title="Reports"
      caption={
        "Stock ledger · Dates are inclusive in " +
        timezone +
        ". Export includes all matching pages."
      }
      action={
        <a className="primary" href={route("reports.export", filters)}>
          <ArrowDownTrayIcon />
          Export CSV
        </a>
      }
    >
      <form
        className="filters"
        onSubmit={(e) => {
          e.preventDefault();
          form.get(route("reports.index"));
        }}
      >
        <Field
          form={form}
          name="from"
          label="From"
          type="date"
          required={false}
        />
        <Field
          form={form}
          name="to"
          label="Through"
          type="date"
          required={false}
          min={form.data.from}
        />
        <Field
          form={form}
          name="item_id"
          label="Item"
          required={false}
          options={[
            ["", "All items"],
            ...items.map((i) => [i.id, i.sku + " · " + i.name]),
          ]}
        />
        <Field
          form={form}
          name="direction"
          label="Movement"
          required={false}
          options={[
            ["", "All movements"],
            ["in", "Received"],
            ["out", "Issued"],
          ]}
        />
        <button className="secondary">Apply</button>
        <Link href={route("reports.index")}>Reset</Link>
      </form>
      <div className="metrics summary">
        <div className="panel pad">
          Movements<strong>{entries.total}</strong>
        </div>
        <div className="panel pad">
          Received value<strong>{money(amounts.in || 0)}</strong>
        </div>
        <div className="panel pad">
          Issued value<strong>{money(amounts.out || 0)}</strong>
        </div>
      </div>
      <Grid
        records={entries}
        headings={[
          "Date & time",
          "Item",
          "Change",
          "Balance",
          "Value",
          "Reference",
          "Recipient",
          "Recorded by",
        ]}
        empty="No movements match these filters."
      >
        {entries.data.map((row) => (
          <tr key={row.id}>
            <td>
              {new Date(row.created_at).toLocaleString("en-GB", {
                timeZone: timezone,
                dateStyle: "medium",
                timeStyle: "short",
              })}
            </td>
            <td>
              {row.item.name}
              <p>{row.item.sku}</p>
            </td>
            <td>
              <span className={row.direction === "in" ? "pill" : "pill warn"}>
                {row.direction === "in" ? "+" : "−"}
                {row.quantity} {row.item.unit}
              </span>
            </td>
            <td>{row.balance}</td>
            <td>{money(row.cost_paisa * row.quantity)}</td>
            <td>{row.reference}</td>
            <td>{row.employee?.name || "—"}</td>
            <td>{row.user.name}</td>
          </tr>
        ))}
      </Grid>
      <section className="panel pad">
        <h2>Current snapshots</h2>
        <p>
          Download full CSV summaries. Ledger filters do not apply to these
          files.
        </p>
        <div className="mt-4 flex flex-wrap gap-3">
          {["employees", "inventory", "projects"].map((sheet) => (
            <a
              key={sheet}
              href={route("reports.export", { sheet })}
              className="secondary capitalize"
            >
              <ArrowDownTrayIcon /> {sheet}
            </a>
          ))}
        </div>
      </section>
    </Page>
  );
}
