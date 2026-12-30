import { useState } from "react";
import { Link, useForm } from "@inertiajs/react";
import { Editor, Field, Grid, Page, money } from "@/Components/Operations";

function ItemEditor({ row, close }) {
  const form = useForm({
    sku: row.sku || "",
    name: row.name || "",
    unit: row.unit || "pcs",
    cost: ((row.cost_paisa || 0) / 100).toFixed(2),
    reorder_at: row.reorder_at ?? 0,
  });
  const submit = () =>
    row.id
      ? form.put(route("inventory.update", row.id), { onSuccess: close })
      : form.post(route("inventory.store"), { onSuccess: close });
  return (
    <Editor
      form={form}
      title={row.id ? "Edit item" : "Add item"}
      submit={submit}
      close={close}
    >
      <Field
        form={form}
        name="sku"
        label="SKU"
        readOnly={!!row.id}
        maxLength={40}
      />
      <Field form={form} name="name" label="Item name" />
      <Field
        form={form}
        name="unit"
        label="Unit"
        readOnly={!!row.id}
        maxLength={20}
      />
      <Field
        form={form}
        name="cost"
        label="Unit cost (BDT)"
        type="number"
        step="0.01"
        min="0"
        max="1000000"
      />
      <Field
        form={form}
        name="reorder_at"
        label="Reorder point"
        type="number"
        min="0"
        max="10000000"
      />
      <p>
        SKU and unit are fixed once saved. Use Receive or Issue to change stock.
      </p>
    </Editor>
  );
}

function MovementEditor({ row, direction, employees, close }) {
  const incoming = direction === "in";
  const [requestId] = useState(() => crypto.randomUUID());
  const form = useForm({
    direction,
    quantity: 1,
    reference: "",
    employee_id: "",
    request_id: requestId,
  });
  const submit = () =>
    form.post(route("inventory.move", row.id), {
      onSuccess: close,
      preserveScroll: true,
    });
  return (
    <Editor
      form={form}
      title={(incoming ? "Receive" : "Issue") + " · " + row.name}
      close={close}
      submit={submit}
      button="Record movement"
    >
      <Field
        form={form}
        name="quantity"
        label={"Quantity (" + row.unit + ")"}
        type="number"
        min="1"
        max={incoming ? 10000000 - row.quantity : row.quantity}
      />
      <Field
        form={form}
        name="reference"
        label="Reference or reason"
        placeholder={incoming ? "PO-004" : "Office rollout"}
        maxLength={160}
      />
      {!incoming && (
        <Field
          form={form}
          name="employee_id"
          label="Recipient"
          required={false}
          options={[
            ["", "No individual recipient"],
            ...employees.map((e) => [e.id, e.code + " · " + e.name]),
          ]}
        />
      )}
      <p>
        Current stock{" "}
        <b>
          {row.quantity} {row.unit}
        </b>
        <br />
        After movement{" "}
        <b>
          {row.quantity + (incoming ? 1 : -1) * Number(form.data.quantity)}{" "}
          {row.unit}
        </b>
      </p>
      {form.errors.request_id && (
        <p role="alert">
          Already submitted. Close this form and check the ledger.
        </p>
      )}
    </Editor>
  );
}

export default function Inventory({ items, employees, filters, low }) {
  const [editing, edit] = useState(null);
  const form = useForm({ q: filters.q || "", stock: filters.stock || "" });
  const close = () => edit(null);
  return (
    <Page
      title="Inventory"
      caption={low + " items at or below the reorder point."}
      action={
        <button className="primary" onClick={() => edit({ row: {} })}>
          + Add item
        </button>
      }
    >
      <form
        className="filters"
        onSubmit={(e) => {
          e.preventDefault();
          form.get(route("inventory.index"));
        }}
      >
        <Field
          form={form}
          name="q"
          label="Search"
          placeholder="SKU or item name"
          required={false}
        />
        <Field
          form={form}
          name="stock"
          label="Stock level"
          options={[
            ["", "All items"],
            ["low", "Low stock"],
          ]}
          required={false}
        />
        <button className="secondary">Apply</button>
        <Link href={route("inventory.index")}>Reset</Link>
      </form>
      <Grid
        records={items}
        headings={[
          "Item",
          "On hand",
          "Reorder at",
          "Unit cost",
          "Stock value",
          "Actions",
        ]}
        empty="No items found. Add a SKU or reset filters."
      >
        {items.data.map((row) => (
          <tr key={row.id}>
            <td>
              <strong>{row.name}</strong>
              <p>
                <Link href={route("reports.index", { item_id: row.id })}>
                  {row.sku}
                </Link>
              </p>
            </td>
            <td>
              <span
                className={
                  row.quantity <= row.reorder_at ? "pill warn" : "pill"
                }
              >
                {row.quantity} {row.unit}
              </span>
            </td>
            <td>{row.reorder_at}</td>
            <td>{money(row.cost_paisa)}</td>
            <td>{money(row.cost_paisa * row.quantity)}</td>
            <td>
              <div className="actions">
                <button
                  className="secondary"
                  onClick={() => edit({ row, direction: "in" })}
                >
                  Receive
                </button>
                <button
                  className="secondary"
                  disabled={!row.quantity}
                  onClick={() => edit({ row, direction: "out" })}
                >
                  Issue
                </button>
                <button className="text-action" onClick={() => edit({ row })}>
                  Edit
                </button>
              </div>
            </td>
          </tr>
        ))}
      </Grid>
      {editing &&
        (editing.direction ? (
          <MovementEditor {...editing} employees={employees} close={close} />
        ) : (
          <ItemEditor {...editing} close={close} />
        ))}
    </Page>
  );
}
