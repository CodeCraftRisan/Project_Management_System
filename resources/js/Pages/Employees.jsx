import { useState } from "react";
import { Link, useForm } from "@inertiajs/react";
import { Editor, Field, Grid, Page } from "@/Components/Operations";

function EmployeeEditor({ row, close }) {
  const form = useForm({
    code: row.code || "",
    name: row.name || "",
    email: row.email || "",
    department: row.department || "",
    position: row.position || "",
    joined_on: row.joined_on || "",
    active: row.active === false ? "0" : "1",
  });
  const submit = () =>
    row.id
      ? form.put(route("employees.update", row.id), { onSuccess: close })
      : form.post(route("employees.store"), { onSuccess: close });
  return (
    <Editor
      title={row.id ? "Edit employee" : "Add employee"}
      form={form}
      submit={submit}
      close={close}
    >
      <Field
        form={form}
        name="code"
        label="Employee code"
        placeholder="EMP-001"
        maxLength={32}
      />
      <Field form={form} name="name" label="Full name" />
      <Field form={form} name="email" label="Work email" type="email" />
      <Field form={form} name="department" label="Department" />
      <Field form={form} name="position" label="Job title" />
      <Field form={form} name="joined_on" label="Start date" type="date" />
      <Field
        form={form}
        name="active"
        label="Employment status"
        options={[
          ["1", "Active"],
          ["0", "Inactive"],
        ]}
      />
      <p>
        Employment status controls stock recipients. Login access is managed in
        Accounts.
      </p>
    </Editor>
  );
}

export default function Employees({ employees, filters, departments }) {
  const [editing, edit] = useState(null);
  const form = useForm({
    q: filters.q || "",
    department: filters.department || "",
    status: filters.status || "",
  });
  return (
    <Page
      title="Employees"
      caption="Staff directory and employment records."
      action={
        <button className="primary" onClick={() => edit({})}>
          + Add employee
        </button>
      }
    >
      <form
        className="filters"
        onSubmit={(e) => {
          e.preventDefault();
          form.get(route("employees.index"));
        }}
      >
        <Field
          form={form}
          name="q"
          label="Search"
          placeholder="Name, email or code"
          required={false}
        />
        <Field
          form={form}
          name="department"
          label="Department"
          options={[["", "All departments"], ...departments.map((d) => [d, d])]}
          required={false}
        />
        <Field
          form={form}
          name="status"
          label="Status"
          options={[
            ["", "All statuses"],
            ["active", "Active"],
            ["inactive", "Inactive"],
          ]}
          required={false}
        />
        <button className="secondary">Apply</button>
        <Link href={route("employees.index")}>Reset</Link>
      </form>
      <Grid
        records={employees}
        headings={[
          "Employee",
          "Department",
          "Job title",
          "Start date",
          "Status",
          "Action",
        ]}
        empty="No employees found. Add an employee or clear filters."
      >
        {employees.data.map((row) => (
          <tr key={row.id}>
            <td>
              <strong>{row.name}</strong>
              <p>
                {row.code} · {row.email}
              </p>
            </td>
            <td>{row.department}</td>
            <td>{row.position}</td>
            <td>{row.joined_on}</td>
            <td>
              <span className={row.active ? "pill" : "pill muted"}>
                {row.active ? "Active" : "Inactive"}
              </span>
            </td>
            <td>
              <button className="secondary" onClick={() => edit(row)}>
                Edit
              </button>
            </td>
          </tr>
        ))}
      </Grid>
      {editing && <EmployeeEditor row={editing} close={() => edit(null)} />}
    </Page>
  );
}
